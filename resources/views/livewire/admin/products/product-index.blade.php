<div>
    <div class="page-title">
        <h1>Products</h1>
        <a class="btn btn-primary" href="{{ route('admin.products.create') }}">New product</a>
    </div>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search SKU or name">
        <select class="input" wire:model.live="status">
            <option value="">All statuses</option>
            @foreach (\App\Domain\Catalog\Enums\ProductStatus::cases() as $s)
                <option value="{{ $s->value }}">{{ ucfirst($s->value) }}</option>
            @endforeach
        </select>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead>
                <tr><th></th><th>SKU</th><th>Name (EN)</th><th>Category</th><th>Mode</th><th>Variants</th><th>Status</th><th></th></tr>
            </thead>
            <tbody>
                @forelse ($products as $product)
                    <tr wire:key="p-{{ $product->id }}">
                        <td style="width:56px">
                            <img src="{{ $product->images->first()?->url ?? asset('images/placeholder.svg') }}" alt="" width="48" height="48" style="object-fit:contain">
                        </td>
                        <td>{{ $product->sku }}</td>
                        <td>{{ $product->translations->firstWhere('locale', 'en')?->name }}</td>
                        <td>{{ $product->category?->trans('name') }}</td>
                        <td>{{ str_replace('_', ' ', $product->purchase_mode->value) }}</td>
                        <td>{{ $product->variants_count }}</td>
                        <td><span @class(['badge', 'badge-ok' => $product->status->value === 'active', 'badge-warn' => $product->status->value === 'draft'])>{{ $product->status->value }}</span></td>
                        <td style="white-space:nowrap">
                            <a class="btn btn-outline btn-sm" href="{{ route('admin.products.edit', $product) }}">Edit</a>
                            <button class="btn btn-danger btn-sm" wire:click="delete({{ $product->id }})" wire:confirm="Delete this product?">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">No products yet.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem">{{ $products->links() }}</div>
</div>
