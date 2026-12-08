<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Cart;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;

class CartController extends Controller
{
    public function showCart()
{
    $user = Auth::user();

    $cartItems = Cart::where('user_id', $user->id)
                     ->with('product')
                     ->get();

    $total = 0;

    foreach ($cartItems as $item) {
        if ($item->product) {
            $total += $item->product->price * $item->quantity;
        }
    }

    return view('user.cart', compact('cartItems', 'total'));
}

public function addToCart(Request $request, $product_id)
{
    $user = Auth::user();

    $product = Product::find($product_id);

    if (!$product) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Product not found'], 422);
        }

        return redirect()->back()->with('error', 'Product not found');
    }

    if ($product->quantity <= 0) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Product is out of stock'], 422);
        }

        return redirect()->back()->with('error', 'Product is out of stock');
    }

    try {
        DB::transaction(function () use ($user, $product_id, $product) {
            $cart = Cart::where('user_id', $user->id)
                        ->where('product_id', $product_id)
                        ->first();

            if ($cart) {
                $cart->quantity += 1;
                $cart->save();
            } else {
                $cart = new Cart();

                $cart->user_id = $user->id;
                $cart->product_id = $product_id;
                $cart->quantity = 1;

                $cart->save();
            }

            // Reserve (deduct) one unit, recorded in the stock ledger.
            StockService::reserve($product, 1, $cart);
        });
    } catch (\DomainException $e) {
        if ($request->expectsJson()) {
            return response()->json(['message' => 'Product is out of stock'], 422);
        }

        return redirect()->back()->with('error', 'Product is out of stock');
    }

    if ($request->expectsJson()) {
        $drawerItems = Cart::where('user_id', $user->id)
                           ->with('product')
                           ->latest('id')
                           ->get();

        return response()->json([
            'message' => 'Added to cart',
            'count' => $drawerItems->sum('quantity'),
            'html' => view('partials.cartDrawer', compact('drawerItems'))->render(),
        ]);
    }

    return redirect()->route('cart.page')
        ->with('success', 'Added to cart');
}

public function deleteCart($id){
    $cart = Cart::where('user_id', Auth::id())->findOrFail($id);

    DB::transaction(function () use ($cart) {
        if ($cart->product) {
            // Return the reserved units to available stock (logged).
            StockService::releaseReservation($cart->product, $cart->quantity, $cart);
        }

        $cart->delete();
    });

     return redirect()->route('cart.page')
        ->with('success', 'Cart deleted.');
}

public function increaseQuantity($id)
{
    $cart = Cart::where('user_id', Auth::id())->with('product')->findOrFail($id);

    if (!$cart->product || $cart->product->quantity <= 0) {
        return redirect()->route('cart.page')
            ->with('error', 'No more stock available for this product');
    }

    DB::transaction(function () use ($cart) {
        $cart->quantity += 1;
        $cart->save();

        StockService::reserve($cart->product, 1, $cart);
    });

    return redirect()->route('cart.page');
}

public function decreaseQuantity($id)
{
    $cart = Cart::where('user_id', Auth::id())->with('product')->findOrFail($id);

    if ($cart->quantity <= 1) {
        return redirect()->route('cart.page');
    }

    DB::transaction(function () use ($cart) {
        $cart->quantity -= 1;
        $cart->save();

        if ($cart->product) {
            StockService::releaseReservation($cart->product, 1, $cart);
        }
    });

    return redirect()->route('cart.page');
}

}
