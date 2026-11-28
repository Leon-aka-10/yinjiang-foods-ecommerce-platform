<x-layouts.store :title="__('Reset password')">
    <section class="container auth-page">
        <h1>{{ __('Choose a new password') }}</h1>

        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('password.update') }}">
            @csrf

            <input type="hidden" name="token" value="{{ $request->route('token') }}">

            <div style="margin-bottom: 16px;">
                <label for="email">{{ __('Email address') }}</label>
                <input id="email" type="email" name="email"
                    value="{{ old('email', $request->email) }}" required
                    autocomplete="email" style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="password">{{ __('New password') }}</label>
                <input id="password" type="password" name="password"
                    required autocomplete="new-password"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="password_confirmation">{{ __('Confirm new password') }}</label>
                <input id="password_confirmation" type="password"
                    name="password_confirmation" required
                    autocomplete="new-password"
                    style="display:block; width:100%;">
            </div>

            <button type="submit">{{ __('Reset password') }}</button>
        </form>
    </section>
</x-layouts.store>
