<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <meta
        http-equiv="X-UA-Compatible"
        content="ie=edge"
    >

    <title>Order List</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/orderList.css') }}"
    >

</head>


<body>

@extends('layouts.adminLayout')

@section('content')


<div class="orders-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                MANAGEMENT
            </span>

            <h1>
                Orders
            </h1>

            <p>
                Manage customer orders and their status.
            </p>

        </div>

    </div>


    <div class="orders-card">


        <div class="card-header">

            <div>

                <h2>
                    All Orders
                </h2>

                <p>
                    View and manage customer orders.
                </p>

            </div>


            <div style="display: flex; align-items: center; gap: 12px;">
                <a href="{{ route('order.archived') }}" class="view-btn">
                    Archived Orders
                </a>

                <span class="order-count">

                    {{ $orders->count() }}

                    {{ \Illuminate\Support\Str::plural('Order', $orders->count()) }}

                </span>
            </div>

        </div>

        @if(auth()->user()->can('orders.export') || auth()->user()->can('inventory.export'))
        <div class="export-actions">
            @can('orders.export')
            <a href="{{ route('orders.export.csv') }}" class="export-btn export-btn-csv">
                <x-icon name="download" :size="16" />
                Export Orders CSV
            </a>
            @endcan
            @can('inventory.export')
            <a href="{{ route('inventory.export.csv') }}" class="export-btn export-btn-csv">
                <x-icon name="download" :size="16" />
                Export Inventory CSV
            </a>
            @endcan
        </div>
        @endif


        @if($orders->count() > 0)


            <div class="table-wrapper">

                <table>

                    <thead>

                        <tr>

                            <th>
                                Order
                            </th>

                            <th>
                                Customer
                            </th>

                            <th>
                                Products
                            </th>

                            <th>
                                Total
                            </th>

                            <th>
                                Date
                            </th>

                            <th>
                                Status
                            </th>

                            <th>
                                Action
                            </th>

                        </tr>

                    </thead>


                    <tbody>


                    @foreach($orders as $order)


                        <tr>


                            <td>

                                <div class="order-id">

                                    <div class="order-icon">
                                        <x-icon name="box" :size="22" />
                                    </div>

                                    <strong>
                                        #{{ $order->id }}
                                    </strong>

                                </div>

                            </td>


                            <td>

                                <div class="customer">

                                    @php
                                        $customerName = $order->contact_name ?: 'Deleted customer';
                                        $customerEmail = $order->contact_email ?: '—';
                                    @endphp

                                    <div class="customer-avatar">

                                        {{ strtoupper(substr($customerName, 0, 1)) }}

                                    </div>


                                    <div>

                                        <strong>
                                            {{ $customerName }}
                                        </strong>

                                        <span>
                                            {{ $customerEmail }}
                                        </span>

                                    </div>

                                </div>

                            </td>


                            <td>

                                <span class="product-count">

                                    {{ $order->order_items_count }}

                                    {{ $order->order_items_count == 1 ? 'Product' : 'Products' }}

                                </span>

                            </td>


                            <td>

                                <strong class="order-total">

                                    Rs.
                                    {{ number_format($order->total_amount) }}

                                </strong>

                            </td>


                            <td>

                                <span class="order-date">

                                    {{ $order->created_at->format('d M Y') }}

                                </span>

                            </td>


                            <td>

                                <x-status-badge :status="$order->status" />

                            </td>


                            <td>

                                <div class="action-buttons">
                                    <a
                                        href="{{ route('order.items.list',$order->id) }}"
                                        class="view-btn"
                                    >
                                        View
                                        <span>→</span>
                                    </a>

                                    <div class="dropdown-actions">
                                        <button class="action-dropdown-btn" onclick="toggleDropdown({{ $order->id }})">
                                            ⋮
                                        </button>
                                        <div class="action-dropdown-menu" id="dropdown-{{ $order->id }}">
                                            <a href="{{ route('order.invoice', $order->id) }}" class="dropdown-item">
                                                <x-icon name="file-text" :size="14" />
                                                Invoice PDF
                                            </a>
                                            <a href="{{ route('order.packing.slip', $order->id) }}" class="dropdown-item">
                                                <x-icon name="box" :size="14" />
                                                Packing Slip
                                            </a>
                                        </div>
                                    </div>
                                </div>

                            </td>


                        </tr>


                    @endforeach


                    </tbody>

                </table>

            </div>


        @else


            <div class="empty-orders">

                <div class="empty-icon">
                    <x-icon name="box" :size="48" :stroke="1.3" />
                </div>

                <h3>
                    No Orders Found
                </h3>

                <p>
                    There are no customer orders yet.
                </p>

            </div>


        @endif


    </div>


</div>


@endsection

</body>

</html>