<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard</title>

    <link rel="stylesheet" href="{{ asset('css/adminDashboard.css') }}">
</head>

<body>


        @extends('layouts.adminLayout')

        @section('content')


            <header class="topbar">

                <div>
                    <h1>Dashboard</h1>
                    <p>Welcome back, Admin</p>
                </div>

                <div class="admin-profile">
                    <div class="avatar">A</div>

                    <div>
                        <strong>Admin</strong>
                        <small>Administrator</small>
                    </div>
                </div>

            </header>


            <section class="stats">

                @can('products.view')
                <div class="stat-card">
                    <div class="stat-icon products-icon"><x-icon name="bag" :size="24" /></div>

                    <div>
                        <p>Total Products</p>
                        <h2>{{$productCount}}</h2>
                    </div>
                </div>
                @endcan


                @can('categories.view')
                <div class="stat-card">
                    <div class="stat-icon category-icon"><x-icon name="folder" :size="24" /></div>

                    <div>
                        <p>Categories</p>
                        <h2>{{ $categoryCount}}</h2>
                    </div>
                </div>
                @endcan


                @can('orders.view')
                <div class="stat-card">
                    <div class="stat-icon order-icon"><x-icon name="box" :size="24" /></div>

                    <div>
                        <p>Total Orders</p>
                       <h2>{{ $orderCount }}</h2>
                    </div>
                </div>
                @endcan


                @can('customers.view')
                <div class="stat-card">
                    <div class="stat-icon user-icon"><x-icon name="users" :size="24" /></div>

                    <div>
                        <p>Customers</p>
                        <h2>{{$userCount}}</h2>
                    </div>
                </div>
                @endcan

            </section>


            <section class="section">

                <div class="section-header">
                    <div>
                        <h2>Quick Actions</h2>
                        <p>Manage your store quickly</p>
                    </div>
                </div>


                <div class="quick-actions">

                    @can('products.create')
                    <a href="{{route('product.add.form')}}" class="action-card">
                        <div class="action-icon"><x-icon name="plus" :size="24" /></div>
                        <div>
                            <h3>Add Product</h3>
                            <p>Create a new product</p>
                        </div>
                    </a>
                    @endcan


                    @can('categories.create')
                    <a href="{{route('category.add.form')}}" class="action-card">
                        <div class="action-icon"><x-icon name="folder" :size="24" /></div>
                        <div>
                            <h3>Add Category</h3>
                            <p>Create a new category</p>
                        </div>
                    </a>
                    @endcan


                    @can('orders.view')
                    <a href="{{ route('order.list') }}" class="action-card">
                        <div class="action-icon"><x-icon name="box" :size="24" /></div>
                        <div>
                            <h3>View Orders</h3>
                            <p>Manage customer orders</p>
                        </div>
                    </a>
                    @endcan

                </div>

            </section>


            @canany(['stock.view'])
            <section class="section">

                <div class="section-header">

                    <div>
                        <h2>Low Stock Alert</h2>
                        <p>Products at or below their low-stock threshold</p>
                    </div>

                    <span class="badge badge--{{ $lowStockCount > 0 ? 'warning' : 'success' }}">
                        {{ $lowStockCount }} {{ \Illuminate\Support\Str::plural('SKU', $lowStockCount) }}
                    </span>

                </div>

                <div class="table-container">

                    <table class="table-admin">

                        <thead>
                            <tr>
                                <th>Product</th>
                                <th>Category</th>
                                <th>In Stock</th>
                                <th>Threshold</th>
                                <th>Status</th>
                            </tr>
                        </thead>

                        <tbody>

                            @forelse ($lowStockProducts as $product)
                                <tr>
                                    <td>{{ $product->name }}</td>
                                    <td>{{ $product->category?->name ?? '—' }}</td>
                                    <td class="num">{{ $product->quantity }}</td>
                                    <td class="num">{{ $product->low_stock_threshold }}</td>
                                    <td><x-status-badge :status="$product->quantity <= 0 ? 'out of stock' : 'low'" /></td>
                                </tr>
                            @empty
                                <tr><td colspan="5" style="text-align:center; padding:30px;">All products are above their thresholds.</td></tr>
                            @endforelse

                        </tbody>
                    </table>
                </div>

            </section>
            @endcanany


            @can('orders.view')
            <section class="section">

                <div class="section-header">

                    <div>
                        <h2>Recent Orders</h2>
                        <p>Latest customer orders</p>
                    </div>

                    <a href="{{ route('order.list') }}" class="view-all">View All</a>

                </div>


                <div class="table-container">

                    <table>

                        <thead>
                            <tr>
                                <th>Order ID</th>
                                <th>Customer</th>
                                <th>Product</th>
                                <th>Amount</th>
                                <th>Status</th>
                                <th>Date</th>
                                <th>Action</th>
                            </tr>
                        </thead>


                        <tbody>

    @forelse($recentOrders as $order)

        <tr>


            <td>
                #{{ $order->id }}
            </td>


            <td>

                {{ $order->contact_name ?: 'Deleted customer' }}

            </td>


            <td>

                {{ $order->orderItems->count() }}

                {{ $order->orderItems->count() == 1 ? 'Product' : 'Products' }}

            </td>


            <td>

                Rs.
                {{ number_format($order->total_amount) }}

            </td>


            <td>

                <span class="badge badge--{{ $order->status === 'delivered' ? 'success' : ($order->status === 'cancelled' ? 'danger' : ($order->status === 'shipped' ? 'purple' : ($order->status === 'processing' ? 'info' : 'warning'))) }}">

                    {{ ucfirst($order->status) }}

                </span>
                {{-- prefer the component: <x-status-badge :status="$order->status" /> --}}

            </td>


            <td>

                {{ $order->created_at->format('d M Y') }}

            </td>


<td>

    <a
        href="{{ route('order.items.list', $order->id) }}"
        class="view-btn"
    >
        View
    </a>

</td>

        </tr>

    @empty

        <tr>

            <td
                colspan="7"
                style="text-align: center; padding: 30px;"
            >

                No orders found.

            </td>

        </tr>

    @endforelse

</tbody>
                    </table>

                </div>

            </section>
            @endcan

        @endsection


</body>
</html>