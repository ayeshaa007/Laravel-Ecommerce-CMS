<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>My Profile - AYZORA</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/profile.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')

<div class="profile-page">

    <div class="page-head">

        <div>
            <span class="eyebrow">My Account</span>
            <h1>My Profile</h1>
            <p>Manage your personal information, password and orders.</p>
        </div>

    </div>


    <div class="profile-layout">

        <aside class="profile-side">

            <section class="panel profile-card">

                <div class="avatar-lg">
                    {{ strtoupper(substr($user->name, 0, 1)) }}
                </div>

                <h2>{{ $user->name }}</h2>

                <p class="profile-email">{{ $user->email }}</p>

                <dl class="profile-facts">

                    <div>
                        <dt>Phone</dt>
                        <dd>{{ $user->phone ?: 'Not added yet' }}</dd>
                    </div>

                    <div>
                        <dt>Member since</dt>
                        <dd>{{ $user->created_at->format('F Y') }}</dd>
                    </div>

                    <div>
                        <dt>Orders</dt>
                        <dd>{{ $orderCount }}</dd>
                    </div>

                </dl>

                <form action="{{ route('logout') }}" method="POST">

                    @csrf

                    <button type="submit" class="btn btn-outline btn-block">
                        <x-icon name="logout" :size="18" />
                        Logout
                    </button>

                </form>

            </section>

        </aside>


        <div class="profile-main">

            <section class="panel">

                <div class="panel-head">
                    <h2>Personal Information</h2>
                    <p>Update your name, email and phone number.</p>
                </div>

                <form
                    action="{{ route('profile.update') }}"
                    method="POST"
                    class="form-stack"
                >

                    @csrf

                    <x-field
                        bag="profile"
                        name="name"
                        label="Full Name"
                        :value="$user->name"
                        autocomplete="name"
                        maxlength="255"
                        required
                    />

                    <div class="field-row">

                        <x-field
                            bag="profile"
                            type="email"
                            name="email"
                            label="Email"
                            :value="$user->email"
                            autocomplete="email"
                            maxlength="255"
                            required
                        />

                        <x-field
                            bag="profile"
                            type="tel"
                            name="phone"
                            label="Phone Number"
                            :value="$user->phone"
                            autocomplete="tel"
                            inputmode="tel"
                            placeholder="e.g. 0300 1234567"
                            maxlength="20"
                        />

                    </div>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Save Changes
                        </button>
                    </div>

                </form>

            </section>


            <section class="panel">

                <div class="panel-head">
                    <h2>Change Password</h2>
                    <p>Your password is never shown. Enter your current password to set a new one.</p>
                </div>

                <form
                    action="{{ route('profile.password') }}"
                    method="POST"
                    class="form-stack"
                >

                    @csrf

                    <x-field
                        bag="password"
                        type="password"
                        name="current_password"
                        label="Current Password"
                        autocomplete="current-password"
                        required
                    />

                    <div class="field-row">

                        <x-field
                            bag="password"
                            type="password"
                            name="password"
                            label="New Password"
                            autocomplete="new-password"
                            required
                        />

                        <x-field
                            bag="password"
                            type="password"
                            name="password_confirmation"
                            label="Confirm New Password"
                            autocomplete="new-password"
                            required
                        />

                    </div>

                    <p class="password-hint">Use at least 6 characters.</p>

                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">
                            Change Password
                        </button>
                    </div>

                </form>

            </section>


            <section class="panel">

                <div class="panel-head profile-orders-head">

                    <div>
                        <h2>My Orders</h2>
                        <p>Your most recent orders.</p>
                    </div>

                    @if ($orderCount > 0)
                        <a href="{{ route('order.page') }}" class="view-all-link">
                            View all →
                        </a>
                    @endif

                </div>

                @forelse ($recentOrders as $order)

                    <a href="{{ route('order.items', $order->id) }}" class="profile-order">

                        <div class="profile-order-main">
                            <strong>Order #{{ $order->id }}</strong>
                            <span>
                                {{ $order->created_at->format('d M Y') }}
                                ·
                                {{ $order->order_items_count }}
                                {{ \Illuminate\Support\Str::plural('product', $order->order_items_count) }}
                            </span>
                        </div>

                        <span class="pill pill-{{ strtolower($order->status) }}">
                            {{ ucfirst($order->status) }}
                        </span>

                        <strong class="profile-order-total">
                            Rs. {{ number_format($order->total_amount) }}
                        </strong>

                    </a>

                @empty

                    <div class="profile-empty">
                        <p>You have not placed any orders yet.</p>
                        <a href="{{ route('product.page') }}" class="btn btn-primary">
                            Start Shopping
                        </a>
                    </div>

                @endforelse

            </section>

        </div>

    </div>

</div>

@endsection

</body>

</html>
