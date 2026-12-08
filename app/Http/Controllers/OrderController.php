<?php

namespace App\Http\Controllers;
use Illuminate\Support\Facades\Auth;

use Illuminate\Http\Request;
use App\Models\Order;
use App\Models\Cart;
use App\Models\OrderItem;
use App\Services\StockService;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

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
                         ->get()
                         ->filter(fn ($item) => $item->product !== null)
                         ->values();

        if ($cartItems->isEmpty()) {
            return redirect()->route('cart.page')
                ->with('error', 'Your cart has no available products. Please review it.');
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

            // Stock was already reserved when the item entered the cart;
            // record the conversion in the ledger (no quantity change).
            StockService::convertReservation($item, $order);
        }

        Cart::where('user_id', $user->id)->delete();

        return $order;
    });

    return redirect()->route('order.confirmation', $order->id);
}

public function showConfirmation($id)
{
    $order = Order::with('orderItems.product')->findOrFail($id);

    if ($order->user_id !== Auth::id() && ! Auth::user()->can('orders.view')) {
        abort(403);
    }

    return view('user.orderConfirmation', compact('order'));
}

public function showOrderItems($id)
{
    $order = Order::with('orderItems.product')->findOrFail($id);

    if ($order->user_id !== Auth::id() && ! Auth::user()->can('orders.view')) {
        abort(403);
    }

    return view('user.orderItems', compact('order'));
}

public function showOrderList()
{
    $orders = Order::active()->withCount('orderItems')->latest()->get();

    return view('admin.orders.orderList', compact('orders'));
}

/**
 * Read-only history of archived orders. Archived orders are immutable
 * and are intentionally kept out of the operational order list.
 */
public function showArchivedOrderList()
{
    $orders = Order::archived()
        ->with(['user', 'orderItems'])
        ->latest('archived_at')
        ->get();

    return view('admin.orders.archivedOrderList', compact('orders'));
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
        'status' => ['required', Rule::in(Order::STATUSES)],
    ]);

    $order = Order::with('orderItems')->findOrFail($id);
    $newStatus = $request->status;

    if ($order->archived_at !== null) {
        return redirect()->back()->with(
            'error',
            'Archived orders are read-only and cannot be updated.'
        );
    }

    if ($order->status === $newStatus) {
        return redirect()->back()->with('success', 'Order status unchanged.');
    }

    // Guardrail: block invalid jumps (e.g. cancelled -> delivered).
    if (!$order->canTransitionTo($newStatus)) {
        return redirect()->back()->with(
            'error',
            "Cannot move an order from {$order->status} to {$newStatus}."
        );
    }

    try {
        DB::transaction(function () use ($order, $newStatus) {
            if ($newStatus === 'cancelled') {
                // Give the units back and log each movement.
                StockService::restockCancelledOrder($order);
            }

            if ($order->status === 'cancelled' && $newStatus === 'pending') {
                // Reopening: the units were returned on cancel, so take them again.
                StockService::redeductReopenedOrder($order);
            }

            $order->status = $newStatus;
            $order->save(); // Auditable records old/new status + acting admin
        });
    } catch (\DomainException $e) {
        return redirect()->back()->with('error', $e->getMessage());
    }

    return redirect()->back()->with('success', 'Order status updated.');
}

public function deleteOrder($id)
{
    try {
        DB::transaction(function () use ($id) {
            $order = Order::with('orderItems')->lockForUpdate()->findOrFail($id);

            if ($order->archived_at !== null) {
                throw new \DomainException('Order is already archived.');
            }

            // Only pending/processing orders still hold stock. Shipped
            // orders are already dispatched and must not be restocked
            // automatically; delivered/cancelled orders are final.
            if (in_array($order->status, ['pending', 'processing'], true)) {
                StockService::restockArchivedOrder($order);
            }

            // Orders are historical records: archive them instead of deleting.
            $order->archived_at = now();
            $order->save();
        });
    } catch (\DomainException $e) {
        return redirect()
            ->route('order.list')
            ->with('error', $e->getMessage());
    }

    return redirect()
        ->route('order.list')
        ->with('success', 'Order archived successfully.');
}

}
