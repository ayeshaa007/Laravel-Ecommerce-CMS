<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
     <link
        rel="stylesheet"
        href="{{ asset('css/userList.css') }}"
    >
    <title>Document</title>
</head>
<body>
    @extends('layouts.adminLayout')

@section('content')

<div class="users-page">


    <div class="page-header">

        <div>

            <h1>Users</h1>

            <p>
                Manage all registered users in your store.
            </p>

        </div>

    </div>


    <div class="filter-bar">

        <form
            action="{{ route('user.list') }}"
            method="GET"
        >


            <div class="search-box">

                <input
                    type="text"
                    name="search"
                    placeholder="Search users..."
                    value="{{ request('search') }}"
                >

                <span><x-icon name="search" :size="18" /></span>

            </div>


            <button class="search-btn" type="search">

                Search

            </button>


        </form>

    </div>


    <div class="users-card">


        <div class="card-header">

            <div>

                <h2>All Users</h2>

                <p>
                    View registered users and their information
                </p>

            </div>

            <span class="user-count">

                {{ $users->count() }}

                {{ $users->count() == 1 ? 'User' : 'Users' }}

            </span>

        </div>


        <div class="table-container">

            <table>

                <thead>

                    <tr>

                        <th>ID</th>

                        <th>User</th>

                        <th>Email</th>

                        <th>Actions</th>

                    </tr>

                </thead>


                <tbody>

                    @forelse ($users as $user)

                        <tr>


                            <td>

                                #{{ $user->id }}

                            </td>


                            <td>

                                <div class="user-info">

                                    <div class="user-avatar">

                                        {{ strtoupper(substr($user->name, 0, 1)) }}

                                    </div>

                                    <div>

                                        <strong>
                                            <a href="{{ route('user.show', $user->id) }}" class="user-name-link">{{ $user->name }}</a>
                                        </strong>

                                        <small>
                                            User #{{ $user->id }}
                                        </small>

                                    </div>

                                </div>

                            </td>


                            <td>

                                <span class="email">

                                    {{ $user->email }}

                                </span>

                            </td>


                            <td>

                                <div class="actions">

                                    <a
                                        href="{{ route('user.show', $user->id) }}"
                                        class="view-btn"
                                    >
                                        View
                                    </a>
                                   @can('customers.delete')
                                   <form
                                        action="{{ route('user.delete', $user->id) }}"
                                        method="POST"

                                        onsubmit="
                                            return confirm(
                                                'Are you sure you want to delete this user?'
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
                                colspan="4"
                                class="no-users"
                            >

                                <div class="empty-state">

                                    <div class="empty-icon">
                                        <x-icon name="user" :size="48" :stroke="1.3" />
                                    </div>

                                    <h3>
                                        No Users Found
                                    </h3>

                                    <p>
                                        There are no registered users yet.
                                    </p>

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