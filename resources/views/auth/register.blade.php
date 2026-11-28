<x-layouts.store :title="__('Create an account')">
    <section class="container auth-page">
        <h1>{{ __('Create your Yinjiang account') }}</h1>
        <p>{{ __('Register as a retail customer or wholesale buyer.') }}</p>

        @if ($errors->any())
            <div role="alert">
                @foreach ($errors->all() as $error)
                    <p>{{ $error }}</p>
                @endforeach
            </div>
        @endif

        <form method="POST" action="{{ route('register') }}">
            @csrf

            <div style="margin-bottom: 16px;">
                <label for="name">{{ __('Full name') }}</label>
                <input id="name" type="text" name="name"
                    value="{{ old('name') }}" required autocomplete="name"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="email">{{ __('Email address') }}</label>
                <input id="email" type="email" name="email"
                    value="{{ old('email') }}" required autocomplete="email"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="phone">{{ __('Phone number') }}</label>
                <input id="phone" type="tel" name="phone"
                    value="{{ old('phone') }}" autocomplete="tel"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="account_type">{{ __('Account type') }}</label>
                <select id="account_type" name="account_type" required
                    style="display:block; width:100%;">
                    <option value="retail" @selected(old('account_type', 'retail') === 'retail')>
                        {{ __('Retail customer') }}
                    </option>
                    <option value="wholesale" @selected(old('account_type') === 'wholesale')>
                        {{ __('Wholesale buyer') }}
                    </option>
                </select>
            </div>

            <div style="margin-bottom: 16px;">
                <label for="company_name">
                    {{ __('Company name') }} ({{ __('required for wholesale') }})
                </label>
                <input id="company_name" type="text" name="company_name"
                    value="{{ old('company_name') }}"
                    autocomplete="organization"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 16px;">
                <label for="password">{{ __('Password') }}</label>
                <input id="password" type="password" name="password"
                    required autocomplete="new-password"
                    style="display:block; width:100%;">
            </div>

            <div style="margin-bottom: 20px;">
                <label for="password_confirmation">
                    {{ __('Confirm password') }}
                </label>
                <input id="password_confirmation" type="password"
                    name="password_confirmation" required
                    autocomplete="new-password"
                    style="display:block; width:100%;">
            </div>

            <button type="submit">{{ __('Create account') }}</button>
        </form>

        <p style="margin-top: 20px;">
            {{ __('Already registered?') }}
            <a href="{{ route('login') }}">{{ __('Log in') }}</a>
        </p>
    </section>
</x-layouts.store>
