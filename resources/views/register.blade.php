<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta http-equiv="X-UA-Compatible" content="ie=edge">
    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
    <link rel="stylesheet" href="{{ asset('css/motion.css') }}">
    <script>document.documentElement.classList.add('js')</script>
    <script src="{{ asset('js/ayzora.js') }}" defer></script>
    <title>Register | AYZORA</title>
</head>
<body>
    <div class="auth-shell">

        <aside class="auth-brand">
            <a href="{{ url('/') }}" class="auth-logo">AY<span>ZORA</span></a>

            <div class="auth-pitch">
                <h2>Everything you need, <em>all in one place.</em></h2>
                <p>Discover quality products at amazing prices. Browse our collection and find something you'll love.</p>
            </div>

            <small>&copy; 2026 AYZORA. All rights reserved.</small>
        </aside>

        <main class="auth-panel">

            @if(session('success'))
                <div class="success-message">
                    {{ session('success') }}
                </div>
            @endif

            @if(session('Error') || session('error') || $errors->any())
                <div class="error-message">
                    @if(session('Error') || session('error'))
                        <div>{{ session('Error') ?? session('error') }}</div>
                    @endif
                    @foreach($errors->all() as $message)
                        <div>{{ $message }}</div>
                    @endforeach
                </div>
            @endif

            <div class="auth-card">
                <h1>Create your account</h1>
                <p class="auth-sub">Start your journey with us.</p>

                <form action="{{ route('register.user') }}" method="POST">
                    @csrf
                    <div class="auth-field">
                        <label for="name">Name</label>
                        <input type="text" id="name" name="name" value="{{ old('name') }}" autocomplete="name" required />
                    </div>
                    <div class="auth-field">
                        <label for="email">Email</label>
                        <input type="email" id="email" name="email" value="{{ old('email') }}" autocomplete="email" required />
                    </div>
                    <div class="auth-field">
                        <label for="password">Password</label>
                        <input type="password" id="password" name="password" autocomplete="new-password" required />
                    </div>

                    <button type="submit" class="auth-submit">Create account</button>
                </form>

                <p class="auth-switch">Already have an account? <a href="{{ route('login.form') }}">Log in</a></p>
            </div>

        </main>

    </div>
</body>
</html>