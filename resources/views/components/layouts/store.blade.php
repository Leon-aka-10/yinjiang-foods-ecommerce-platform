@props(['title' => null])
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ? $title . ' | ' : '' }}{{ config('app.name') }}</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="store">
    <header class="site-header">
        <div class="container header-row">
            <a href="{{ route('home') }}" class="logo">YINJIANG <span>银江</span></a>
            <nav class="nav">
                <a href="{{ route('home') }}">{{ __('Home') }}</a>
                <a href="{{ route('products.index') }}">{{ __('Products') }}</a>
                <a href="{{ route('wholesale') }}">{{ __('Wholesale') }}</a>
                <livewire:storefront.cart-badge />
            </nav>
            <div class="header-tools">
                <x-switchers />
                @auth
                    <a href="{{ route('account.orders') }}">{{ __('My orders') }}</a>
                    <a href="{{ route('account.rfqs') }}">{{ __('My quotes') }}</a>
                    <a href="{{ route('account.addresses') }}">{{ __('Addresses') }}</a>
                    <form method="POST" action="{{ route('store.logout') }}" style="display:inline">
                        @csrf
                        <button type="submit" class="linklike">{{ __('Log out') }}</button>
                    </form>
                @else
                    <a href="{{ route('login') }}">{{ __('Log in') }}</a>
                    <a href="{{ route('register') }}">{{ __('Register') }}</a>
                @endauth
            </div>
        </div>
    </header>

    <main>{{ $slot }}</main>

    <footer class="site-footer">
        <div class="container">{{ __('© :year Yinjiang Foods', ['year' => date('Y')]) }}</div>
    </footer>
</body>
</html>
