<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/userLayout.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}">
    <script>document.documentElement.classList.add('js')</script>
    <script src="{{ asset('js/ayzora.js') }}" defer></script>

    <title>AYZORA</title>
</head>
<body>
    @php
        $drawerItems = auth()->check()
            ? auth()->user()->carts()->with('product')->latest('id')->get()
            : collect();
        $cartCount = $drawerItems->sum('quantity');
        $firstName = auth()->check() ? \Illuminate\Support\Str::before(auth()->user()->name, ' ') : '';
    @endphp

    <nav class="navbar">

        <div class="logo">
            AY<span>ZORA</span>
        </div>

        <button
            type="button"
            class="nav-toggle"
            aria-label="Toggle menu"
            aria-expanded="false"
        >
            <x-icon name="menu" :size="20" />
            <x-icon name="close" :size="20" />
        </button>

        <div class="nav-links">

    <a
        href="{{ route('dashboard.user') }}"
        class="{{ request()->routeIs('dashboard.user') ? 'active' : '' }}"
    >
        Home
    </a>


    <a
        href="{{ route('product.page') }}"
        class="{{ request()->routeIs('product.page') ? 'active' : '' }}"
    >
        Products
    </a>


    <a
        href="{{ route('category.page') }}"
        class="{{ request()->routeIs('category.page') ? 'active' : '' }}"
    >
        Categories
    </a>


    <a
        href="{{ route('order.page') }}"
        class="{{ request()->routeIs('order.*') ? 'active' : '' }}"
    >
        My Orders
    </a>

    @if (auth()->user()->role === 'admin')
    <a href="{{ route('dashboard.admin') }}">
        Admin Panel
    </a>
    @endif

</div>
        <div class="nav-actions">

            <a href="{{ route('cart.page') }}" class="cart">
                <x-icon name="cart" :size="22" />
                @if ($cartCount > 0)
                    <span class="cart-count">{{ $cartCount }}</span>
                @endif
            </a>

            <a href="{{ route('profile.show') }}" class="user-menu {{ request()->routeIs('profile.*') ? 'active' : '' }}" aria-label="My profile">
                <div class="user-avatar">
                    {{ strtoupper(substr(auth()->user()->name, 0, 1)) }}
                </div>

                <span>Hi, {{ $firstName }}</span>
            </a>

            <form action="{{ route('logout') }}" method="POST" class="logout-form">
                @csrf
                <button type="submit" class="logout">
                    Logout
                </button>
            </form>

        </div>

    </nav>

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

    <div class="drawer-overlay" data-drawer-close></div>

    <aside
        class="cart-drawer"
        id="cart-drawer"
        role="dialog"
        aria-modal="true"
        aria-label="Shopping cart"
        aria-hidden="true"
    >
        <div class="drawer-header">
            <h2>Your Cart</h2>
            <button type="button" class="drawer-close" data-drawer-close aria-label="Close cart">
                <x-icon name="close" :size="20" />
            </button>
        </div>

        <div class="drawer-content" id="cart-drawer-content">
            @include('partials.cartDrawer')
        </div>
    </aside>


    <footer>

        <div class="footer-logo">
            <span>AYZORA</span>
        </div>

        <p>
            Your trusted online shopping destination.
        </p>

        <div class="footer-links">

            <a href="{{ route('dashboard.user') }}">Home</a>
            <a href="{{ route('product.page') }}">Products</a>
            <a href="{{ route('category.page') }}">Categories</a>
            <a href="{{ route('order.page') }}">My Orders</a>

        </div>

        <p class="copyright">
            © 2026 AYZORA. All rights reserved.
        </p>

    </footer>


</body>
</html>