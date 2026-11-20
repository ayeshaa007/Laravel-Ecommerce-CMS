<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>Checkout - AYZORA</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/checkout.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')

<div class="checkout-page">

    <div class="page-head">

        <div>
            <span class="eyebrow">Secure Checkout</span>
            <h1>Checkout</h1>
            <p>Enter your delivery details and confirm your order.</p>
        </div>

        <a href="{{ route('cart.page') }}" class="btn btn-outline">
            ← Back to Cart
        </a>

    </div>


    <form
        action="{{ route('order.handle') }}"
        method="POST"
        class="checkout-layout"
    >

        @csrf

        <div class="checkout-fields">

            <section class="panel">

                <div class="panel-head">
                    <h2>Contact Information</h2>
                    <p>We will use these details to reach you about your order.</p>
                </div>

                <div class="form-stack">

                    <x-field
                        bag="checkout"
                        name="customer_name"
                        label="Full Name"
                        :value="$defaults['customer_name']"
                        autocomplete="name"
                        maxlength="255"
                        required
                    />

                    <div class="field-row">

                        <x-field
                            bag="checkout"
                            type="email"
                            name="customer_email"
                            label="Email"
                            :value="$defaults['customer_email']"
                            autocomplete="email"
                            maxlength="255"
                            required
                        />

                        <x-field
                            bag="checkout"
                            type="tel"
                            name="phone"
                            label="Phone Number"
                            :value="$defaults['phone']"
                            autocomplete="tel"
                            inputmode="tel"
                            placeholder="e.g. 0300 1234567"
                            maxlength="20"
                            required
                        />

                    </div>

                </div>

            </section>


            <section class="panel">

                <div class="panel-head">
                    <h2>Delivery Address</h2>
                    <p>Where should we deliver your order?</p>
                </div>

                <div class="form-stack">

                    <x-field
                        bag="checkout"
                        name="address"
                        label="Complete Address"
                        :value="$defaults['address']"
                        :textarea="true"
                        autocomplete="street-address"
                        placeholder="House / flat number, street, area"
                        maxlength="500"
                        required
                    />

                    <div class="field-row">

                        <x-field
                            bag="checkout"
                            name="city"
                            label="City"
                            :value="$defaults['city']"
                            autocomplete="address-level2"
                            maxlength="100"
                            required
                        />

                        <x-field
                            bag="checkout"
                            name="state"
                            label="Province"
                            :value="$defaults['state']"
                            autocomplete="address-level1"
                            maxlength="100"
                            required
                        />

                    </div>

                    <div class="field-row">

                        <x-field
                            bag="checkout"
                            name="postal_code"
                            label="Postal Code"
                            :value="$defaults['postal_code']"
                            autocomplete="postal-code"
                            maxlength="20"
                        />

                        <x-field
                            bag="checkout"
                            name="landmark"
                            label="Landmark / Location"
                            :value="$defaults['landmark']"
                            placeholder="e.g. Near the main market"
                            maxlength="255"
                        />

                    </div>

                </div>

            </section>


            <section class="panel">

                <div class="panel-head">
                    <h2>Payment Method</h2>
                </div>

                <div class="payment-options">

                    @foreach (\App\Models\Order::PAYMENT_METHODS as $key => $label)

                        <label class="payment-option">

                            <input
                                type="radio"
                                name="payment_method"
                                value="{{ $key }}"
                                {{ old('payment_method', $defaults['payment_method']) === $key ? 'checked' : '' }}
                            >

                            <span class="payment-body">
                                <strong>{{ $label }}</strong>
                                <small>Pay in cash when your order arrives at your door.</small>
                            </span>

                        </label>

                    @endforeach

                </div>

                @if ($errors->checkout->has('payment_method'))
                    <span class="field-error" role="alert">{{ $errors->checkout->first('payment_method') }}</span>
                @endif

            </section>

        </div>


        <aside class="checkout-summary">

            <section class="panel">

                <div class="panel-head">
                    <h2>Order Summary</h2>
                    <p>{{ $cartItems->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $cartItems->sum('quantity')) }}</p>
                </div>

                <div class="summary-items">

                    @foreach ($cartItems as $item)

                        @if ($item->product)

                            <div class="summary-item">

                                <div class="summary-thumb">
                                    <img
                                        src="{{ $item->product->image_url }}"
                                        alt="{{ $item->product->name }}"
                                    >
                                </div>

                                <div class="summary-name">
                                    <strong>{{ $item->product->name }}</strong>
                                    <span>{{ $item->quantity }} × Rs. {{ number_format($item->product->price) }}</span>
                                </div>

                                <strong class="summary-line-total">
                                    Rs. {{ number_format($item->product->price * $item->quantity) }}
                                </strong>

                            </div>

                        @endif

                    @endforeach

                </div>

                <div class="summary-totals">

                    <div>
                        <span>Subtotal</span>
                        <strong>Rs. {{ number_format($total) }}</strong>
                    </div>

                    <div>
                        <span>Delivery</span>
                        <strong>Free</strong>
                    </div>

                    <div class="grand-total">
                        <span>Total</span>
                        <strong>Rs. {{ number_format($total) }}</strong>
                    </div>

                </div>

                <button type="submit" class="btn btn-primary btn-block place-order">
                    Place Order
                </button>

                <p class="summary-note">
                    You will pay Rs. {{ number_format($total) }} in cash on delivery.
                </p>

            </section>

        </aside>

    </form>

</div>

@endsection

</body>

</html>
