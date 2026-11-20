<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/categories.css') }}">

    <title>Categories</title>
</head>
<body>
    @extends('layouts.userLayout')

@section('content')

<div class="categories-page">


    <div class="page-header">

        <div>

            <span class="small-title">
                EXPLORE
            </span>

            <h1>
                Categories
            </h1>

            <p>
                Browse our products by category.
            </p>

        </div>


        <a
            href="{{ route('product.page') }}"
            class="shop-btn"
        >
            <x-icon name="bag" :size="18" /> Shop Products
        </a>

    </div>


    <div class="filter-bar">

        <form
            action="{{ route('category.page') }}"
            method="GET"
        >

            <div class="search-box">

                <span>
                    <x-icon name="search" :size="18" />
                </span>

                <input
                    type="text"
                    name="search"
                    placeholder="Search categories..."
                    value="{{ request('search') }}"
                >

            </div>


            <button type="submit">
                Search
            </button>

        </form>

    </div>


    <div class="categories-card">


        <div class="card-header">

            <div>

                <h2>
                    All Categories
                </h2>

                <p>
                    Find collections you're looking for.
                </p>

            </div>


            <span class="category-count">

                {{ $categories->total() }}

                {{ \Illuminate\Support\Str::plural('Category', $categories->total()) }}

            </span>

        </div>


        <div class="category-grid">


            @forelse ($categories as $category)


                <a
                    href="{{ route('product.page', ['category' => $category->id]) }}"
                    class="category-card"
                >


                    <div class="category-image">

    <img
        src="{{ $category->image_url }}"
        alt="{{ $category->name }}"
    >

</div>


                    <div class="category-info">

                        <h3>
                            {{ $category->name }}
                        </h3>

                        <p>

                            {{ $category->products_count }}

                            Products

                        </p>

                    </div>


                    <span class="category-arrow">
                        →
                    </span>


                </a>


            @empty


                <div class="no-categories">

                    <div class="empty-icon">
                        <x-icon name="folder" :size="48" :stroke="1.3" />
                    </div>

                    <h3>
                        No Categories Found
                    </h3>

                    <p>
                        No categories match your search.
                    </p>

                </div>


            @endforelse


        </div>


        <div class="pagination">

            {{ $categories->withQueryString()->links() }}

        </div>


    </div>


</div>

@endsection
</body>
</html>