<?php

namespace App\Livewire\Admin\Products;

use App\Domain\Catalog\Models\Product;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class ProductIndex extends Component
{
    use WithPagination;

    public string $search = '';
    public string $status = '';

    public function mount(): void
    {
        Gate::authorize('products.manage');
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingStatus(): void
    {
        $this->resetPage();
    }

    public function delete(int $id): void
    {
        Gate::authorize('products.manage');

        Product::findOrFail($id)->delete(); // soft delete
        session()->flash('status', 'Product deleted.');
    }

    public function render()
    {
        $term = trim($this->search);

        $products = Product::query()
            ->with(['translations', 'images', 'category.translations'])
            ->withCount('variants')
            ->when($this->status !== '', fn ($q) => $q->where('status', $this->status))
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w
                    ->where('sku', 'like', $like)
                    ->orWhereHas('translations', fn ($t) => $t->where('name', 'like', $like)));
            })
            ->latest('id')
            ->paginate(15);

        return view('livewire.admin.products.product-index', compact('products'));
    }
}
