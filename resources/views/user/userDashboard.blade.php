<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta
        name="viewport"
        content="width=device-width, initial-scale=1.0"
    >

    <title>AYZORA - Home</title>

    <link
        rel="stylesheet"
        href="{{ asset('css/userDashboard.css') }}"
    >

</head>


<body>

@extends('layouts.userLayout')

@section('content')


<section class="hero">

    <div class="hero-content">

        <span class="hero-label">
            Welcome to AYZORA
        </span>


        <h1>

            Everything You Need,

            <span>
                All in One Place.
            </span>

        </h1>


        <p>

            Discover quality products at amazing prices.
            Browse our collection and find something you'll love.

        </p>


        <div class="hero-buttons">

            <a
                href="{{ route('product.page') }}"
                class="primary-button"
            >
                Shop Now →
            </a>


            <a
                href="{{ route('category.page') }}"
                class="secondary-button"
            >
                Explore Categories
            </a>

        </div>

    </div>


    <div class="hero-image">

        <div class="hero-circle">
            @if (file_exists(public_path('videos/hero.mp4')))
                <video
                    class="hero-video"
                    autoplay
                    muted
                    loop
                    playsinline
                    preload="auto"
                    @if (file_exists(public_path('images/hero.jpg'))) poster="{{ asset('images/hero.jpg') }}" @endif
                >
                    <source src="{{ asset('videos/hero.mp4') }}" type="video/mp4">
                </video>
            @elseif (file_exists(public_path('images/hero.jpg')))
                <img src="{{ asset('images/hero.jpg') }}" alt="AYZORA shopping">
            @elseif ($products->count() >= 3)
                <div class="hero-collage">
                    @foreach ($products->take(3) as $heroProduct)
                        <a
                            href="{{ route('product.show', $heroProduct->id) }}"
                            class="hero-tile hero-tile-{{ $loop->iteration }}"
                        >
                            <img src="{{ $heroProduct->image_url }}" alt="{{ $heroProduct->name }}">
                        </a>
                    @endforeach
                </div>
            @else
                <x-icon name="bag" :size="120" :stroke="1" />
            @endif
        </div>

    </div>

</section>


<section class="section">

    <div class="section-heading">

        <div>

            <span class="small-title">
                EXPLORE
            </span>


            <h2>
                Shop by Category
            </h2>


            <p>
                Find exactly what you're looking for.
            </p>

        </div>


        <a
            href="{{ route('category.page') }}"
            class="view-all"
        >
            View All →
        </a>

    </div>


    <div class="categories">

        @forelse($categories as $category)

            <a
                href="{{ route('product.page', ['category' => $category->id]) }}"
                class="category-card"
            >

                <div class="category-icon">

                    <img
                        src="{{ $category->image_url }}"
                        alt="{{ $category->name }}"
                    >

                </div>


                <h3>
                    {{ $category->name }}
                </h3>


                <p>

                    {{ $category->products_count }}

                    {{ $category->products_count == 1 ? 'Product' : 'Products' }}

                </p>

            </a>


        @empty

            <p>
                No categories available.
            </p>

        @endforelse

    </div>

</section>


<section class="section products-section">

    <div class="section-heading">

        <div>

            <span class="small-title">
                OUR COLLECTION
            </span>


            <h2>
                Featured Products
            </h2>


            <p>
                Check out some of our popular products.
            </p>

        </div>


        <a
            href="{{ route('product.page') }}"
            class="view-all"
        >
            View All Products →
        </a>

    </div>


    <div class="products">

        @forelse($products as $product)

            <div class="product-card">


                <div class="product-image">

                    <a href="{{ route('product.show', $product->id) }}">
<img src="{{ $product->image_url }}" alt="{{ $product->name }}">
</a>


                    @if($product->quantity > 0)

                        <span class="badge">
                            Available
                        </span>

                    @else

                        <span class="badge">
                            Out of Stock
                        </span>

                    @endif

                </div>


                <div class="product-info">


                    <span class="product-category">

                        {{ $product->category->name ?? 'Product' }}

                    </span>


                    <h3>
<a href="{{ route('product.show', $product->id) }}">{{ $product->name }}</a>
</h3>


                    <div class="product-bottom">

                        <strong>

                            Rs.
                            {{ number_format($product->price) }}

                        </strong>


                        @if($product->quantity > 0)

                            <form
                                action="{{ route('cart.add', $product->id) }}"
                                method="POST"
                            >

                                @csrf

                                <button
                                    type="submit"
                                    class="add-cart"
                                >
                                    <x-icon name="cart" :size="16" />
                                </button>

                            </form>

                        @else

                            <span class="out-stock">
                                Unavailable
                            </span>

                        @endif

                    </div>

                </div>

            </div>


        @empty

            <div class="no-products">

                <h3>
                    No Products Available
                </h3>

                <p>
                    Check back soon for new products.
                </p>

            </div>

        @endforelse

    </div>

</section>


<section class="promo">

    <div>

        <span>
            SPECIAL OFFER
        </span>


        <h2>
            Find Your Next Favorite Product
        </h2>


        <p>
            Explore our latest collection and discover
            something perfect for you.
        </p>

    </div>


    <a href="{{ route('product.page') }}">
        Explore Products →
    </a>

</section>


@endsection

</body>

</html>