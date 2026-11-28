<x-layouts.store :title="__('Log in')">
    <section class="container auth-page">
        <h1>{{ __('Log in to your account') }}</h1>
        <p>{{ __('Access your orders, quotations and account details.') }}</p>

        @if (session('status'))
            <p role="status">{{ session('status') }}</p>
        @endif

        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('login') }}">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="email">{{ __('Email address') }}</label>
                <input id="email" type="email" name="email"
                    value="{{ old('email') }}" required autofocus
                    autocomplete="username" style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="password">{{ __('Password') }}</label>
                <input id="password" type="password" name="password"
                    required autocomplete="current-password"
                    style="display:block; width:100%;">
            </div>

            <label style="display:block; margin-bottom: 16px;">
                <input type="checkbox" name="remember" value="1">
                {{ __('Remember me') }}
            </label>

            <button type="submit">{{ __('Log in') }}</button>
        </form>

        <p style="margin-top: 20px;">
            <a href="{{ route('password.request') }}">
                {{ __('Forgot your password?') }}
            </a>
        </p>

        <p>
            {{ __("Don't have an account?") }}
            <a href="{{ route('register') }}">{{ __('Create an account') }}</a>
        </p>
    </section>
</x-layouts.store>
