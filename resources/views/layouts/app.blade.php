<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $title ?? 'Ship CMMS' }} · Training Vessel Seri Ilmu</title>
    <link rel="stylesheet" href="{{ asset('css/cmms.css') }}">
</head>
<body>
    <a class="skip-link" href="#main">Skip to main content</a>

    <header class="topbar">
        <div class="topbar-inner">
            <a class="brand" href="{{ route('dashboard') }}">
                <span class="brand-mark" aria-hidden="true">SI</span>
                <span>
                    <strong>Seri Ilmu CMMS</strong>
                    <small>Ship maintenance control · synthetic data</small>
                </span>
            </a>

            @auth
                <nav class="primary-nav" aria-label="Main navigation">
                    <a href="{{ route('dashboard') }}" @class(['active' => request()->routeIs('dashboard')])>Dashboard</a>
                    <a href="{{ route('assets.index') }}" @class(['active' => request()->routeIs('assets.*')])>Assets</a>
                    <a href="{{ route('plans.index') }}" @class(['active' => request()->routeIs('plans.*')])>Plans</a>
                    <a href="{{ route('work-orders.index') }}" @class(['active' => request()->routeIs('work-orders.*')])>Work orders</a>
                    <a href="{{ route('spares.index') }}" @class(['active' => request()->routeIs('spares.*')])>Spares</a>
                    <a href="{{ route('reports.index') }}" @class(['active' => request()->routeIs('reports.*')])>Reports</a>
                    <a href="{{ route('help') }}" @class(['active' => request()->routeIs('help')])>Help</a>
                    @if (auth()->user()->isChiefEngineer())
                        <a href="{{ route('audit.index') }}" @class(['active' => request()->routeIs('audit.*')])>Audit</a>
                    @endif
                </nav>

                <div class="user-menu">
                    <div class="user-copy">
                        <span>{{ auth()->user()->name }}</span>
                        <span class="{{ auth()->user()->role->badgeClass() }}">{{ auth()->user()->role->label() }}</span>
                    </div>
                    <form method="POST" action="{{ route('logout') }}">
                        @csrf
                        <button class="btn btn-ghost btn-small" type="submit">Sign out</button>
                    </form>
                </div>
            @endauth
        </div>
    </header>

    <main id="main" class="page">
        <div class="page-heading">
            <div>
                @hasSection('eyebrow')
                    <p class="eyebrow">@yield('eyebrow')</p>
                @endif
                <h1>@yield('title', 'Ship maintenance')</h1>
                @hasSection('subtitle')
                    <p class="subtitle">@yield('subtitle')</p>
                @endif
            </div>
            @hasSection('actions')
                <div class="page-actions">@yield('actions')</div>
            @endif
        </div>

        @if (session('status'))
            <div class="alert alert-success" role="status">{{ session('status') }}</div>
        @endif

        @if ($errors->any())
            <div class="alert alert-error" role="alert">
                <strong>Please correct {{ $errors->count() }} field{{ $errors->count() === 1 ? '' : 's' }}.</strong>
                <ul>
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')
    </main>

    <footer class="footer">
        <div class="footer-inner">
            <span>MNA4003 prototype · Training Vessel Seri Ilmu · timezone {{ config('app.timezone') }}</span>
            <span>All vessel, maintenance and stock records are synthetic teaching data.</span>
        </div>
    </footer>

    @stack('scripts')
</body>
</html>
