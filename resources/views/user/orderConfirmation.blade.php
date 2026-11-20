<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Confirmed - AYZORA</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/orderConfirmation.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')

<div class="confirmation-page">

    <div class="confirmation-hero">

        <div class="confirmation-check">
            <x-icon name="check" :size="34" :stroke="2" />
        </div>

        <h1>Thank you{{ $order->contact_name ? ', ' . \Illuminate\Support\Str::before($order->contact_name, ' ') : '' }}!</h1>

        <p>Your order has been placed successfully. We will contact you if we need anything else.</p>

    </div>


    <div class="confirmation-stats">

        <div>
            <span>Order Number</span>
            <strong>#{{ $order->id }}</strong>
        </div>

        <div>
            <span>Date</span>
            <strong>{{ $order->created_at->format('d M Y, h:i A') }}</strong>
        </div>

        <div>
            <span>Status</span>
            <span class="pill pill-{{ strtolower($order->status) }}">{{ ucfirst($order->status) }}</span>
        </div>

        <div>
            <span>Total</span>
            <strong>Rs. {{ number_format($order->total_amount) }}</strong>
        </div>

    </div>


    @include('partials.deliveryDetails')


    <section class="panel">

        <div class="panel-head">
            <h2>Order Summary</h2>
            <p>{{ $order->orderItems->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $order->orderItems->sum('quantity')) }}</p>
        </div>

        <div class="confirmation-items">

            @foreach ($order->orderItems as $item)

                @if ($item->product)

                    <div class="confirmation-item">

                        <div class="confirmation-thumb">
                            <img
                                src="{{ $item->product->image_url }}"
                                alt="{{ $item->product->name }}"
                            >
                        </div>

                        <div class="confirmation-name">
                            <strong>{{ $item->product->name }}</strong>
                            <span>{{ $item->quantity }} × Rs. {{ number_format($item->price) }}</span>
                        </div>

                        <strong class="confirmation-line">
                            Rs. {{ number_format($item->price * $item->quantity) }}
                        </strong>

                    </div>

                @endif

            @endforeach

        </div>

        <div class="confirmation-totals">

            <div>
                <span>Delivery</span>
                <strong>Free</strong>
            </div>

            <div class="grand-total">
                <span>Total to pay on delivery</span>
                <strong>Rs. {{ number_format($order->total_amount) }}</strong>
            </div>

        </div>

    </section>


    <div class="confirmation-actions">

        <a href="{{ route('order.items', $order->id) }}" class="btn btn-primary">
            View Order Details
        </a>

        <a href="{{ route('order.page') }}" class="btn btn-outline">
            My Orders
        </a>

        <a href="{{ route('product.page') }}" class="btn btn-outline">
            Continue Shopping
        </a>

    </div>

</div>

@endsection

</body>

</html>
