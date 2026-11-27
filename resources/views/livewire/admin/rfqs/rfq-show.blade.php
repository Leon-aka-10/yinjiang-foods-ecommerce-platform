<div>
    <div class="page-title">
        <h1>{{ $rfq->reference }}</h1>
        <a class="btn btn-outline" href="{{ route('admin.rfqs.index') }}">Back to inbox</a>
    </div>

    @error('action')<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $message }}</div>@enderror

    <div class="panel">
        <span class="badge">{{ $rfq->status->label() }}</span>
        <p class="small muted" style="margin:.6rem 0 0">
            Submitted {{ $rfq->submitted_at->isoFormat('LLL') }} (UTC)
            &middot; Assigned to {{ $rfq->assignee?->name ?? 'nobody' }}
        </p>

        @can('rfqs.manage')
            @if (in_array($rfq->status, [\App\Domain\RFQ\Enums\RfqStatus::Submitted, \App\Domain\RFQ\Enums\RfqStatus::InReview], true))
                <div style="margin-top:.8rem;display:flex;gap:.6rem;flex-wrap:wrap">
                    <button class="btn btn-primary btn-sm" wire:click="claim">Assign to me and start review</button>
                </div>
            @endif
        @endcan
    </div>

    {{-- Part B adds resources/views/admin/rfqs/quotations-slot.blade.php: create and revise quotations. --}}
    @includeIf('admin.rfqs.quotations-slot', ['rfq' => $rfq])

    <div class="field-grid" style="grid-template-columns:repeat(auto-fit,minmax(300px,1fr));margin-bottom:1.1rem">
        <div class="panel" style="margin:0">
            <h3>Customer</h3>
            <p style="margin:0">
                <strong>{{ $rfq->company_name }}</strong><br>
                {{ $rfq->contact_name }}<br>
                <a href="mailto:{{ $rfq->contact_email }}">{{ $rfq->contact_email }}</a><br>
                {{ $rfq->contact_phone }}<br>
                <span class="small muted">
                    Account: {{ $rfq->user->email }} ({{ $rfq->user->account_type->value }}{{ $rfq->user->wholesale_approved_at ? ', wholesale approved' : '' }})
                </span>
            </p>
        </div>
        <div class="panel" style="margin:0">
            <h3>Delivery</h3>
            @php($a = $rfq->ship_to)
            <p style="margin:0">
                {{ \App\Support\CountryList::name($rfq->destination_country) }}@if ($rfq->destination_port), port: {{ $rfq->destination_port }}@endif<br>
                Incoterm: {{ $rfq->incoterm ?? 'not specified' }} &middot; Currency: {{ $rfq->preferred_currency }}<br>
                <span class="small muted">
                    {{ $a['recipient_name'] }}, {{ $a['address_line1'] }}@if (! empty($a['address_line2'])), {{ $a['address_line2'] }}@endif,
                    {{ $a['city'] }} {{ $a['postal_code'] ?? '' }}
                </span>
            </p>
        </div>
    </div>

    <div class="panel">
        <h2>Requested items</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Product</th><th>Quantity</th><th>Requirements</th></tr></thead>
                <tbody>
                    @foreach ($rfq->items as $item)
                        <tr wire:key="i-{{ $item->id }}">
                            <td><strong>{{ $item->name_snapshot }}</strong><br><span class="small muted">{{ $item->packaging_snapshot }} &middot; {{ $item->sku_snapshot }}</span></td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->requirements }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($rfq->requirements)<p style="margin-bottom:0"><strong>Customer requirements:</strong> {{ $rfq->requirements }}</p>@endif
    </div>

    @can('rfqs.manage')
        <div class="panel">
            <h2>Internal notes</h2>
            <textarea class="input" wire:model="note" placeholder="Visible to staff only"></textarea>
            @error('note')<p class="error">{{ $message }}</p>@enderror
            <button class="btn btn-outline btn-sm" style="margin-top:.5rem" wire:click="addNote">Add note</button>
        </div>

        @if (in_array($rfq->status, [\App\Domain\RFQ\Enums\RfqStatus::Submitted, \App\Domain\RFQ\Enums\RfqStatus::InReview], true))
            <div class="panel">
                <h2>Decline this RFQ</h2>
                <p class="small muted">Use when the company cannot or will not supply this request. Add the reason.</p>
                <input class="input" type="text" wire:model="declineReason" placeholder="Reason">
                @error('declineReason')<p class="error">{{ $message }}</p>@enderror
                <button class="btn btn-danger btn-sm" style="margin-top:.5rem" wire:click="decline" wire:confirm="Decline this RFQ?">Decline RFQ</button>
            </div>
        @endif
    @endcan

    <div class="panel">
        <h2>History</h2>
        @foreach ($rfq->events as $event)
            <p style="margin:.2rem 0" wire:key="e-{{ $event->id }}">
                <span class="small muted">{{ $event->created_at->isoFormat('LLL') }}</span>
                &middot; <strong>{{ str_replace('_', ' ', $event->event_type) }}</strong>
                @if ($event->user) by {{ $event->user->name }}@endif
                @if ($event->note): {{ $event->note }}@endif
            </p>
        @endforeach
    </div>
</div>
