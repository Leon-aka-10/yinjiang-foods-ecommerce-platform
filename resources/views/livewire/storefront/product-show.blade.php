@php
    $pd = app(\App\Domain\Pricing\Services\PriceDisplay::class);
    $user = auth()->user();
    $showRetail = $product->purchase_mode->allowsRetail();
    $showWholesale = $product->purchase_mode->allowsWholesale();
    $canSeeWholesale = (bool) $user?->canSeeWholesalePrices();
@endphp
<div class="container">
    <p class="small" style="margin-top:1.2rem"><a href="{{ route('products.index') }}">&larr; {{ __('Back to products') }}</a></p>

    <div class="product-detail">
        <div class="gallery">
            @forelse ($product->images as $image)
                <img src="{{ $image->url }}" alt="{{ $image->alt_text ?? $product->trans('name') }}">
            @empty
                <img src="{{ asset('images/placeholder.svg') }}" alt="{{ $product->trans('name') }}">
            @endforelse
        </div>

        <div>
            @if ($product->brand)<span class="badge">{{ $product->brand }}</span>@endif
            <h1 style="margin:.4rem 0 .6rem;color:var(--brand)">{{ $product->trans('name') }}</h1>
            <p class="muted small">
                {{ __('Category') }}: {{ $product->category?->trans('name') }} &middot; {{ __('SKU') }}: {{ $product->sku }}
            </p>

            @if ($product->trans('description'))
                <p>{{ $product->trans('description') }}</p>
            @endif

            <div class="panel">
                <div class="table-wrap">
                    <table class="table">
                        <thead>
                            <tr>
                                <th>{{ __('Packaging') }}</th>
                                <th>{{ __('MOQ') }}</th>
                                @if ($showRetail)<th>{{ __('Retail price') }}</th><th></th>@endif
                                @if ($showWholesale && $canSeeWholesale)<th>{{ __('Wholesale price') }}</th>@endif
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($product->variants as $variant)
                                <tr wire:key="variant-{{ $variant->id }}">
                                    <td>{{ $variant->packaging_size }} {{ $variant->unit }}</td>
                                    <td>{{ $variant->moq }}</td>
                                    @if ($showRetail)
                                        @php($retail = $pd->retail($variant))
                                        <td>
                                            @if ($retail['money'])
                                                {{ $retail['money']->format() }}
                                                @if ($retail['fallback'])<span class="small muted">({{ $retail['money']->currency }})</span>@endif
                                            @else
                                                <span class="muted">{{ __('Price on request') }}</span>
                                            @endif
                                        </td>
                                        <td>
                                            @if ($retail['money'])
                                                <livewire:storefront.add-to-cart :variant-id="$variant->id" :key="'atc-' . $variant->id" />
                                            @endif
                                        </td>
                                    @endif
                                    @if ($showWholesale && $canSeeWholesale)
                                        @php($wholesale = $pd->wholesale($variant, $user))
                                        <td>
                                            @if ($wholesale['money'])
                                                {{ $wholesale['money']->format() }}
                                                @if ($wholesale['fallback'])<span class="small muted">({{ $wholesale['money']->currency }})</span>@endif
                                            @else
                                                <span class="muted">{{ __('Price on request') }}</span>
                                            @endif
                                        </td>
                                    @endif
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>

                @if ($showWholesale && ! $canSeeWholesale)
                    <p class="small muted" style="margin-bottom:0">{{ __('Log in with an approved wholesale account to see wholesale prices.') }}</p>
                @endif
            </div>

            @if ($showWholesale || $product->purchase_mode === \App\Domain\Catalog\Enums\PurchaseMode::EnquiryOnly)
                <a class="btn btn-primary" href="{{ route('rfq.create') }}">{{ __('Request a quote') }}</a>
            @endif

            <dl style="margin-top:1.4rem">
                @if ($product->trans('ingredients'))
                    <dt class="label">{{ __('Ingredients') }}</dt><dd style="margin:0 0 .8rem">{{ $product->trans('ingredients') }}</dd>
                @endif
                @if ($product->trans('storage_conditions'))
                    <dt class="label">{{ __('Storage conditions') }}</dt><dd style="margin:0 0 .8rem">{{ $product->trans('storage_conditions') }}</dd>
                @endif
                @if ($product->shelf_life_days)
                    <dt class="label">{{ __('Shelf life') }}</dt><dd style="margin:0 0 .8rem">{{ $product->shelf_life_days }} {{ __('days') }}</dd>
                @endif
                @if ($product->country_of_origin)
                    <dt class="label">{{ __('Country of origin') }}</dt><dd style="margin:0">{{ $product->country_of_origin }}</dd>
                @endif
            </dl>
        </div>
    </div>
</div>
