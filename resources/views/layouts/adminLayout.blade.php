<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/adminLayout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}">
    <script>document.documentElement.classList.add('js')</script>
    <script src="{{ asset('js/ayzora.js') }}" defer></script>

    <title>AYZORA Admin</title>
</head>
<body>
     <div class="dashboard">


        <div class="mobile-bar">
            <button
                type="button"
                class="sidebar-toggle"
                aria-label="Toggle menu"
                aria-expanded="false"
            >
                <x-icon name="menu" :size="20" />
            </button>
            <strong>AY<span>ZORA</span></strong>
        </div>

        <div class="sidebar-overlay"></div>


        <aside class="sidebar">

            <div class="logo">
                <h2>AY<span>ZORA</span></h2>
                <small>ADMIN</small>
            </div>

            <nav>

    <a
        href="{{ route('dashboard.admin') }}"
        class="{{ request()->routeIs('dashboard.admin') ? 'active' : '' }}"
    >
        <span><x-icon name="dashboard" :size="18" /></span> Dashboard
    </a>


    <a
        href="{{ route('category.list') }}"
        class="{{ request()->routeIs('category.*') ? 'active' : '' }}"
    >
        <span><x-icon name="folder" :size="18" /></span> Categories
    </a>


    <a
        href="{{ route('product.list') }}"
        class="{{ request()->routeIs('product.*') ? 'active' : '' }}"
    >
        <span><x-icon name="bag" :size="18" /></span> Products
    </a>


    <a
        href="{{ route('user.list') }}"
        class="{{ request()->routeIs('user.*') ? 'active' : '' }}"
    >
        <span><x-icon name="users" :size="18" /></span> Users
    </a>


    <a
        href="{{ route('order.list') }}"
        class="{{ request()->routeIs('order.*') ? 'active' : '' }}"
    >
        <span><x-icon name="box" :size="18" /></span> Orders
    </a>

</nav>

            <div class="sidebar-bottom">

                <a href="{{ route('dashboard.user') }}">
                    <span><x-icon name="store" :size="18" /></span> View Store
                </a>

                <form action="{{ route('logout') }}" method="POST" class="logout-form">
                    @csrf
                    <button type="submit" class="logout">
                        <span><x-icon name="logout" :size="18" /></span> Logout
                    </button>
                </form>
            </div>

        </aside>

        <main class="main-content">
        @if (session('success'))
            <div class="flash flash-success">{{ session('success') }}</div>
        @endif

        @if (session('error') || session('Error'))
            <div class="flash flash-error">{{ session('error') ?? session('Error') }}</div>
        @endif

        @if ($errors->any())
            <div class="flash flash-error">
                @foreach ($errors->all() as $message)
                    <div>{{ $message }}</div>
                @endforeach
            </div>
        @endif

        @yield('content')
        </main>

     </div>
</body>
</html>