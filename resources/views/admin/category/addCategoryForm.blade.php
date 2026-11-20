<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title>Add Category</title>

    <link rel="stylesheet" href="{{ asset('css/addCategoryForm.css') }}">
</head>

<body>

@extends('layouts.adminLayout')

        @section('content')


        <div class="page-header">

            <div>
                <h1>Add Category</h1>

                <p>
                    Create a new product category.
                </p>
            </div>

            <a href="{{ route('category.list') }}" class="back-button">
                ← Back to Categories
            </a>

        </div>


        <div class="form-card">

            <form action="{{ route('category.add')}}" method="POST">

                @csrf


                <div class="form-group">

                    <label for="name">
                        Category Name
                    </label>

                    <input
                        type="text"
                        id="name"
                        name="name"
                        placeholder="Enter category name"
                            value="{{ old('name') }}"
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
                        placeholder="Enter category image url"
                            value="{{ old('image') }}"
                    >

                </div>


                <div class="form-group">

                    <label for="description">
                        Description
                    </label>

                    <textarea
                        id="description"
                        name="description"
                        rows="6"
                        placeholder="Write a short description for this category..."
                    >{{ old('description') }}</textarea>

                </div>


                <div class="form-actions">

                    <a href="{{ route('category.list') }}" class="cancel-button">
                        Cancel
                    </a>

                    <button type="submit" class="save-button">
                        Add Category
                    </button>

                </div>

            </form>

        </div>
@endsection


</body>

</html>