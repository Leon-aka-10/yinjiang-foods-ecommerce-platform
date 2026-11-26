@props(['product'])
@php
    $pd = app(\App\Domain\Pricing\Services\PriceDisplay::class);
    $variants = $product->variants->where('is_active', true)->sortBy('id');
    $variant = $variants->first();
    $price = ($variant && $product->purchase_mode->allowsRetail()) ? $pd->retail($variant) : null;
    $image = $product->images->first()?->url ?? asset('images/placeholder.svg');
@endphp
<a href="{{ route('products.show', $product->trans('slug')) }}" class="card product-card">
    <img src="{{ $image }}" alt="{{ $product->trans('name') }}" loading="lazy">
    <div class="card-body">
        @if ($product->brand)<span class="badge">{{ $product->brand }}</span>@endif
        <h3>{{ $product->trans('name') }}</h3>
        <p class="muted small">{{ $variants->count() }} {{ __('packaging options') }}</p>
        @if ($price && $price['money'])
            <p class="price">
                {{ $variant->packaging_size }} {{ $variant->unit }} &middot; {{ $price['money']->format() }}
                @if ($price['fallback'])<span class="small muted">({{ $price['money']->currency }})</span>@endif
            </p>
        @endif
    </div>
</a>
