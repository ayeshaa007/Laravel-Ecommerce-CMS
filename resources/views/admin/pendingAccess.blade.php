<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Access Pending | AYZORA Admin</title>

    <link rel="stylesheet" href="{{ asset('css/tokens.css') }}">
    <link rel="stylesheet" href="{{ asset('css/theme.css') }}">
    <link rel="stylesheet" href="{{ asset('css/components.css') }}">

    <style>
        body {
            min-height: 100vh;
            display: grid;
            place-items: center;
            margin: 0;
            background: var(--color-bg, #f6f7fb);
            font-family: system-ui, -apple-system, "Segoe UI", sans-serif;
            color: var(--color-text, #1f2430);
        }

        .pending-card {
            width: min(92vw, 520px);
            padding: 2.5rem;
            border-radius: 16px;
            background: #fff;
            box-shadow: 0 20px 50px rgba(15, 23, 42, .12);
            text-align: center;
        }

        .pending-card h1 {
            margin: 0 0 .75rem;
            font-size: 1.5rem;
        }

        .pending-card p {
            margin: 0 0 1rem;
            line-height: 1.6;
            color: #5b6475;
        }

        .pending-card a {
            color: #3454d1;
        }

        .pending-card button {
            margin-top: 1rem;
            padding: .7rem 1.4rem;
            border: 0;
            border-radius: 10px;
            background: #1f2430;
            color: #fff;
            font: inherit;
            cursor: pointer;
        }
    </style>
</head>
<body>
    <main class="pending-card">
        <h1>Access pending approval</h1>

        <p>
            Your admin account is active, but it has not been assigned a staff
            role yet. No store data is available until a Super Admin approves
            your access.
        </p>

        <p>
            Contact
            <a href="mailto:{{ config('rbac.staff_pending_contact') }}">
                {{ config('rbac.staff_pending_contact') }}
            </a>
            if you believe this is a mistake.
        </p>

        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit">Sign out</button>
        </form>
    </main>
</body>
</html>
