<!DOCTYPE html>
<html lang="en">

<head>

    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <meta http-equiv="X-UA-Compatible" content="ie=edge">

    <link
        rel="stylesheet"
        href="{{ asset('css/productList.css') }}"
    >

    <title>Products</title>

</head>


<body>

@extends('layouts.adminLayout')


@section('content')


<div class="products-page">


    <div class="page-header">

        <div>

            <h1>Products</h1>

            <p>
                Manage all products in your store.
            </p>

        </div>


        @can('products.create')
            <a
                href="{{ route('product.add.form') }}"
                class="add-product-btn"
            >
                + Add Product
            </a>
        @endcan

    </div>


    <div class="filter-bar">

        <form
            action="{{ route('product.list') }}"
            method="GET"
        >


            <div class="search-box">

                <input
                    type="text"
                    name="search"
                    placeholder="Search products..."
                    value="{{ request('search') }}"
                >

                <span><x-icon name="search" :size="18" /></span>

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


        <div class="table-header">

            <div>

                <h2>
                    All Products
                </h2>

                <p>
                    Manage your store inventory
                </p>

            </div>


            <span class="product-count">

                {{ $products->total() }}

                {{ \Illuminate\Support\Str::plural('Product', $products->total()) }}

            </span>

        </div>


        <div class="table-container">


            <table>


                <thead>

                    <tr>

                        <th>ID</th>

                        <th>Product</th>

                        <th>Category</th>

                        <th>Price</th>

                        <th>Quantity</th>

                        <th>Status</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>


                    @forelse ($products as $product)


                        <tr>


                            <td>

                                #{{ $product->id }}

                            </td>


                            <td>

                                <div class="product-info">


                                    <img
                                        src="{{ $product->image_url }}"
                                        alt="{{ $product->name }}"
                                    >


                                    <div>

                                        <strong>

                                            {{ $product->name }}

                                        </strong>


                                        <small>

                                            {{ Str::limit($product->description, 45) }}

                                        </small>

                                    </div>


                                </div>

                            </td>


                            <td>

                                <span class="category">

                                    {{ $product->category?->name ?? 'Uncategorized' }}

                                </span>

                            </td>


                            <td>

                                <strong>

                                    Rs.
                                    {{ number_format($product->price, 2) }}

                                </strong>

                            </td>


                            <td>

                                {{ $product->quantity }}

                            </td>


                            <td>


                                @if ($product->quantity > 0)

                                    <span class="status available">

                                        In Stock

                                    </span>

                                @else

                                    <span class="status out">

                                        Out of Stock

                                    </span>

                                @endif


                            </td>


                            <td>


                                <div class="actions">


                                    @can('products.edit')
                                    <a
                                        href="{{ route('product.edit.form', $product->id) }}"
                                        class="edit-btn"
                                    >

                                        Edit

                                    </a>
                                    @endcan


                                    @can('products.delete')
                                    <form
                                        action="{{ route('product.delete', $product->id) }}"
                                        method="POST"

                                        onsubmit="
                                            return confirm(
                                                'Are you sure you want to delete this product?'
                                            )
                                        "
                                    >

                                        @csrf

                                        @method('DELETE')


                                        <button
                                            type="submit"
                                            class="delete-btn"
                                        >

                                            Delete

                                        </button>

                                    </form>
                                    @endcan


                                </div>


                            </td>


                        </tr>


                    @empty


                        <tr>

                            <td
                                colspan="7"
                                class="no-products"
                            >

                                No products found.

                            </td>

                        </tr>


                    @endforelse


                </tbody>


            </table>


        </div>


            <div class="pagination">

                {{ $products->withQueryString()->links() }}

            </div>


    </div>


</div>


@endsection


</body>

</html>