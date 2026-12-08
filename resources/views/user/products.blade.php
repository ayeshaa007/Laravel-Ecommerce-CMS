<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/products.css') }}">

    <title>Products</title>
</head>
<body>
    @extends('layouts.userLayout')

@section('content')

<div class="products-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                OUR STORE
            </span>

            <h1>
                Products
            </h1>

            <p>
                Discover quality products at amazing prices.
            </p>

        </div>


        <a href="{{ route('cart.page') }}" class="cart-btn">
            <x-icon name="cart" :size="18" /> My Cart
        </a>

    </div>


    <div class="filter-bar">

        <form
            action="{{ route('product.page') }}"
            method="GET"
        >


            <div class="search-box">

                <span>
                    <x-icon name="search" :size="18" />
                </span>

                <input
                    type="text"
                    name="search"
                    placeholder="Search products..."
                    value="{{ request('search') }}"
                >

            </div>


            <select name="category">

                <option value="">
                    All Categories
                </option>


                @foreach ($categories as $category)

                    <option
                        value="{{ $category->id }}"

                        {{ request('category') == $category->id ? 'selected' : '' }}
                    >

                        {{ $category->name }}

                    </option>

                @endforeach

            </select>


            <button type="submit">
                Filter
            </button>


        </form>

    </div>


    <div class="products-card">


        <div class="card-header">

            <div>

                <h2>
                    {{ $selectedCategory ? $selectedCategory->name : 'All Products' }}
                </h2>

                <p>
                    @if ($selectedCategory)
                        Showing products in this category.
                        <a href="{{ route('product.page') }}" class="clear-filter">Clear filter <x-icon name="close" :size="12" /></a>
                    @else
                        Browse our complete collection
                    @endif
                </p>

            </div>


            <span class="product-count">

                {{ $products->total() }}

                {{ \Illuminate\Support\Str::plural('Product', $products->total()) }}

            </span>

        </div>


        <div class="product-grid">


            @forelse ($products as $product)


                <div class="product-card">


                    <div class="product-image">

                        <a href="{{ route('product.show', $product->id) }}">
<img src="{{ $product->image_url }}" alt="{{ $product->name }}">
</a>


                        @if ($product->quantity > 0)

                            <span class="stock">
                                In Stock
                            </span>

                        @else

                            <span class="out-stock">
                                Out of Stock
                            </span>

                        @endif

                    </div>


                    <div class="product-info">


                        <span class="category">

                            {{ $product->category?->name ?? 'Uncategorized' }}

                        </span>


                        <h3>
<a href="{{ route('product.show', $product->id) }}">{{ $product->name }}</a>
</h3>


                        <p>

                            {{ Str::limit($product->description, 65) }}

                        </p>


                        <div class="product-bottom">


                            <div>

                                <small>
                                    Price
                                </small>

                                <strong>

                                    Rs.
                                    {{ number_format($product->price, 2) }}

                                </strong>

                            </div>


                            @if ($product->quantity > 0)

                               <form
                                        action="{{ route('cart.add', $product->id) }}"
                                        method="POST"    >

                                        @csrf


                                        <button
                                            type="submit"
                                            class="add-cart"
                                        >

                                           <x-icon name="cart" :size="16" />

                                        </button>

                                    </form>

                            @else

                                <span class="add-cart disabled">
                                    <x-icon name="cart" :size="16" />
                                </span>

                            @endif


                        </div>


                    </div>


                </div>


            @empty


                <div class="no-products">

                    <div class="empty-icon">
                        <x-icon name="bag" :size="48" :stroke="1.3" />
                    </div>

                    <h3>
                        No Products Found
                    </h3>

                    <p>
                        No products match your search or selected category.
                    </p>

                </div>


            @endforelse


        </div>


        <div class="pagination">

            {{ $products->withQueryString()->links() }}

        </div>


    </div>


    <div class="promo">

        <div>

            <span>
                SPECIAL OFFER
            </span>

            <h2>
                Find Your Next Favorite Collection
            </h2>

            <p>
                Explore our collection and discover something perfect for you.
            </p>

        </div>


        <a href="{{ route('category.page') }}">
            Explore Categories →
        </a>

    </div>


</div>

@endsection
</body>
</html>