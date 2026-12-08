@extends('layouts.adminLayout')

@section('title', 'Archived Orders')

@push('head')
    <link rel="stylesheet" href="{{ asset('css/orderList.css') }}">
@endpush

@section('content')
<div class="orders-page">

    <div class="page-header">
        <div>
            <span class="small-title">ORDER MANAGEMENT</span>
            <h1>Archived Orders</h1>
            <p>Read-only history of archived orders. Archived orders cannot be modified.</p>
        </div>

        <a href="{{ route('order.list') }}" class="back-btn">← Back to active orders</a>
    </div>

    <div class="orders-card">
        <div class="card-header">
            <div>
                <h2>Archived Orders</h2>
                <p>Original status, archive date, customer, value and item count.</p>
            </div>

            <span class="order-count">
                {{ $orders->count() }}
                {{ \Illuminate\Support\Str::plural('Order', $orders->count()) }}
            </span>
        </div>

        @if ($orders->count() > 0)
            <div class="table-wrapper">
                <table>
                    <thead>
                        <tr>
                            <th>Order</th>
                            <th>Customer</th>
                            <th>Items</th>
                            <th>Value</th>
                            <th>Original Status</th>
                            <th>Archived</th>
                            <th>Action</th>
                        </tr>
                    </thead>

                    <tbody>
                        @foreach ($orders as $order)
                            <tr>
                                <td>
                                    <div class="order-id">
                                        <div class="order-icon">
                                            <x-icon name="box" :size="22" />
                                        </div>
                                        <strong>#{{ $order->id }}</strong>
                                    </div>
                                </td>

                                <td>
                                    @php
                                        $customerName = $order->contact_name ?: 'Deleted customer';
                                        $customerEmail = $order->contact_email ?: '—';
                                    @endphp

                                    <div class="customer">
                                        <div class="customer-avatar">
                                            {{ strtoupper(substr($customerName, 0, 1)) }}
                                        </div>

                                        <div>
                                            <strong>{{ $customerName }}</strong>
                                            <span>{{ $customerEmail }}</span>
                                        </div>
                                    </div>
                                </td>

                                <td>
                                    <span class="product-count">
                                        {{ $order->orderItems->count() }}
                                        {{ \Illuminate\Support\Str::plural('item', $order->orderItems->count()) }}
                                        / {{ $order->orderItems->sum('quantity') }} units
                                    </span>
                                </td>

                                <td>
                                    <strong class="order-total">
                                        Rs. {{ number_format($order->total_amount) }}
                                    </strong>
                                </td>

                                <td>
                                    <x-status-badge :status="$order->status" />
                                </td>

                                <td>
                                    <span class="order-date">
                                        {{ $order->archived_at?->format('d M Y, H:i') ?? '—' }}
                                    </span>
                                </td>

                                <td>
                                    <a href="{{ route('order.items.list', $order->id) }}" class="view-btn">
                                        View <span>→</span>
                                    </a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @else
            <div class="empty-orders">
                <div class="empty-icon">
                    <x-icon name="receipt" :size="30" />
                </div>
                <h3>No archived orders</h3>
                <p>Archived orders will appear here for historical reference.</p>
            </div>
        @endif
    </div>
</div>
@endsection
