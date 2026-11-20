<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <title>Order #{{ $order->id }} Items</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/orderItemsList.css') }}"
    >

</head>


<body>

@extends('layouts.adminLayout')

@section('content')


<div class="order-items-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                ORDER MANAGEMENT
            </span>

            <h1>
                Order #{{ $order->id }}
            </h1>

            <p>
                View the products included in this order.
            </p>

        </div>


        <a
            href="{{ route('order.list') }}"
            class="back-btn"
        >
            ← Back to Orders
        </a>

    </div>


    <div class="order-info-card">


        <div class="info-box">

            <span class="info-label">
                CUSTOMER
            </span>

            <div class="customer-info">

                <div class="customer-avatar">

                    {{ strtoupper(substr($order->contact_name, 0, 1)) }}

                </div>


                <div>

                    <strong>
                        @if ($order->user && $order->user->role === 'user')
                            <a href="{{ route('user.show', $order->user->id) }}" class="customer-link">{{ $order->contact_name }}</a>
                        @else
                            {{ $order->contact_name }}
                        @endif
                    </strong>

                    <span>
                        {{ $order->contact_email }}
                    </span>

                </div>

            </div>

        </div>


        <div class="info-box">

            <span class="info-label">
                ORDER DATE
            </span>

            <strong class="info-value">

                {{ $order->created_at->format('d M Y') }}

            </strong>

        </div>


<div class="info-box status-box">

    <span class="info-label">
        ORDER STATUS
    </span>

    <form
        action="{{ route('order.status.update', $order->id) }}"
        method="POST"
        class="status-form"
    >

        @csrf

        <div class="status-controls">

            <select name="status">

                <option value="pending"
                    {{ strtolower($order->status) == 'pending' ? 'selected' : '' }}>
                    Pending
                </option>

                <option value="processing"
                    {{ strtolower($order->status) == 'processing' ? 'selected' : '' }}>
                    Processing
                </option>

                <option value="shipped"
                    {{ strtolower($order->status) == 'shipped' ? 'selected' : '' }}>
                    Shipped
                </option>

                <option value="delivered"
                    {{ strtolower($order->status) == 'delivered' ? 'selected' : '' }}>
                    Delivered
                </option>

                <option value="cancelled"
                    {{ strtolower($order->status) == 'cancelled' ? 'selected' : '' }}>
                    Cancelled
                </option>

            </select>

            <button type="submit" class="update-btn">
                Update
            </button>

        </div>

    </form>

</div>


        <div class="info-box">

            <span class="info-label">
                ORDER TOTAL
            </span>

            <strong class="total-value">

                Rs. {{ number_format($order->total_amount) }}

            </strong>

        </div>


    </div>
    @include('partials.deliveryDetails')



    <div class="items-card">


        <div class="card-header">

            <div>

                <h2>
                    Ordered Products
                </h2>

                <p>
                    Products included in this order.
                </p>

            </div>


            <span class="item-count">

                {{ $order->orderItems->count() }}

                {{ $order->orderItems->count() == 1 ? 'Item' : 'Items' }}

            </span>

        </div>


        @if($order->orderItems->count() > 0)


            <div class="table-wrapper">

                <table>


                    <thead>

                        <tr>

                            <th>
                                Product
                            </th>

                            <th>
                                Unit Price
                            </th>

                            <th>
                                Quantity
                            </th>

                            <th>
                                Subtotal
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    @foreach($order->orderItems as $item)


                        <tr>


                            <td>

                                <div class="product">

                                    <div class="product-image">

                                        <img
                                            src="{{ $item->product->image_url }}"
                                            alt="{{ $item->product->name }}"
                                        >

                                    </div>


                                    <div class="product-details">

                                        <strong>
                                            {{ $item->product->name }}
                                        </strong>

                                        <span>
                                            Product ID: {{ $item->product->id }}
                                        </span>

                                    </div>

                                </div>

                            </td>


                            <td>

                                <strong class="price">

                                    Rs.
                                    {{ number_format($item->price) }}

                                </strong>

                            </td>


                            <td>

                                <span class="quantity">

                                    × {{ $item->quantity }}

                                </span>

                            </td>


                            <td>

                                <strong class="subtotal">

                                    Rs.
                                    {{ number_format($item->price * $item->quantity) }}

                                </strong>

                            </td>


                        </tr>


                    @endforeach


                    </tbody>


                </table>

            </div>


            <div class="items-footer">


                <div>

                    <span>
                        Total Items
                    </span>

                    <strong>
                        {{ $order->orderItems->sum('quantity') }}
                    </strong>

                </div>


                <div class="grand-total">

                    <span>
                        Order Total
                    </span>

                    <strong>
                        Rs. {{ number_format($order->total_amount) }}
                    </strong>

                </div>


            </div>


        @else


            <div class="empty-items">

                <div class="empty-icon">
                    <x-icon name="box" :size="48" :stroke="1.3" />
                </div>

                <h3>
                    No Order Items Found
                </h3>

                <p>
                    This order does not contain any products.
                </p>

            </div>


        @endif


    </div>


<div class="order-actions">

    <div>

        <h3>
            Order Actions
        </h3>

        <p>
            Update the order status or remove this order.
        </p>

    </div>


    <form
        action="{{ route('order.delete', $order->id) }}"
        method="POST"
        onsubmit="return confirm('Are you sure you want to delete this order?')"
    >

        @csrf

        <button
            type="submit"
            class="delete-order-btn"
        >
            <x-icon name="trash" :size="16" /> Delete Order
        </button>

    </form>

</div>

</div>


@endsection


</body>

</html>