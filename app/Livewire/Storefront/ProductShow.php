<?php

namespace App\Livewire\Storefront;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductTranslation;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class ProductShow extends Component
{
    public Product $product;

    public function mount(string $slug): void
    {
        // A slug from any locale resolves to the product; it is displayed in the visitor's locale.
        $translation = ProductTranslation::where('slug', $slug)->firstOrFail();

        $this->product = Product::active()->findOrFail($translation->product_id);
    }

    public function render()
    {
        $this->product->load([
            'translations', 'images', 'category.translations',
            'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id'),
            'variants.prices',
        ]);

        return view('livewire.storefront.product-show')
            ->title($this->product->trans('name'));
    }
}
