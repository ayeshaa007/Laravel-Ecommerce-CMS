<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Order Details</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/orderItems.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')


<div class="order-items-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                ORDER DETAILS
            </span>

            <h1>
                Order #{{ $order->id }}
            </h1>

            <p>
                Products included in this order.
            </p>

        </div>


        <a
            href="{{ route('order.page') }}"
            class="back-btn"
        >
            ← Back to Orders
        </a>

    </div>


    <div class="order-summary-card">

        <div class="summary-info">

            <div class="summary-icon">
                <x-icon name="box" :size="22" />
            </div>


            <div>

                <span class="summary-label">
                    Order Date
                </span>

                <strong>
                    {{ $order->created_at->format('d M Y, h:i A') }}
                </strong>

            </div>

        </div>


        <div class="summary-info">

            <span class="summary-label">
                Status
            </span>

            <span class="status {{ strtolower($order->status) }}">
                {{ ucfirst($order->status) }}
            </span>

        </div>


        <div class="summary-info">

            <span class="summary-label">
                Total
            </span>

            <strong class="summary-total">
                Rs. {{ number_format($order->total_amount) }}
            </strong>

        </div>

    </div>


    @include('partials.deliveryDetails')

    <div class="products-card">


        <div class="card-header">

            <div>

                <h2>
                    Order Products
                </h2>

                <p>
                    Products included in Order #{{ $order->id }}
                </p>

            </div>


            <span class="product-count">

                {{ $order->orderItems->sum('quantity') }}

                Items

            </span>

        </div>


        @forelse($order->orderItems as $item)


            <div class="order-product">


                <div class="product-image">

                    @if ($item->product)
                        <img
                            src="{{ $item->product->image_url }}"
                            alt="{{ $item->product->name }}"
                        >
                    @endif

                </div>


                <div class="product-info">

                    <h3>
                        {{ $item->product?->name ?? 'Product no longer available' }}
                    </h3>

                    <p>
                        {{ $item->product?->description ?? 'This product has been removed from the catalog.' }}
                    </p>

                </div>


                <div class="product-price">

                    <span>
                        Unit Price
                    </span>

                    <strong>
                        Rs. {{ number_format($item->price) }}
                    </strong>

                </div>


                <div class="product-quantity">

                    <span>
                        Quantity
                    </span>

                    <strong>
                        × {{ $item->quantity }}
                    </strong>

                </div>


                <div class="product-total">

                    <span>
                        Total
                    </span>

                    <strong>
                        Rs.
                        {{ number_format($item->price * $item->quantity) }}
                    </strong>

                </div>


            </div>


        @empty


            <div class="no-products">

                <div class="empty-icon">
                    <x-icon name="box" :size="48" :stroke="1.3" />
                </div>

                <h3>
                    No Products Found
                </h3>

                <p>
                    There are no products associated with this order.
                </p>

            </div>


        @endforelse


    </div>


    <div class="bottom-total">

        <span>
            Order Total
        </span>

        <strong>
            Rs. {{ number_format($order->total_amount) }}
        </strong>

    </div>


</div>


@endsection

</body>

</html>