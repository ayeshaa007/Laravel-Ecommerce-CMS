<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Cart;
use App\Models\OrderItem;
use Illuminate\Support\Facades\DB;

class OrderController extends Controller
{
    public function showOrders()
{
    $user = Auth::user();

    $orders = Order::where('user_id', $user->id)
                   ->latest()
                   ->get();

    return view('user.orders', compact('orders'));
}

    public function showCheckout()
    {
        $user = Auth::user();

        $cartItems = Cart::where('user_id', $user->id)
                         ->with('product')
                         ->get();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.page')
                ->with('error', 'Your cart is empty.');
        }

        $total = $cartItems->sum(
            fn ($item) => $item->product ? $item->product->price * $item->quantity : 0
        );

        $lastOrder = Order::where('user_id', $user->id)
                          ->whereNotNull('address')
                          ->latest('id')
                          ->first();

        $defaults = [
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'phone' => $user->phone ?: $lastOrder?->phone,
            'address' => $lastOrder?->address,
            'city' => $lastOrder?->city,
            'state' => $lastOrder?->state,
            'postal_code' => $lastOrder?->postal_code,
            'landmark' => $lastOrder?->landmark,
            'payment_method' => 'cod',
        ];

        return view('user.checkout', compact('cartItems', 'total', 'defaults'));
    }

   public function handleOrder(Request $request)
{
    $user = Auth::user();

    $data = $request->validateWithBag('checkout', [
        'customer_name' => 'required|string|max:255',
        'customer_email' => 'required|email|max:255',
        'phone' => ['required', 'string', 'max:20', 'regex:/^[0-9+\-\s()]{7,20}$/'],
        'address' => 'required|string|max:500',
        'city' => 'required|string|max:100',
        'state' => 'required|string|max:100',
        'postal_code' => 'nullable|string|max:20',
        'landmark' => 'nullable|string|max:255',
        'payment_method' => 'required|in:' . implode(',', array_keys(Order::PAYMENT_METHODS)),
    ], [
        'phone.regex' => 'Please enter a valid phone number.',
    ], [
        'customer_name' => 'full name',
        'customer_email' => 'email',
        'state' => 'province',
        'postal_code' => 'postal code',
        'payment_method' => 'payment method',
    ]);

    $cartItems = Cart::where('user_id', $user->id)
                     ->with('product')
                     ->get();

    if ($cartItems->isEmpty()) {
        return redirect()->route('cart.page')
            ->with('error', 'Your cart is empty.');
    }

    $total = 0;

    foreach ($cartItems as $item) {

        if (!$item->product) {
            return redirect()->route('cart.page')
                ->with('error', 'A product in your cart no longer exists.');
        }

        $total += $item->product->price * $item->quantity;
    }

    $order = DB::transaction(function () use ($user, $cartItems, $total, $data) {

        $order = new Order();

        $order->user_id = $user->id;
        $order->customer_name = $data['customer_name'];
        $order->customer_email = $data['customer_email'];
        $order->phone = $data['phone'];
        $order->address = $data['address'];
        $order->city = $data['city'];
        $order->state = $data['state'];
        $order->postal_code = $data['postal_code'] ?? null;
        $order->landmark = $data['landmark'] ?? null;
        $order->payment_method = $data['payment_method'];
        $order->total_amount = $total;
        $order->status = 'pending';

        $order->save();

        foreach ($cartItems as $item) {

            $orderItem = new OrderItem();

            $orderItem->order_id = $order->id;
            $orderItem->product_id = $item->product_id;
            $orderItem->quantity = $item->quantity;
            $orderItem->price = $item->product->price;

            $orderItem->save();
        }

        Cart::where('user_id', $user->id)->delete();

        return $order;
    });

    return redirect()->route('order.confirmation', $order->id);
}

public function showConfirmation($id)
{
    $order = Order::with('orderItems.product')->findOrFail($id);

    if ($order->user_id !== Auth::id() && Auth::user()->role !== 'admin') {
        abort(403);
    }

    return view('user.orderConfirmation', compact('order'));
}

public function showOrderItems($id)
{
    $order = Order::with('orderItems.product')->findOrFail($id);

    if ($order->user_id !== Auth::id() && Auth::user()->role !== 'admin') {
        abort(403);
    }

    return view('user.orderItems', compact('order'));
}

public function showOrderList()
{
    $orders = Order::withCount('orderItems')->latest()->get();

    return view('admin.orders.orderList', compact('orders'));
}

public function showOrderItemsList($id)
{
    $order = Order::with(['user', 'orderItems.product'])
                  ->findOrFail($id);

    return view('admin.orders.orderItemsList', compact('order'));
}

public function updateOrderStatus(Request $request, $id)
{
    $request->validate([
        'status' => 'required|in:pending,processing,shipped,delivered,cancelled',
    ]);

    $order = Order::findOrFail($id);

    $order->status = $request->status;

    $order->save();

    return redirect()->back()->with('success', 'Order status updated.');
}

public function deleteOrder($id)
{
    $order = Order::findOrFail($id);

    $order->delete();

    return redirect()
        ->route('order.list')
        ->with('success', 'Order deleted successfully.');
}

}
