<x-layouts.store :title="__('Home')">
    <section class="hero">
        <div class="container">
            <div class="eyebrow">{{ __('Authentic Chinese seasonings') }}</div>
            <h1>{{ __('Bring authentic Chinese flavours to every table.') }}</h1>
            <p>{{ __('Soy sauces, oyster sauces, chili sauces and custom seasoning solutions.') }}</p>
            <div class="hero-actions">
                <a class="btn btn-gold" href="{{ route('products.index') }}">{{ __('Shop Products') }}</a>
                <a class="btn btn-outline" style="color:#fff;border-color:#fff" href="{{ route('wholesale') }}">{{ __('Wholesale Enquiry') }}</a>
            </div>
        </div>
    </section>

    <section class="section">
        <div class="container">
            <h2>{{ __('Shop by category') }}</h2>
            <div class="grid-cards">
                @foreach ($categories as $category)
                    <a class="card category-tile" href="{{ route('products.index', ['category' => $category->slug]) }}">
                        {{ $category->trans('name') }}
                    </a>
                @endforeach
            </div>
        </div>
    </section>

    @if ($featured->isNotEmpty())
        <section class="section">
            <div class="container">
                <h2>{{ __('Featured products') }}</h2>
                <div class="grid-cards">
                    @foreach ($featured as $product)
                        <x-product-card :product="$product" />
                    @endforeach
                </div>
            </div>
        </section>
    @endif

    <section class="section">
        <div class="container">
            <div class="cta-band">
                <div>
                    <h2 style="margin:0 0 .3rem">{{ __('Looking for a private-label manufacturer?') }}</h2>
                    <p class="muted" style="margin:0">{{ __('Custom recipes, packaging, specifications and OEM/ODM manufacturing.') }}</p>
                </div>
                <a class="btn btn-primary" href="{{ route('wholesale') }}">{{ __('Request a custom quote') }}</a>
            </div>
        </div>
    </section>
</x-layouts.store>
