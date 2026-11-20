<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Orders</title>

    <link rel="stylesheet" href="{{ asset('css/orders.css') }}">
</head>

<body>

@extends('layouts.userLayout')

@section('content')

<div class="orders-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                SHOPPING
            </span>

            <h1>
                My Orders
            </h1>

            <p>
                Track and view all your orders.
            </p>

        </div>

        <a
            href="{{ route('product.page') }}"
            class="shop-btn"
        >
            <x-icon name="bag" :size="18" /> Shop Products
        </a>

    </div>


    <div class="orders-card">


        <div class="card-header">

            <div>

                <h2>
                    Order History
                </h2>

                <p>
                    Your recent purchases
                </p>

            </div>

            <span class="order-count">
                {{ $orders->count() }}
                {{ \Illuminate\Support\Str::plural('Order', $orders->count()) }}
            </span>

        </div>


        @forelse($orders as $order)

            <div class="order-item">


                <div class="order-info">

                    <div class="order-icon">
                        <x-icon name="box" :size="22" />
                    </div>

                    <div>

                        <h3>
                            Order #{{ $order->id }}
                        </h3>

                        <p>
                            {{ $order->created_at->format('d M Y, h:i A') }}
                        </p>

                    </div>

                </div>


                <div class="order-status">

                    <span class="status-label">
                        Status
                    </span>

                    <span class="status {{ strtolower($order->status) }}">
                        {{ ucfirst($order->status) }}
                    </span>

                </div>


                <div class="order-total">

                    <span>
                        Total
                    </span>

                    <strong>
                        Rs. {{ number_format($order->total_amount) }}
                    </strong>

                </div>


                <a
                   href="{{ route('order.items', $order->id) }}"
                    class="view-btn"
                >
                    View
                    <span>→</span>
                </a>

            </div>

        @empty


            <div class="empty-orders">

                <div class="empty-icon">
                    <x-icon name="box" :size="48" :stroke="1.3" />
                </div>

                <h3>
                    No Orders Yet
                </h3>

                <p>
                    You haven't placed any orders yet.
                </p>

                <a
                    href="{{ route('product.page') }}"
                    class="shop-btn"
                >
                    Start Shopping
                </a>

            </div>

        @endforelse

    </div>

</div>

@endsection

</body>
</html>