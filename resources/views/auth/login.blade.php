@extends('layouts.auth')

@section('title', 'Sign in')

@section('auth-content')
    <h2>Sign in to your workspace</h2>
    <p class="auth-intro">Use your staff account to continue to the legislative portal.</p>

    @if (session('success'))
        <div class="auth-alert auth-alert-success" role="status">{{ session('success') }}</div>
    @endif
    @if (session('error'))
        <div class="auth-alert auth-alert-error" role="alert">{{ session('error') }}</div>
    @endif
    @if ($errors->has('email'))
        <div class="auth-alert auth-alert-error" role="alert">{{ $errors->first('email') }}</div>
    @endif

    <form method="POST" action="{{ route('login') }}">
        @csrf

        <div class="auth-field">
            <label for="email">Email address</label>
            <input
                id="email"
                type="email"
                name="email"
                class="auth-control"
                value="{{ old('email') }}"
                autocomplete="username"
                inputmode="email"
                required
                autofocus
                @if ($errors->has('email')) aria-invalid="true" @endif
            >
            @error('email')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="auth-field">
            <label for="password">Password</label>
            <div class="auth-password-wrap">
                <input
                    id="password"
                    type="password"
                    name="password"
                    class="auth-control"
                    autocomplete="current-password"
                    required
                    @if ($errors->has('password')) aria-invalid="true" @endif
                >
                <button
                    class="auth-password-toggle"
                    type="button"
                    aria-label="Show password"
                    aria-pressed="false"
                    data-password-toggle
                >Show</button>
            </div>
            @error('password')
                <span class="auth-field-error">{{ $message }}</span>
            @enderror
        </div>

        <div class="auth-form-options">
            <a class="auth-link" href="{{ route('password.request') }}">Forgot password?</a>
        </div>

        <button class="auth-submit" type="submit">
            <span>Continue securely</span>
            <span class="auth-arrow" aria-hidden="true">›</span>
        </button>
    </form>

    <div class="auth-form-rule"><span>ACCOUNT SECURITY</span></div>
    <div class="auth-assurance">
        <span class="auth-assurance-mark" aria-hidden="true">✓</span>
        <span>After your password, we’ll send a one-time code to your registered email.</span>
    </div>

    <script>
        document.querySelectorAll('[data-password-toggle]').forEach((button) => {
            button.addEventListener('click', () => {
                const input = document.getElementById('password');
                const showPassword = input.type === 'password';
                input.type = showPassword ? 'text' : 'password';
                button.textContent = showPassword ? 'Hide' : 'Show';
                button.setAttribute('aria-label', showPassword ? 'Hide password' : 'Show password');
                button.setAttribute('aria-pressed', String(showPassword));
            });
        });
    </script>
@endsection
