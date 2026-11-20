<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use App\Models\Product;
use App\Models\Cart;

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

    $product->quantity -= 1;
    $product->save();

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

    if ($cart->product) {
        $cart->product->increment('quantity', $cart->quantity);
    }

    $cart->delete();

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

    $cart->quantity += 1;
    $cart->save();

    $cart->product->decrement('quantity');

    return redirect()->route('cart.page');
}

public function decreaseQuantity($id)
{
    $cart = Cart::where('user_id', Auth::id())->with('product')->findOrFail($id);

    if ($cart->quantity <= 1) {
        return redirect()->route('cart.page');
    }

    $cart->quantity -= 1;
    $cart->save();

    if ($cart->product) {
        $cart->product->increment('quantity');
    }

    return redirect()->route('cart.page');
}

}
