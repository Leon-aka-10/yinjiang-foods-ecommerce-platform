<div>
    <div class="page-title">
        <h1>Edit {{ $quotation->label() }} <span class="badge badge-warn">draft</span></h1>
        <div style="display:flex;gap:.6rem">
            <a class="btn btn-outline" href="{{ route('documents.quotations.pdf', $quotation) }}">Preview PDF</a>
            <a class="btn btn-outline" href="{{ route('admin.rfqs.show', $quotation->rfq) }}">{{ $quotation->rfq->reference }}</a>
        </div>
    </div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @error('save')<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $message }}</div>@enderror
    @if ($quotation->revision_notes)<div class="panel"><strong>Revision notes:</strong> {{ $quotation->revision_notes }}</div>@endif

    <form wire:submit.prevent="saveDraft">
        <div class="panel">
            <h2>Items</h2>
            @error('lines')<p class="error">{{ $message }}</p>@enderror

            @foreach ($lines as $i => $line)
                <div class="variant-box" wire:key="l-{{ $i }}-{{ $line['sku'] }}">
                    <strong>{{ $line['name'] }}</strong>
                    <span class="small muted">{{ $line['packaging'] }} &middot; {{ $line['sku'] }}</span>
                    <div class="field-grid" style="margin-top:.5rem">
                        <div>
                            <label class="label">Quantity</label>
                            <input class="input" type="text" inputmode="numeric" wire:model.live.debounce.400ms="lines.{{ $i }}.quantity">
                            @error("lines.$i.quantity")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Unit price ({{ $currency }})</label>
                            <input class="input" type="text" inputmode="decimal" placeholder="0.00" wire:model.live.debounce.400ms="lines.{{ $i }}.unit_price">
                            @error("lines.$i.unit_price")<p class="error">{{ $message }}</p>@enderror
                        </div>
                        <div>
                            <label class="label">Line note (shown to customer)</label>
                            <input class="input" type="text" wire:model="lines.{{ $i }}.description">
                        </div>
                    </div>
                    @if (count($lines) > 1)
                        <button type="button" class="linklike" style="margin-top:.4rem" wire:click="removeLine({{ $i }})">Remove line</button>
                    @endif
                </div>
            @endforeach

            <div style="display:flex;gap:.6rem;flex-wrap:wrap;align-items:flex-end">
                <div style="min-width:280px">
                    <label class="label">Add another product</label>
                    <select class="input" wire:model="newVariantId">
                        <option value="">Select a product packaging</option>
                        @foreach ($variants as $variant)
                            <option value="{{ $variant->id }}">{{ $variant->sku }}: {{ $variant->product->trans('name') }} ({{ $variant->packaging_size }} {{ $variant->unit }})</option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="btn btn-outline btn-sm" wire:click="addLine">Add line</button>
            </div>
        </div>

        <div class="panel">
            <h2>Charges and terms</h2>
            <div class="field-grid">
                <div>
                    <label class="label">Currency</label>
                    <select class="input" wire:model.live="currency">
                        @foreach (array_keys(config('commerce.currencies')) as $code)<option value="{{ $code }}">{{ $code }}</option>@endforeach
                    </select>
                    <p class="small muted" style="margin:.2rem 0 0">Changing currency does not convert prices. Re-enter them.</p>
                </div>
                <div><label class="label">Discount</label><input class="input" type="text" inputmode="decimal" wire:model.live.debounce.400ms="discount">@error('discount')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Shipping</label><input class="input" type="text" inputmode="decimal" wire:model.live.debounce.400ms="shipping">@error('shipping')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Tax (where applicable)</label><input class="input" type="text" inputmode="decimal" wire:model.live.debounce.400ms="tax">@error('tax')<p class="error">{{ $message }}</p>@enderror</div>
                <div><label class="label">Valid until</label><input class="input" type="date" wire:model="valid_until">@error('valid_until')<p class="error">{{ $message }}</p>@enderror</div>
                <div>
                    <label class="label">Incoterm</label>
                    <select class="input" wire:model="incoterm">
                        <option value="">None</option>
                        @foreach (config('commerce.rfq.incoterms') as $term)<option value="{{ $term }}">{{ $term }}</option>@endforeach
                    </select>
                </div>
                <div><label class="label">Deposit % on acceptance</label><input class="input" type="text" inputmode="numeric" wire:model="deposit_percent">@error('deposit_percent')<p class="error">{{ $message }}</p>@enderror</div>
            </div>

            <label class="label" style="margin-top:.8rem">Payment terms (shown to customer)</label>
            <textarea class="input" wire:model="payment_terms" placeholder="e.g. 30% deposit on order, 70% balance before shipment, by bank transfer"></textarea>
            @error('payment_terms')<p class="error">{{ $message }}</p>@enderror

            <label class="label" style="margin-top:.8rem">Notes for the customer</label>
            <textarea class="input" wire:model="customer_notes"></textarea>

            <label class="label" style="margin-top:.8rem">Internal notes (never shown to the customer)</label>
            <textarea class="input" wire:model="internal_notes"></textarea>
        </div>

        @if ($preview)
            <div class="panel">
                <div class="summary-row"><span>Subtotal</span><strong>{{ $preview['subtotal']->format('en') }}</strong></div>
                <div class="summary-row summary-total"><span>Total</span><span>{{ $preview['total']->format('en') }}</span></div>
                <p class="small muted" style="margin:.4rem 0 0">Preview of the live figures. The saved totals are recalculated on save.</p>
            </div>
        @endif

        <div style="display:flex;gap:.6rem">
            <button type="submit" class="btn btn-outline" wire:loading.attr="disabled">Save draft</button>
            <button type="button" class="btn btn-primary" wire:click="send" wire:confirm="Send this quotation to the customer? Once sent it cannot be edited; you can only issue a new version." wire:loading.attr="disabled">Save and send to customer</button>
        </div>
    </form>
</div>
