<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link
        rel="stylesheet"
        href="{{ asset('css/categoryList.css') }}"
    >
    <title>Category list</title>
</head>
<body>
   @extends('layouts.adminLayout')

@section('content')

<div class="categories-page">


    <div class="page-header">

        <div>
            <h1>Categories</h1>

            <p>
                Manage all product categories in your store.
            </p>
        </div>

        <a href="{{ route('category.add.form') }}" class="add-category-btn">
            + Add Category
        </a>

    </div>


    <div class="categories-card">


        <div class="card-header">

            <div>
                <h2>All Categories</h2>

                <p>
                    Organize your products by category
                </p>
            </div>

            <span class="category-count">
                {{ $categories->count() }} {{ \Illuminate\Support\Str::plural('Category', $categories->count()) }}
            </span>

        </div>


        <div class="table-container">

            <table>

                <thead>

                    <tr>
                        <th>ID</th>
                        <th>Category</th>
                        <th>Description</th>
                        <th>Products</th>
                        <th>Actions</th>
                    </tr>

                </thead>


                <tbody>

                    @forelse ($categories as $category)

                        <tr>


                            <td>
                                #{{ $category->id }}
                            </td>


                            <td>

                                <div class="category-info">

                                    <div class="category-icon">

    <img
        src="{{ $category->image_url }}"
        alt="{{ $category->name }}"
    >

</div>

                                    <div>

                                        <strong>
                                            {{ $category->name }}
                                        </strong>

                                        <small>
                                            Category #{{ $category->id }}
                                        </small>

                                    </div>

                                </div>

                            </td>


                            <td>

                                <span class="description">

                                    {{ $category->description
                                        ? Str::limit($category->description, 55)
                                        : 'No description'
                                    }}

                                </span>

                            </td>


                            <td>

                                <span class="product-count-badge">

                                    {{ $category->products_count }}

                                    {{ $category->products_count == 1 ? 'Product' : 'Products' }}

                                </span>

                            </td>


                            <td>

                                <div class="actions">


                                    @can('categories.edit')
                                    <a
                                        href="{{route('category.edit.form',$category->id)}}"
                                        class="edit-btn"
                                    >
                                        Edit
                                    </a>
                                    @endcan


                                    @can('categories.delete')
                                    <form
                                        action="{{route('category.delete',$category->id)}}"
                                        method="POST"
                                        onsubmit="return confirm('Are you sure you want to delete this category?')"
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
                                colspan="5"
                                class="no-categories"
                            >

                                <div class="empty-state">

                                    <div class="empty-icon">
                                        <x-icon name="folder" :size="48" :stroke="1.3" />
                                    </div>

                                    <h3>
                                        No Categories Found
                                    </h3>

                                    <p>
                                        You haven't created any product categories yet.
                                    </p>

                                    <a href="{{ route('category.add.form') }}" class="empty-add-btn">
                                        + Add Category
                                    </a>

                                </div>

                            </td>

                        </tr>

                    @endforelse

                </tbody>

            </table>

        </div>

    </div>

</div>

@endsection

</body>
</html>