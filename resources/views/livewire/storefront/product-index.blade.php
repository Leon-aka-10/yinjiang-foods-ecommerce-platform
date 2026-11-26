<div class="container">
    <div class="page-title"><h1>{{ __('Products') }}</h1></div>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="{{ __('Search products') }}">
        <select class="input" wire:model.live="categorySlug">
            <option value="">{{ __('All categories') }}</option>
            @foreach ($categories as $category)
                <option value="{{ $category->slug }}">{{ $category->trans('name') }}</option>
            @endforeach
        </select>
    </div>

    @if ($products->isEmpty())
        <p class="muted">{{ __('No products found.') }}</p>
    @else
        <div class="grid-cards">
            @foreach ($products as $product)
                <x-product-card :product="$product" wire:key="product-{{ $product->id }}" />
            @endforeach
        </div>
        <div style="margin-top:1.4rem">{{ $products->links() }}</div>
    @endif
</div>
