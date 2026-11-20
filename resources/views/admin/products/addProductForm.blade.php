<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Product</title>

    <link rel="stylesheet" href="{{ asset('css/addProductForm.css') }}">
</head>

<body>

@extends('layouts.adminLayout')

        @section('content')


        <div class="page-header">

            <div>
                <h1>Add Product</h1>
                <p>Add a new product to your store.</p>
            </div>

            <a href="{{ route('product.list') }}" class="back-button">
                ← Back to Products
            </a>

        </div>


        <div class="form-card">

            <form action="{{route('product.add')}}" method="POST" enctype="multipart/form-data">

                @csrf

                <div class="form-grid">


                    <div class="form-group full-width">

                        <label for="name">
                            Product Name
                        </label>

                        <input
                            type="text"
                            id="name"
                            name="name"
                            placeholder="Enter product name"
                            value="{{ old('name') }}"
                        >

                    </div>


                    <div class="form-group">

                        <label for="category">
                            Category
                        </label>

                        <select id="category" name="category_id">

                            <option value="">
                                Select Category
                            </option>

                            @foreach ($categories as $category)
                               <option value="{{$category->id}}" {{ old('category_id') == $category->id ? 'selected' : '' }}>
                                 {{$category->name}}
                            </option>
                            @endforeach

                        </select>

                    </div>


                    <div class="form-group">

                        <label for="price">
                            Price
                        </label>

                        <input
                            type="number"
                            id="price"
                            name="price"
                            step="0.01"
                            placeholder="Enter price"
                            value="{{ old('price') }}"
                        >

                    </div>


                    <div class="form-group">

                        <label for="quantity">
                            Stock Quantity
                        </label>

                        <input
                            type="number"
                            id="quantity"
                            name="quantity"
                            min="0"
                            placeholder="Enter quantity"
                            value="{{ old('quantity') }}"
                        >

                    </div>


                    <div class="form-group">

                        <label for="image">
                            Image URL
                        </label>

                        <input
                            type="text"
                            id="image"
                            name="image"
                            value="{{ old('image') }}"

                        >


                    </div>


                    <div class="form-group full-width">

                        <label for="description">
                            Product Description
                        </label>

                        <textarea
                            id="description"
                            name="description"
                            rows="6"
                            placeholder="Write a description for your product..."
                        >{{ old('description') }}</textarea>

                    </div>


                    <div class="form-group">

                        <label for="brand">
                            Brand
                        </label>

                        <input
                            type="text"
                            id="brand"
                            name="brand"
                            placeholder="Enter brand name"
                            value="{{ old('brand') }}"
                        >

                    </div>


                    <div class="form-group">

                        <label for="colors">
                            Available Colors
                        </label>

                        <input
                            type="text"
                            id="colors"
                            name="colors"
                            placeholder="e.g. Black, White, Blue"
                            value="{{ old('colors') }}"
                        >

                    </div>


                    <div class="form-group full-width">

                        <label for="full_description">
                            Detailed Description
                        </label>

                        <textarea
                            id="full_description"
                            name="full_description"
                            rows="5"
                            placeholder="Write the full product details"
                        >{{ old('full_description') }}</textarea>

                    </div>


                </div>


                <div class="form-actions">

                    <a href="{{route('dashboard.admin')}}" class="cancel-button">
                        Cancel
                    </a>

                    <button type="submit" class="save-button">
                        Add Product
                    </button>

                </div>

            </form>

        </div>

    @endsection

</body>
</html>