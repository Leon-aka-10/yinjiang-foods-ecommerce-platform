@php($shipments = $order->shipments()->with(['events', 'documents', 'items.orderItem'])->whereNotIn('status', ['preparing', 'cancelled'])->get())
@if ($shipments->isNotEmpty())
    <div class="panel" style="margin-top:1rem">
        <h3 style="margin-top:0">{{ __('Shipments') }}</h3>
        @foreach ($shipments as $shipment)
            <div style="margin-bottom:.9rem">
                <span class="badge">{{ $shipment->status->label() }}</span>
                <strong>{{ $shipment->carrier }}</strong>
                @if ($shipment->tracking_number)
                    &middot; {{ $shipment->tracking_number }}
                    @if ($shipment->tracking_url)<a class="small" href="{{ $shipment->tracking_url }}" rel="noopener noreferrer" target="_blank">{{ __('Track shipment') }}</a>@endif
                @endif
                <ul style="margin:.4rem 0">
                    @foreach ($shipment->items as $item)
                        <li class="small">{{ number_format($item->quantity) }} &times; {{ $item->orderItem->displayName() }}</li>
                    @endforeach
                </ul>
                @foreach ($shipment->events->reject(fn ($e) => $e->status === 'preparing') as $event)
                    <p class="small muted" style="margin:.1rem 0">{{ $event->occurred_at->isoFormat('LLL') }} &middot; {{ \App\Domain\Shipping\Enums\ShipmentStatus::tryFrom($event->status)?->label() ?? $event->status }}@if ($event->description): {{ $event->description }}@endif</p>
                @endforeach
                @foreach ($shipment->documents->where('visible_to_customer', true) as $doc)
                    <p class="small" style="margin:.1rem 0"><a href="{{ route('documents.shipment-documents.show', $doc) }}">{{ $doc->original_name }}</a></p>
                @endforeach
            </div>
        @endforeach
    </div>
@endif
