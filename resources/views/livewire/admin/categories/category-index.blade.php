<div>
    <div class="page-title"><h1>Categories</h1></div>

    <form wire:submit="save" class="panel">
        <h2>{{ $editingId ? 'Edit category' : 'New category' }}</h2>
        <div class="field-grid">
            <div>
                <label class="label">Name (English, required)</label>
                <input class="input" type="text" wire:model="names.en">
                @error('names.en')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Name (简体中文)</label>
                <input class="input" type="text" wire:model="names.zh_CN">
                @error('names.zh_CN')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Slug</label>
                <input class="input" type="text" wire:model="slug" placeholder="soy-sauce">
                @error('slug')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Parent</label>
                <select class="input" wire:model="parent_id">
                    <option value="">None (top level)</option>
                    @foreach ($categories as $c)
                        <option value="{{ $c->id }}">{{ $c->trans('name') }}</option>
                    @endforeach
                </select>
                @error('parent_id')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Status</label>
                <select class="input" wire:model="status">
                    @foreach (\App\Domain\Catalog\Enums\ProductStatus::cases() as $s)
                        <option value="{{ $s->value }}">{{ ucfirst($s->value) }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="label">Sort order</label>
                <input class="input" type="text" inputmode="numeric" wire:model="sort_order">
                @error('sort_order')<p class="error">{{ $message }}</p>@enderror
            </div>
        </div>
        <div style="margin-top:.9rem;display:flex;gap:.6rem">
            <button class="btn btn-primary" type="submit">Save category</button>
            @if ($editingId)<button class="btn btn-outline" type="button" wire:click="cancel">Cancel</button>@endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Order</th><th>English</th><th>简体中文</th><th>Slug</th><th>Products</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @foreach ($categories as $c)
                    <tr wire:key="c-{{ $c->id }}">
                        <td>{{ $c->sort_order }}</td>
                        <td>{{ $c->translations->firstWhere('locale', 'en')?->name }}</td>
                        <td>{{ $c->translations->firstWhere('locale', 'zh_CN')?->name }}</td>
                        <td>{{ $c->slug }}</td>
                        <td>{{ $c->products_count }}</td>
                        <td>{{ $c->status->value }}</td>
                        <td style="white-space:nowrap">
                            <button class="btn btn-outline btn-sm" wire:click="edit({{ $c->id }})">Edit</button>
                            <button class="btn btn-danger btn-sm" wire:click="delete({{ $c->id }})" wire:confirm="Delete this category?">Delete</button>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
