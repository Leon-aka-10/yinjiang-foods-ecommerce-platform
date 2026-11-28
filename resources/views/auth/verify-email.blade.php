<x-layouts.store :title="__('Verify your email')">
    <section class="container auth-page">
        <h1>{{ __('Verify your email address') }}</h1>

        <p>
            {{ __('Before continuing, please verify your email address using the link we sent to your inbox.') }}
        </p>

        @if (session('status') === 'verification-link-sent')
            <p role="status">
                {{ __('A new verification link has been sent to your email address.') }}
            </p>
        @endif

        <form method="POST" action="{{ route('verification.send') }}">
            @csrf
            <button type="submit">
                {{ __('Resend verification email') }}
            </button>
        </form>

        <form method="POST" action="{{ route('store.logout') }}" style="margin-top: 16px;">
            @csrf
            <button type="submit">{{ __('Log out') }}</button>
        </form>
    </section>
</x-layouts.store>
