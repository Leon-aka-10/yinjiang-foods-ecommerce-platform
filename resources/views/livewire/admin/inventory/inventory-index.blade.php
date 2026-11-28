<div>
    <div class="page-title"><h1>Inventory</h1></div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search SKU or name">
        <label style="display:flex;align-items:center;gap:.4rem"><input type="checkbox" wire:model.live="lowOnly"> Low stock only</label>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>SKU</th><th>Product</th><th>Packaging</th><th>On hand</th><th>Reserved</th><th>Available</th><th>Alert at</th><th></th></tr></thead>
            <tbody>
                @forelse ($variants as $variant)
                    @php($onHand = $variant->inventory->sum('quantity_on_hand'))
                    @php($reserved = $variant->inventory->sum('quantity_reserved'))
                    @php($threshold = $variant->inventory->max('low_stock_threshold') ?? 0)
                    <tr wire:key="v-{{ $variant->id }}">
                        <td>{{ $variant->sku }}</td>
                        <td>{{ $variant->product->trans('name') }}</td>
                        <td>{{ $variant->packaging_size }} {{ $variant->unit }}</td>
                        <td>{{ $onHand }}</td>
                        <td>{{ $reserved }}</td>
                        <td>
                            {{ $onHand - $reserved }}
                            @if ($onHand - $reserved <= $threshold)<span class="badge badge-danger">{{ $onHand - $reserved <= 0 ? 'out' : 'low' }}</span>@endif
                        </td>
                        <td>{{ $threshold }}</td>
                        <td><button class="btn btn-outline btn-sm" wire:click="select({{ $variant->id }})">Manage</button></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">No variants match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    <div style="margin-top:1rem">{{ $variants->links() }}</div>

    @if ($selected)
        <div class="panel" style="margin-top:1rem">
            <h2>{{ $selected->sku }}: {{ $selected->product->trans('name') }}</h2>
            @if ($error)<p class="error">{{ $error }}</p>@endif

            <div class="field-grid">
                <div>
                    <label class="label">Action</label>
                    <select class="input" wire:model="mode">
                        <option value="receipt">Receive stock (add)</option>
                        <option value="adjustment">Adjust (correct, can be negative)</option>
                    </select>
                </div>
                <div>
                    <label class="label">Quantity</label>
                    <input class="input" type="text" inputmode="numeric" wire:model="quantity" placeholder="{{ $mode === 'receipt' ? '100' : '-5 or 5' }}">
                    @error('quantity')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Reason{{ $mode === 'adjustment' ? ' (required)' : '' }}</label>
                    <input class="input" type="text" wire:model="reason" placeholder="{{ $mode === 'receipt' ? 'Purchase order, delivery note' : 'Stock count, damaged goods' }}">
                </div>
                @if ($warehouses->count() > 1)
                    <div>
                        <label class="label">Warehouse</label>
                        <select class="input" wire:model="warehouseId">@foreach ($warehouses as $w)<option value="{{ $w->id }}">{{ $w->name }}</option>@endforeach</select>
                    </div>
                @endif
            </div>
            <button class="btn btn-primary btn-sm" style="margin-top:.7rem" wire:click="save" wire:confirm="Record this stock change?">Save stock change</button>

            <hr style="margin:1rem 0;border:0;border-top:1px solid var(--line)">

            <label class="label">Low-stock alert threshold (units available)</label>
            <div style="display:flex;gap:.5rem;max-width:280px">
                <input class="input" type="text" inputmode="numeric" wire:model="threshold">
                <button class="btn btn-outline btn-sm" wire:click="saveThreshold">Save</button>
            </div>
            @error('threshold')<p class="error">{{ $message }}</p>@enderror

            <h3 style="margin-top:1rem">Recent movements</h3>
            @forelse ($movements as $m)
                <p class="small" style="margin:.15rem 0" wire:key="m-{{ $m->id }}">
                    <span class="muted">{{ $m->created_at->isoFormat('LLL') }}</span>
                    &middot; <strong>{{ $m->movement_type->value }}</strong> {{ $m->quantity > 0 ? '+' : '' }}{{ $m->quantity }}
                    @if ($m->note)&middot; {{ $m->note }}@endif
                    @if ($m->created_by)&middot; {{ $users[$m->created_by] ?? '' }}@endif
                </p>
            @empty
                <p class="muted small">No movements yet.</p>
            @endforelse
        </div>
    @endif
</div>
