<?php

namespace App\Livewire\Admin\Inventory;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Inventory\Actions\AdjustInventory;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Inventory\Models\Warehouse;
use App\Domain\Shipping\Exceptions\FulfilmentException;
use App\Models\User;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('components.layouts.admin')]
class InventoryIndex extends Component
{
    use WithPagination;

    public string $search = '';

    #[Url(as: 'low')]
    public bool $lowOnly = false;

    public ?int $selectedId = null;
    public string $mode = 'receipt'; // receipt | adjustment
    public string $quantity = '';
    public string $reason = '';
    public string $threshold = '';
    public string $warehouseId = '';
    public string $error = '';

    public function mount(): void
    {
        Gate::authorize('inventory.manage');

        $this->warehouseId = (string) (Warehouse::where('is_default', true)->value('id') ?? Warehouse::value('id'));
    }

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingLowOnly(): void
    {
        $this->resetPage();
    }

    public function select(int $variantId): void
    {
        Gate::authorize('inventory.manage');

        $this->selectedId = $variantId;
        $this->reset(['quantity', 'reason', 'error']);
        $this->threshold = (string) Inventory::where('variant_id', $variantId)->where('warehouse_id', (int) $this->warehouseId)->value('low_stock_threshold');
    }

    public function save(AdjustInventory $action): void
    {
        Gate::authorize('inventory.manage');
        $this->error = '';

        $this->validate([
            'quantity' => ['required', 'regex:/^-?\d+$/'],
            'reason' => ['nullable', 'string', 'max:500'],
            'warehouseId' => ['required', 'integer', 'exists:warehouses,id'],
        ], ['quantity.regex' => 'Enter a whole number.']);

        try {
            $action->handle(
                ProductVariant::findOrFail($this->selectedId),
                (int) $this->warehouseId,
                (int) $this->quantity,
                $this->mode === 'receipt',
                $this->reason,
                auth()->user(),
            );

            $this->reset(['quantity', 'reason']);
            session()->flash('status', 'Stock updated.');
        } catch (FulfilmentException $e) {
            $this->error = $e->getMessage();
        }
    }

    public function saveThreshold(): void
    {
        Gate::authorize('inventory.manage');

        $this->validate(['threshold' => ['required', 'integer', 'min:0', 'max:1000000']]);

        $row = Inventory::firstOrCreate(
            ['variant_id' => $this->selectedId, 'warehouse_id' => (int) $this->warehouseId],
            ['quantity_on_hand' => 0, 'quantity_reserved' => 0, 'low_stock_threshold' => 0],
        );

        $row->update(['low_stock_threshold' => (int) $this->threshold]);
        session()->flash('status', 'Low-stock threshold saved.');
    }

    public function render()
    {
        $term = trim($this->search);

        $variants = ProductVariant::query()
            ->with(['product.translations', 'inventory'])
            ->whereHas('product')
            ->when($term !== '', function ($q) use ($term) {
                $like = '%' . addcslashes($term, '%_\\') . '%';
                $q->where(fn ($w) => $w->where('sku', 'like', $like)
                    ->orWhereHas('product.translations', fn ($t) => $t->where('name', 'like', $like)));
            })
            ->when($this->lowOnly, fn ($q) => $q->whereHas('inventory', fn ($i) => $i->whereRaw('quantity_on_hand - quantity_reserved <= low_stock_threshold')))
            ->orderBy('sku')
            ->paginate(20);

        $movements = $this->selectedId
            ? InventoryMovement::where('variant_id', $this->selectedId)->latest('id')->limit(15)->get()
            : collect();

        return view('livewire.admin.inventory.inventory-index', [
            'variants' => $variants,
            'movements' => $movements,
            'users' => User::whereIn('id', $movements->pluck('created_by')->filter())->pluck('name', 'id'),
            'warehouses' => Warehouse::orderBy('id')->get(),
            'selected' => $this->selectedId ? ProductVariant::with('product.translations')->find($this->selectedId) : null,
        ]);
    }
}
