<div class="panel">
    <h2>Shipments</h2>
    @if ($error)<p class="error">{{ $error }}</p>@endif

    @foreach ($shipments as $shipment)
        <div class="variant-box" wire:key="s-{{ $shipment->id }}">
            <span class="badge">{{ $shipment->status->label() }}</span>
            <strong>{{ $shipment->carrier ?: 'No carrier yet' }}</strong>
            @if ($shipment->tracking_number)&middot; {{ $shipment->tracking_number }}@endif
            <ul style="margin:.5rem 0">
                @foreach ($shipment->items as $item)
                    <li class="small">{{ number_format($item->quantity) }} x {{ $item->orderItem->name_snapshot }} ({{ $item->orderItem->sku_snapshot }})</li>
                @endforeach
            </ul>

            @foreach ($shipment->events as $event)
                <p class="small muted" style="margin:.1rem 0">{{ $event->occurred_at->isoFormat('LLL') }} &middot; {{ str_replace('_', ' ', $event->status) }}@if ($event->description): {{ $event->description }}@endif</p>
            @endforeach

            @foreach ($shipment->documents as $doc)
                <p class="small" style="margin:.1rem 0"><a href="{{ route('documents.shipment-documents.show', $doc) }}">{{ $doc->original_name }}</a> ({{ str_replace('_', ' ', $doc->type) }}{{ $doc->visible_to_customer ? ', visible to customer' : '' }})</p>
            @endforeach

            @can('shipments.manage')
                <div style="margin-top:.6rem;display:flex;gap:.5rem;flex-wrap:wrap;align-items:center">
                    @if ($shipment->status === \App\Domain\Shipping\Enums\ShipmentStatus::Preparing)
                        <button class="btn btn-primary btn-sm" wire:click="ship({{ $shipment->id }})" wire:confirm="Mark as shipped? Stock leaves the warehouse now.">Mark shipped</button>
                        <button class="btn btn-danger btn-sm" wire:click="cancel({{ $shipment->id }})" wire:confirm="Cancel this shipment?">Cancel shipment</button>
                    @elseif (in_array($shipment->status, [\App\Domain\Shipping\Enums\ShipmentStatus::Shipped, \App\Domain\Shipping\Enums\ShipmentStatus::InTransit, \App\Domain\Shipping\Enums\ShipmentStatus::Exception], true))
                        <select class="input" style="max-width:170px" wire:model="eventStatus.{{ $shipment->id }}">
                            <option value="">Update status...</option>
                            @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
                        </select>
                        <input class="input" style="max-width:260px" type="text" placeholder="Note (optional)" wire:model="eventNote.{{ $shipment->id }}">
                        <button class="btn btn-outline btn-sm" wire:click="addEvent({{ $shipment->id }})">Add update</button>
                    @endif
                </div>
            @endcan
        </div>
    @endforeach

    @can('shipments.manage')
        @if ($shipments->isNotEmpty())
            <div class="variant-box">
                <strong>Attach a shipping document</strong>
                <div class="field-grid" style="margin-top:.5rem">
                    <div>
                        <label class="label">Shipment</label>
                        <select class="input" wire:model="docShipmentId">
                            <option value="">Select...</option>
                            @foreach ($shipments as $s)<option value="{{ $s->id }}">#{{ $s->id }} {{ $s->carrier }} ({{ $s->status->label() }})</option>@endforeach
                        </select>
                    </div>
                    <div>
                        <label class="label">Type</label>
                        <select class="input" wire:model="docType">
                            <option value="packing_list">Packing list</option>
                            <option value="bill_of_lading">Bill of lading</option>
                            <option value="certificate">Certificate</option>
                            <option value="other">Other</option>
                        </select>
                    </div>
                    <div><label class="label">File (PDF, JPG, PNG)</label><input type="file" wire:model="docFile" accept=".pdf,.jpg,.jpeg,.png"></div>
                </div>
                @error('docFile')<p class="error">{{ $message }}</p>@enderror
                <label style="display:block;margin-top:.5rem"><input type="checkbox" wire:model="docVisible"> Visible to the customer</label>
                <button class="btn btn-outline btn-sm" style="margin-top:.5rem" wire:click="attachDocument">Upload</button>
            </div>
        @endif

        @if ($canShip && $remaining->filter(fn ($n) => $n > 0)->isNotEmpty())
            <h3>New shipment</h3>
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Item</th><th>Remaining to ship</th><th>Quantity in this shipment</th></tr></thead>
                    <tbody>
                        @foreach ($order->items as $item)
                            @if (($remaining[$item->id] ?? 0) > 0)
                                <tr wire:key="r-{{ $item->id }}">
                                    <td>{{ $item->name_snapshot }} <span class="small muted">{{ $item->sku_snapshot }}</span></td>
                                    <td>{{ $remaining[$item->id] }}</td>
                                    <td><input class="input qty" type="number" min="0" max="{{ $remaining[$item->id] }}" wire:model="qty.{{ $item->id }}"></td>
                                </tr>
                            @endif
                        @endforeach
                    </tbody>
                </table>
            </div>
            <div class="field-grid" style="margin-top:.6rem">
                <div><label class="label">Carrier</label><input class="input" type="text" wire:model="carrier"></div>
                <div><label class="label">Tracking number</label><input class="input" type="text" wire:model="tracking"></div>
                <div><label class="label">Tracking link (optional)</label><input class="input" type="url" wire:model="trackingUrl"></div>
            </div>
            <textarea class="input" style="margin-top:.6rem" wire:model="notes" placeholder="Shipment notes (staff only)"></textarea>
            <button class="btn btn-primary btn-sm" style="margin-top:.6rem" wire:click="createShipment">Create shipment</button>
        @elseif (! $canShip)
            <p class="muted small">Shipments can be created once the order is in processing (payment received).</p>
        @endif
    @endcan
</div>
