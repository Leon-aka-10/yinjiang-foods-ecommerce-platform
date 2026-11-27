<a href="{{ route('cart') }}">
    {{ __('Cart') }}@if ($count > 0)<span class="cart-badge">{{ $count }}</span>@endif
</a>
