<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>{{ $user->name }} - Customer</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/userDetails.css') }}"
    >

</head>


<body>

@extends('layouts.adminLayout')

@section('content')

<div class="customer-page">

    <div class="page-head">

        <div>
            <span class="eyebrow">Customer</span>
            <h1>{{ $user->name }}</h1>
            <p>Customer information and order history.</p>
        </div>

        <a href="{{ route('user.list') }}" class="btn btn-outline">
            ← Back to Users
        </a>

    </div>


    <div class="customer-top">

        <section class="panel customer-card">

            <div class="customer-identity">

                <div class="avatar-lg">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>

                <div>
                    <h2>{{ $user->name }}</h2>
                    <span>Customer #{{ $user->id }}</span>
                </div>

            </div>

            <dl class="customer-facts">

                <div>
                    <dt>Email</dt>
                    <dd>{{ $user->email }}</dd>
                </div>

                <div>
                    <dt>Phone</dt>
                    <dd>{{ $user->phone ?: 'Not provided' }}</dd>
                </div>

                <div>
                    <dt>Registered</dt>
                    <dd>{{ $user->created_at->format('d M Y') }}</dd>
                </div>

            </dl>

        </section>


        <div class="customer-stats">

            <div class="stat-tile">
                <span>Total Orders</span>
                <strong>{{ $orders->count() }}</strong>
            </div>

            <div class="stat-tile">
                <span>Total Spent</span>
                <strong>Rs. {{ number_format($totalSpent) }}</strong>
                <small>Excludes cancelled orders</small>
            </div>

            <div class="stat-tile">
                <span>Last Order</span>
                <strong>{{ $orders->first() ? $orders->first()->created_at->format('d M Y') : '—' }}</strong>
            </div>

        </div>

    </div>


    <section class="panel">

        <div class="panel-head">
            <h2>Orders</h2>
            <p>All orders placed by this customer.</p>
        </div>

        @if ($orders->isNotEmpty())

            <div class="table-wrap">

                <table class="customer-orders">

                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Date</th>
                            <th>Products</th>
                            <th>Total</th>
                            <th>Status</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>

                        @foreach ($orders as $order)

                            <tr>

                                <td>
                                    <a href="{{ route('order.items.list', $order->id) }}" class="order-link">
                                        #{{ $order->id }}
                                    </a>
                                </td>

                                <td>{{ $order->created_at->format('d M Y') }}</td>

                                <td>
                                    {{ $order->order_items_count }}
                                    {{ \Illuminate\Support\Str::plural('Product', $order->order_items_count) }}
                                </td>

                                <td class="amount">Rs. {{ number_format($order->total_amount) }}</td>

                                <td>
                                    <span class="pill pill-{{ strtolower($order->status) }}">
                                        {{ ucfirst($order->status) }}
                                    </span>
                                </td>

                                <td>
                                    <a href="{{ route('order.items.list', $order->id) }}" class="btn btn-outline btn-sm">
                                        View →
                                    </a>
                                </td>

                            </tr>

                        @endforeach

                    </tbody>

                </table>

            </div>

        @else

            <div class="customer-empty">
                <x-icon name="box" :size="44" :stroke="1.3" />
                <p>This customer has not placed any orders yet.</p>
            </div>

        @endif

    </section>

</div>

@endsection

</body>

</html>
