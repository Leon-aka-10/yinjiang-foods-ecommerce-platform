<div class="panel">
    <h2>Quotations</h2>
    @error('quotation')<p class="error">{{ $message }}</p>@enderror

    @if ($quotations->isEmpty())
        <p class="muted">No quotation yet.</p>
        @can('quotations.manage')
            @if (in_array($rfq->status, [\App\Domain\RFQ\Enums\RfqStatus::Submitted, \App\Domain\RFQ\Enums\RfqStatus::InReview], true))
                <button class="btn btn-primary" wire:click="createQuotation">Create quotation</button>
            @endif
        @endcan
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>Version</th><th>Status</th><th>Total</th><th>Valid until</th><th>Sent</th><th>Order</th><th></th></tr></thead>
                <tbody>
                    @foreach ($quotations->reverse() as $q)
                        <tr wire:key="q-{{ $q->id }}">
                            <td>{{ $q->label() }}</td>
                            <td><span class="badge">{{ $q->status->label() }}</span></td>
                            <td>{{ $q->total()->format('en') }}</td>
                            <td>{{ $q->valid_until?->isoFormat('LL') }}</td>
                            <td>{{ $q->sent_at?->isoFormat('LLL') ?? '—' }}</td>
                            <td>
                                @if ($q->order)<a href="{{ route('admin.dashboard') }}">{{ $q->order->reference }}</a>@else — @endif
                            </td>
                            <td style="white-space:nowrap">
                                @if ($q->isDraft())
                                    @can('quotations.manage')<a class="btn btn-primary btn-sm" href="{{ route('admin.quotations.edit', $q) }}">Edit draft</a>@endcan
                                @else
                                    <a class="btn btn-outline btn-sm" href="{{ route('admin.quotations.show', $q) }}">View</a>
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>

        @can('quotations.manage')
            @php($latest = $quotations->last())
            @if (in_array($latest->status, [\App\Domain\Quotations\Enums\QuotationStatus::Sent, \App\Domain\Quotations\Enums\QuotationStatus::RevisionRequested, \App\Domain\Quotations\Enums\QuotationStatus::Rejected, \App\Domain\Quotations\Enums\QuotationStatus::Expired], true))
                <div style="margin-top:1rem">
                    @if ($latest->response_note)<p class="small"><strong>Customer said:</strong> {{ $latest->response_note }}</p>@endif
                    <label class="label">Revision notes (optional)</label>
                    <input class="input" type="text" wire:model="revisionNotes" placeholder="What changes in the new version?">
                    <button class="btn btn-outline btn-sm" style="margin-top:.5rem" wire:click="revise({{ $latest->id }})">Create revision (new version)</button>
                </div>
            @endif
        @endcan
    @endif
</div>
