<div>
    <div class="page-title">
        <h1>{{ $product ? 'Edit product' : 'New product' }}</h1>
        <a class="btn btn-outline" href="{{ route('admin.products.index') }}">Back to list</a>
    </div>

    <form wire:submit="save">
        {{-- Basics --}}
        <div class="panel">
            <h2>Basics</h2>
            <div class="field-grid">
                <div>
                    <label class="label">SKU</label>
                    <input class="input" type="text" wire:model="sku">
                    @error('sku')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Brand</label>
                    <input class="input" type="text" wire:model="brand" placeholder="Yinjiang / Weizhimai">
                    @error('brand')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Category</label>
                    <select class="input" wire:model="category_id">
                        <option value="">Select...</option>
                        @foreach ($categories as $category)
                            <option value="{{ $category->id }}">{{ $category->trans('name') }}</option>
                        @endforeach
                    </select>
                    @error('category_id')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Status</label>
                    <select class="input" wire:model="status">
                        @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ ucfirst($s->value) }}</option>@endforeach
                    </select>
                    @error('status')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Purchase mode</label>
                    <select class="input" wire:model="purchase_mode">
                        @foreach ($modes as $m)<option value="{{ $m->value }}">{{ str_replace('_', ' ', $m->value) }}</option>@endforeach
                    </select>
                    @error('purchase_mode')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Country of origin (ISO-2)</label>
                    <input class="input" type="text" maxlength="2" wire:model="country_of_origin">
                    @error('country_of_origin')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Net weight (g)</label>
                    <input class="input" type="text" inputmode="numeric" wire:model="net_weight_grams">
                    @error('net_weight_grams')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Packaging type</label>
                    <input class="input" type="text" wire:model="packaging_type" placeholder="glass bottle">
                    @error('packaging_type')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label class="label">Shelf life (days)</label>
                    <input class="input" type="text" inputmode="numeric" wire:model="shelf_life_days">
                    @error('shelf_life_days')<p class="error">{{ $message }}</p>@enderror
                </div>
            </div>
        </div>

        {{-- Translations --}}
        <div class="field-grid" style="grid-template-columns:repeat(auto-fit,minmax(320px,1fr));margin-bottom:1.1rem">
            @foreach (config('commerce.locales') as $locale)
                <div class="panel" style="margin:0">
                    <h2>{{ $locale === 'en' ? 'English' : '简体中文 (zh_CN)' }}</h2>
                    <label class="label">Name{{ $locale === 'en' ? ' (required)' : '' }}</label>
                    <input class="input" type="text" wire:model="tr.{{ $locale }}.name">
                    @error("tr.$locale.name")<p class="error">{{ $message }}</p>@enderror

                    <label class="label" style="margin-top:.7rem">URL slug (blank = auto)</label>
                    <input class="input" type="text" wire:model="tr.{{ $locale }}.slug">
                    @error("tr.$locale.slug")<p class="error">{{ $message }}</p>@enderror

                    <label class="label" style="margin-top:.7rem">Description</label>
                    <textarea class="input" wire:model="tr.{{ $locale }}.description"></textarea>

                    <label class="label" style="margin-top:.7rem">Ingredients</label>
                    <textarea class="input" wire:model="tr.{{ $locale }}.ingredients"></textarea>

                    <label class="label" style="margin-top:.7rem">Storage conditions</label>
                    <textarea class="input" wire:model="tr.{{ $locale }}.storage_conditions"></textarea>
                </div>
            @endforeach
        </div>

        {{-- Variants --}}
        <div class="panel">
            <h2>Variants and prices</h2>
            <p class="muted small">Prices are typed as decimals (5.99) and stored as integer minor units. Leave a price blank if it does not apply. MOQ applies per variant.</p>
            @error('variants')<p class="error">{{ $message }}</p>@enderror

            @foreach ($variants as $i => $variant)
                <div class="variant-box" wire:key="variant-{{ $i }}">
                    <div class="field-grid">
                        <div>
                            <label class="label">Variant SKU</label>
                            <input class="input" type="text" wire:model="variants.{{ $i }}.sku">
                            @error("variants.$i.sku")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Packaging size</label>
                            <input class="input" type="text" wire:model="variants.{{ $i }}.packaging_size" placeholder="500 or 12 x 500">
                            @error("variants.$i.packaging_size")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Unit</label>
                            <input class="input" type="text" wire:model="variants.{{ $i }}.unit" placeholder="ml, g, kg">
                            @error("variants.$i.unit")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">MOQ</label>
                            <input class="input" type="text" inputmode="numeric" wire:model="variants.{{ $i }}.moq">
                            @error("variants.$i.moq")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Units per case</label>
                            <input class="input" type="text" inputmode="numeric" wire:model="variants.{{ $i }}.units_per_case">
                            @error("variants.$i.units_per_case")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Active</label>
                            <label><input type="checkbox" wire:model="variants.{{ $i }}.is_active"> Sellable</label>
                        </div>
                    </div>

                    <div class="price-grid">
                        @foreach (array_keys(config('commerce.currencies')) as $currency)
                            @foreach (config('commerce.price_types') as $type)
                                <div>
                                    <label class="label">{{ $currency }} {{ $type }}</label>
                                    <input class="input" type="text" inputmode="decimal" placeholder="0.00"
                                           wire:model="variants.{{ $i }}.prices.{{ $currency }}_{{ $type }}">
                                    @error("variants.$i.prices.{$currency}_{$type}")<p class="error">{{ $message }}</p>@enderror
                                </div>
                            @endforeach
                        @endforeach
                    </div>
                    @error("variants.$i.prices")<p class="error">{{ $message }}</p>@enderror

                    @if (count($variants) > 1)
                        <button type="button" class="btn btn-danger btn-sm" style="margin-top:.7rem"
                                wire:click="removeVariant({{ $i }})" wire:confirm="Remove this variant?">Remove variant</button>
                    @endif
                </div>
            @endforeach

            <button type="button" class="btn btn-outline btn-sm" wire:click="addVariant">+ Add variant</button>
        </div>

        {{-- Images --}}
        <div class="panel">
            <h2>Images</h2>

            @if ($images->isNotEmpty())
                <div class="thumbs" style="margin-bottom:1rem">
                    @foreach ($images as $image)
                        <div class="thumb" wire:key="img-{{ $image->id }}">
                            <img src="{{ $image->url }}" alt="">
                            <div style="margin-top:.3rem">
                                <button type="button" class="linklike" wire:click="makePrimary({{ $image->id }})">Make primary</button> &middot;
                                <button type="button" class="linklike" wire:click="removeImage({{ $image->id }})" wire:confirm="Remove this image?">Remove</button>
                            </div>
                        </div>
                    @endforeach
                </div>
            @endif

            <label class="label">Add images (JPG/PNG/WebP, max 5 MB each)</label>
            <input type="file" wire:model="uploads" multiple accept="image/*">
            <div wire:loading wire:target="uploads" class="muted small">Uploading...</div>
            @error('uploads.*')<p class="error">{{ $message }}</p>@enderror

            @if ($uploads)
                <div class="thumbs" style="margin-top:.8rem">
                    @foreach ($uploads as $upload)
                        <div class="thumb"><img src="{{ $upload->temporaryUrl() }}" alt=""></div>
                    @endforeach
                </div>
            @endif
        </div>

        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">Save product</button>
    </form>
</div>
