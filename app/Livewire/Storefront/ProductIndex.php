<?php

namespace App\Livewire\Storefront;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use App\Domain\Catalog\Models\Product;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.store')]
class ProductIndex extends Component
{
    use WithPagination;

    #[Url(as: 'q')]
    public string $search = '';

    #[Url(as: 'category')]
    public string $categorySlug = '';

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingCategorySlug(): void
    {
        $this->resetPage();
    }

    public function render()
    {
        $term = trim($this->search);

        $products = Product::query()
            ->active()
            ->with(['translations', 'images', 'variants.prices', 'category.translations'])
            ->when($this->categorySlug !== '', fn ($q) => $q->whereHas(
                'category', fn ($c) => $c->where('slug', $this->categorySlug)
            ))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w
                    ->where('sku', 'like', $like)
                    ->orWhereHas('translations', fn ($t) => $t->where('name', 'like', $like)));
            })
            ->orderBy('id')
            ->paginate(12);

        $categories = Category::where('status', ProductStatus::Active)
            ->with('translations')
            ->orderBy('sort_order')
            ->get();

        return view('livewire.storefront.product-index', compact('products', 'categories'))
            ->title(__('Products'));
    }
}
