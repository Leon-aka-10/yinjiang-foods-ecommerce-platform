<div class="container">
    <div class="page-title"><h1>{{ __('New quote request') }}</h1></div>

    <form wire:submit="submit">
        <div class="panel">
            <h2>{{ __('Items to quote') }}</h2>
            @error('lines')<p class="error">{{ $message }}</p>@enderror

            @foreach ($lines as $i => $line)
                @php($variants = $products->firstWhere('id', (int) ($line['product_id'] ?: 0))?->variants ?? collect())
                <div class="variant-box" wire:key="line-{{ $i }}">
                    <div class="field-grid">
                        <div>
                            <label class="label">{{ __('Product') }}</label>
                            <select class="input" wire:model.live="lines.{{ $i }}.product_id">
                                <option value="">{{ __('Select product') }}</option>
                                @foreach ($products as $product)
                                    <option value="{{ $product->id }}">{{ $product->trans('name') }}</option>
                                @endforeach
                            </select>
                        </div>
                        <div>
                            <label class="label">{{ __('Packaging') }}</label>
                            <select class="input" wire:model.live="lines.{{ $i }}.variant_id">
                                <option value="">{{ __('Select packaging') }}</option>
                                @foreach ($variants as $variant)
                                    <option value="{{ $variant->id }}">{{ $variant->packaging_size }} {{ $variant->unit }} ({{ __('MOQ') }} {{ $variant->moq }})</option>
                                @endforeach
                            </select>
                            @error("lines.$i.variant_id")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">{{ __('Quantity') }}</label>
                            <input class="input" type="number" min="1" wire:model="lines.{{ $i }}.quantity">
                            @error("lines.$i.quantity")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">{{ __('Requirements (optional)') }}</label>
                            <input class="input" type="text" wire:model="lines.{{ $i }}.requirements">
                        </div>
                    </div>
                    @if (count($lines) > 1)
                        <button type="button" class="linklike" style="margin-top:.5rem" wire:click="removeLine({{ $i }})">{{ __('Remove') }}</button>
                    @endif
                </div>
            @endforeach

            <button type="button" class="btn btn-outline btn-sm" wire:click="addLine">+ {{ __('Add item') }}</button>
        </div>

        <div class="panel">
            <h2>{{ __('Your company') }}</h2>
            <div class="field-grid">
                <div><label class="label">{{ __('Company name') }}</label><input class="input" type="text" wire:model="company_name">@error('company_name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Contact name') }}</label><input class="input" type="text" wire:model="contact_name">@error('contact_name')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Contact email') }}</label><input class="input" type="email" wire:model="contact_email">@error('contact_email')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Contact phone') }}</label><input class="input" type="text" wire:model="contact_phone" placeholder="+65 6123 4567">@error('contact_phone')<p class="error">{{ $message }}</p>@enderror</div>
            </div>
        </div>

        <div class="panel">
            <h2>{{ __('Delivery') }}</h2>
            <div class="field-grid">
                <div>
                    <label class="label">{{ __('Destination country') }}</label>
                    <select class="input" wire:model="destination_country">
                        <option value="">{{ __('Select...') }}</option>
                        @foreach ($countries as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
                    </select>
                    @error('destination_country')<p class="error">{{ $message }}</p>@enderror
                </div>
                <div><label class="label">{{ __('Destination port') }}</label><input class="input" type="text" wire:model="destination_port">@error('destination_port')<p class="error">{{ $message }}</p>@enderror</div>
                <div>
                    <label class="label">{{ __('Incoterm') }}</label>
                    <select class="input" wire:model="incoterm">
                        <option value="">{{ __('Not sure') }}</option>
                        @foreach (config('commerce.rfq.incoterms') as $term)<option value="{{ $term }}">{{ $term }}</option>@endforeach
                    </select>
                </div>
                <div>
                    <label class="label">{{ __('Preferred currency') }}</label>
                    <select class="input" wire:model="preferred_currency">
                        @foreach (array_keys(config('commerce.currencies')) as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
                    </select>
                </div>
            </div>

            <h3 style="margin-top:1.1rem">{{ __('Consignee / ship-to') }}</h3>
            <div class="field-grid">
                <div><label class="label">{{ __('Recipient name') }}</label><input class="input" type="text" wire:model="ship_recipient">@error('ship_recipient')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Address line 1') }}</label><input class="input" type="text" wire:model="ship_address_line1">@error('ship_address_line1')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('Address line 2') }}</label><input class="input" type="text" wire:model="ship_address_line2"></div>
                <div><label class="label">{{ __('City') }}</label><input class="input" type="text" wire:model="ship_city">@error('ship_city')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">{{ __('State / Province') }}</label><input class="input" type="text" wire:model="ship_state"></div>
                <div><label class="label">{{ __('Postal code') }}</label><input class="input" type="text" wire:model="ship_postal_code"></div>
            </div>
        </div>

        <div class="panel">
            <label class="label">{{ __('Additional requirements') }}</label>
            <textarea class="input" wire:model="requirements" maxlength="5000"></textarea>
            @error('requirements')<p class="error">{{ $message }}</p>@enderror
        </div>

        <button type="submit" class="btn btn-primary" wire:loading.attr="disabled">{{ __('Submit request') }}</button>
    </form>
</div>
