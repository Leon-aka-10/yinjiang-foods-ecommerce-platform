<?php

namespace App\Livewire\Admin\Categories;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Models\Category;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.admin')]
class CategoryIndex extends Component
{
    public ?int $editingId = null;
    public string $slug = '';
    public string $parent_id = '';
    public string $status = 'active';
    public string $sort_order = '0';
    public array $names = ['en' => '', 'zh_CN' => ''];

    public function mount(): void
    {
        Gate::authorize('categories.manage');
    }

    public function edit(int $id): void
    {
        Gate::authorize('categories.manage');

        $category = Category::with('translations')->findOrFail($id);

        $this->editingId = $category->id;
        $this->slug = $category->slug;
        $this->parent_id = (string) $category->parent_id;
        $this->status = $category->status->value;
        $this->sort_order = (string) $category->sort_order;
        $this->names = [
            'en' => (string) $category->translations->firstWhere('locale', 'en')?->name,
            'zh_CN' => (string) $category->translations->firstWhere('locale', 'zh_CN')?->name,
        ];
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'slug', 'parent_id', 'status', 'sort_order', 'names']);
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('categories.manage');

        $this->validate([
            'slug' => ['required', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/', 'max:255', Rule::unique('categories', 'slug')->ignore($this->editingId)],
            'parent_id' => ['nullable', 'exists:categories,id', Rule::notIn([(string) $this->editingId])],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'sort_order' => ['required', 'integer', 'min:0'],
            'names.en' => ['required', 'string', 'max:255'],
            'names.zh_CN' => ['nullable', 'string', 'max:255'],
        ]);

        DB::transaction(function () {
            $attributes = [
                'slug' => $this->slug,
                'parent_id' => $this->parent_id !== '' ? (int) $this->parent_id : null,
                'status' => $this->status,
                'sort_order' => (int) $this->sort_order,
            ];

            $category = $this->editingId
                ? tap(Category::findOrFail($this->editingId))->update($attributes)
                : Category::create($attributes);

            foreach ($this->names as $locale => $name) {
                if (trim($name) === '') {
                    $category->translations()->where('locale', $locale)->delete();
                } else {
                    $category->translations()->updateOrCreate(['locale' => $locale], ['name' => trim($name)]);
                }
            }
        });

        session()->flash('status', 'Category saved.');
        $this->cancel();
    }

    public function delete(int $id): void
    {
        Gate::authorize('categories.manage');

        $category = Category::findOrFail($id);

        if ($category->products()->exists() || $category->children()->exists()) {
            session()->flash('status', 'Cannot delete a category that still has products or sub-categories.');

            return;
        }

        $category->delete();
        session()->flash('status', 'Category deleted.');
    }

    public function render()
    {
        return view('livewire.admin.categories.category-index', [
            'categories' => Category::with('translations')->withCount('products')->orderBy('sort_order')->get(),
        ]);
    }
}
