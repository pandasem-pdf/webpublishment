@extends('layouts.app')

@section('title', 'Sign in')
@section('subtitle', 'Use an authorised demonstration account to continue.')

@section('content')
    <div class="login-layout">
        <section class="card login-card">
            <div class="card-body">
                <p class="eyebrow">Training Vessel Seri Ilmu</p>
                <h2>Maintenance control sign in</h2>
                <p class="muted">Server-side role controls apply to every action. Viewer accounts cannot change records.</p>

                <form method="POST" action="{{ route('login') }}" class="form-stack">
                    @csrf
                    <label class="field">
                        <span>Email address</span>
                        <input type="email" name="email" value="{{ old('email') }}" required autofocus autocomplete="username">
                        <x-field-error name="email" />
                    </label>

                    <label class="field">
                        <span>Password</span>
                        <input type="password" name="password" required autocomplete="current-password">
                        <x-field-error name="password" />
                    </label>

                    <label class="check-row">
                        <input type="checkbox" name="remember" value="1" @checked(old('remember'))>
                        <span>Remember this device</span>
                    </label>

                    <button class="btn btn-primary btn-wide" type="submit">Sign in</button>
                </form>

                <p class="hint">Demonstration credentials are provided through the approved local setup or submission channel. Do not enter real vessel or crew information.</p>
            </div>
        </section>

        <aside class="login-aside">
            <h2>Assessed workflow</h2>
            <ol class="plain-list">
                <li>Open, start and submit a maintenance work order.</li>
                <li>Chief Engineer reviews, returns with a reason, or closes.</li>
                <li>Closure advances the correct calendar and hours baselines in one transaction.</li>
                <li>Stock issues are traceable and cannot create a negative balance.</li>
            </ol>
            <div class="notice">
                <strong>Synthetic teaching scenario</strong>
                <p>Intervals and equipment records are invented for MNA4003. They are not manufacturer instructions or approved shipboard procedures.</p>
            </div>
        </aside>
    </div>
@endsection
