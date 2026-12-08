<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>{{ $product->name }} - AYZORA</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/productDetails.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')

<div class="details-page">

    <section class="details-card">

        <div class="details-image">

            <img
                src="{{ $product->image_url }}"
                alt="{{ $product->name }}"
            >

        </div>


        <div class="details-info">

            <a
                href="{{ route('product.page', ['category' => $product->category_id]) }}"
                class="details-category"
            >
                {{ $product->category?->name ?? 'Uncategorized' }}
            </a>


            <h1>
                {{ $product->name }}
            </h1>


            @if ($product->details && $product->details->brand)

                <p class="details-brand">
                    by <strong>{{ $product->details->brand }}</strong>
                </p>

            @endif


            <div class="details-price-row">

                <strong class="details-price">
                    Rs. {{ number_format($product->price) }}
                </strong>

                @if ($product->quantity > 0)

                    <span class="stock-tag in-stock">
                        In Stock ({{ $product->quantity }} available)
                    </span>

                @else

                    <span class="stock-tag no-stock">
                        Out of Stock
                    </span>

                @endif

            </div>


            <p class="details-short">
                {{ $product->description }}
            </p>


            @if ($product->details && !empty($product->details->colors))

                <div class="details-colors">

                    <span class="details-label">
                        Available Colors
                    </span>

                    <div class="color-list">

                        @foreach ($product->details->colors as $color)

                            @php
                                $cssColor = strtolower(str_replace(' ', '', $color));
                                $validColor = preg_match('/^[a-z]+$/', $cssColor);
                            @endphp

                            <span class="color-chip">

                                <i
                                    class="color-dot"
                                    @if ($validColor) style="background: {{ $cssColor }}" @endif
                                ></i>

                                {{ $color }}

                            </span>

                        @endforeach

                    </div>

                </div>

            @endif


            <div class="details-actions">

                @if ($product->quantity > 0)

                    <form
                        action="{{ route('cart.add', $product->id) }}"
                        method="POST"
                    >

                        @csrf

                        <button type="submit" class="cart-button">
                            <x-icon name="cart" :size="18" /> Add to Cart
                        </button>

                    </form>

                @else

                    <button type="button" class="cart-button" disabled>
                        Out of Stock
                    </button>

                @endif


                <a href="{{ route('product.page') }}" class="back-button">
                    ← Back
                </a>

            </div>

        </div>

    </section>


    <section class="details-description">

        <h2>
            Product Details
        </h2>


        @if ($product->details && $product->details->full_description)

            <p>
                {{ $product->details->full_description }}
            </p>

        @else

            <p>
                {{ $product->description }}
            </p>

        @endif


        <div class="details-table">

            <div>
                <span>Category</span>
                <strong>{{ $product->category?->name ?? 'Uncategorized' }}</strong>
            </div>

            @if ($product->details && $product->details->brand)

                <div>
                    <span>Brand</span>
                    <strong>{{ $product->details->brand }}</strong>
                </div>

            @endif

            @if ($product->details && !empty($product->details->colors))

                <div>
                    <span>Colors</span>
                    <strong>{{ implode(', ', $product->details->colors) }}</strong>
                </div>

            @endif

            <div>
                <span>Availability</span>
                <strong>{{ $product->quantity > 0 ? 'In Stock' : 'Out of Stock' }}</strong>
            </div>

        </div>

    </section>


    @if ($similarProducts->count() > 0)

        <section class="similar-section">

            <h2>
                Similar Products
            </h2>

            <div class="similar-grid">

                @foreach ($similarProducts as $similar)

                    <div class="similar-card">

                        <a
                            href="{{ route('product.show', $similar->id) }}"
                            class="similar-image"
                        >

                            <img
                                src="{{ $similar->image_url }}"
                                alt="{{ $similar->name }}"
                            >

                        </a>

                        <div class="similar-info">

                            <span class="similar-category">
                                {{ $similar->category?->name ?? 'Uncategorized' }}
                            </span>

                            <h3>
                                <a href="{{ route('product.show', $similar->id) }}">
                                    {{ $similar->name }}
                                </a>
                            </h3>

                            <div class="similar-bottom">

                                <strong>
                                    Rs. {{ number_format($similar->price) }}
                                </strong>

                                @if ($similar->quantity > 0)

                                    <form
                                        action="{{ route('cart.add', $similar->id) }}"
                                        method="POST"
                                    >

                                        @csrf

                                        <button type="submit" class="similar-cart" aria-label="Add to cart">
                                            <x-icon name="cart" :size="16" />
                                        </button>

                                    </form>

                                @else

                                    <span class="similar-out">
                                        Unavailable
                                    </span>

                                @endif

                            </div>

                        </div>

                    </div>

                @endforeach

            </div>

        </section>

    @endif

</div>

@endsection

</body>

</html>
