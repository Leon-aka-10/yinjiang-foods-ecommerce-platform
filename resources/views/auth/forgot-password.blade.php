<x-layouts.store :title="__('Forgot password')">
    <section class="container auth-page">
        <h1>{{ __('Reset your password') }}</h1>
        <p>{{ __('Enter your email address and we will send you a password reset link.') }}</p>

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

        <form method="POST" action="{{ route('password.email') }}">
            @csrf
            <label for="email">{{ __('Email address') }}</label>
            <input id="email" type="email" name="email"
                value="{{ old('email') }}" required autofocus
                autocomplete="email" style="display:block; width:100%;">

            <button type="submit" style="margin-top: 16px;">
                {{ __('Send password reset link') }}
            </button>
        </form>
    </section>
</x-layouts.store>
