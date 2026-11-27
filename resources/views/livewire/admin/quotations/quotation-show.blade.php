<div>
    <div class="page-title">
        <h1>{{ $quotation->label() }} <span class="badge">{{ $quotation->status->label() }}</span></h1>
        <div style="display:flex;gap:.6rem">
            <a class="btn btn-outline" href="{{ route('documents.quotations.pdf', $quotation) }}">Download PDF</a>
            <a class="btn btn-outline" href="{{ route('admin.rfqs.show', $quotation->rfq) }}">{{ $quotation->rfq->reference }}</a>
        </div>
    </div>

    <div class="panel">
        <p class="small muted" style="margin:0 0 .6rem">
            Prepared by {{ $quotation->preparedBy?->name ?? 'unknown' }}
            @if ($quotation->sent_at)&middot; sent {{ $quotation->sent_at->isoFormat('LLL') }} (UTC)@endif
            @if ($quotation->responded_at)&middot; answered {{ $quotation->responded_at->isoFormat('LLL') }}@endif
        </p>
        @if ($quotation->response_note)<p><strong>Customer note:</strong> {{ $quotation->response_note }}</p>@endif
        @if ($quotation->order)<p><strong>Order:</strong> {{ $quotation->order->reference }}</p>@endif
        <x-quotation-summary :quotation="$quotation" />
        @if ($quotation->internal_notes)<p style="margin:1rem 0 0"><strong>Internal notes:</strong> {{ $quotation->internal_notes }}</p>@endif
    </div>

    <div class="panel">
        <h2>History</h2>
        @foreach ($quotation->events as $event)
            <p style="margin:.2rem 0" wire:key="e-{{ $event->id }}">
                <span class="small muted">{{ $event->created_at->isoFormat('LLL') }}</span>
                &middot; <strong>{{ str_replace('_', ' ', $event->event_type) }}</strong>
                @if ($event->user) by {{ $event->user->name }}@endif
                @if ($event->note): {{ $event->note }}@endif
            </p>
        @endforeach
    </div>
</div>
