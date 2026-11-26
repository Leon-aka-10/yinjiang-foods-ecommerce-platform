<x-layouts.store :title="__('Wholesale enquiries')">
    <div class="container">
        <div class="page-title"><h1>{{ __('Wholesale enquiries') }}</h1></div>
        <div class="panel">
            <p>{{ __('Our wholesale and OEM/ODM enquiry form is coming soon. Please contact our sales team in the meantime.') }}</p>
            <a class="btn btn-outline" href="{{ route('products.index') }}">{{ __('Back to products') }}</a>
        </div>
    </div>
</x-layouts.store>
