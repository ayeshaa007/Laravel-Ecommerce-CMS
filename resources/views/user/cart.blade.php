<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>My Cart</title>

    <link rel="stylesheet" href="{{ asset('css/cart.css') }}">
</head>

<body>

@extends('layouts.userLayout')

@section('content')

<div class="cart-page">


    <div class="page-header">

        <div>
            <span class="small-title">SHOPPING</span>

            <h1>My Cart</h1>

            <p>Review the products you want to purchase.</p>
        </div>

        <a href="{{ route('product.page') }}" class="continue-btn">
            ← Continue Shopping
        </a>

    </div>


    @if($cartItems->count() > 0)

        <div class="cart-layout">


            <div class="cart-card">

                <div class="cart-header">

                    <div>
                        <h2>Cart Items</h2>

                        <p>
                            {{ $cartItems->sum('quantity') }} {{ \Illuminate\Support\Str::plural('item', $cartItems->sum('quantity')) }} in your cart
                        </p>
                    </div>

                </div>


                @foreach($cartItems as $item)

                    @if ($item->product)

                    <div class="cart-item">


                        <div class="product-image">

                            <img
                                src="{{ $item->product->image_url }}"
                                alt="{{ $item->product->name }}"
                            >

                        </div>


                        <div class="product-info">

                            <h3>
                                {{ $item->product->name }}
                            </h3>

                            <p>
                                {{ $item->product->description }}
                            </p>

                            <span class="unit-price">
                                Rs. {{ number_format($item->product->price) }}
                            </span>

                        </div>


                        <div class="quantity-box">

                            <form action="{{ route('cart.decrease', $item->id) }}" method="POST" style="display:contents">
                                @csrf
                                <button type="submit" {{ $item->quantity <= 1 ? 'disabled' : '' }}>−</button>
                            </form>

                            <span>
                                {{ $item->quantity }}
                            </span>

                            <form action="{{ route('cart.increase', $item->id) }}" method="POST" style="display:contents">
                                @csrf
                                <button type="submit" {{ $item->product->quantity <= 0 ? 'disabled' : '' }}>+</button>
                            </form>

                        </div>


                        <div class="item-total">

                            <span>Total</span>

                            <strong>
                                Rs.
                                {{ number_format($item->product->price * $item->quantity) }}
                            </strong>

                        </div>


                        <form
                            action="{{ route('cart.delete',$item->id) }}"
                            method="POST"
                            class="remove-form"
                        >

                            @csrf

                            @method('DELETE')

                            <button type="submit" title="Remove">
                                ×
                            </button>

                        </form>

                    </div>

                    @else

                    <div class="cart-item">

                        <div class="product-info">

                            <h3>
                                Product no longer available
                            </h3>

                            <p>
                                This product has been removed from the catalog.
                            </p>

                        </div>

                        <form
                            action="{{ route('cart.delete',$item->id) }}"
                            method="POST"
                            class="remove-form"
                        >

                            @csrf

                            @method('DELETE')

                            <button type="submit" title="Remove">
                                ×
                            </button>

                        </form>

                    </div>

                    @endif

                @endforeach

            </div>


            <div class="summary-card">

                <h2>Order Summary</h2>


                <div class="summary-row">

                    <span>Subtotal</span>

                    <strong>
                        Rs. {{ number_format($total) }}
                    </strong>

                </div>


                <div class="summary-row">

                    <span>Delivery</span>

                    <strong>
                        Free
                    </strong>

                </div>


                <div class="summary-line"></div>


                <div class="summary-total">

                    <span>Total</span>

                    <strong>
                        Rs. {{ number_format($total) }}
                    </strong>

                </div>


                <a
                    href="{{ route('checkout.page') }}"
                    class="checkout-btn"
                >
                    Proceed to Checkout
                    <span>→</span>
                </a>

            </div>

        </div>


    @else


        <div class="empty-cart">

            <div class="empty-icon">
                <x-icon name="cart" :size="48" :stroke="1.3" />
            </div>

            <h2>Your Cart is Empty</h2>

            <p>
                You haven't added any products to your cart yet.
            </p>

            <a
                href="{{ route('product.page') }}"
                class="shop-btn"
            >
                Start Shopping
            </a>

        </div>

    @endif

</div>

@endsection

</body>
</html>