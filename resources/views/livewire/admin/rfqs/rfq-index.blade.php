<div>
    <div class="page-title"><h1>RFQ inbox</h1></div>

    <div class="filters">
        <input class="input" type="search" wire:model.live.debounce.300ms="search" placeholder="Search reference or company">
        <select class="input" wire:model.live="status">
            <option value="">All statuses</option>
            @foreach ($statuses as $s)<option value="{{ $s->value }}">{{ $s->label() }}</option>@endforeach
        </select>
        <label style="display:flex;align-items:center;gap:.4rem"><input type="checkbox" wire:model.live="mine"> Assigned to me</label>
    </div>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Reference</th><th>Company</th><th>Country</th><th>Currency</th><th>Submitted</th><th>Assigned</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($rfqs as $rfq)
                    <tr wire:key="r-{{ $rfq->id }}">
                        <td>{{ $rfq->reference }}</td>
                        <td>{{ $rfq->company_name }}<br><span class="small muted">{{ $rfq->contact_name }}</span></td>
                        <td>{{ $rfq->destination_country }}</td>
                        <td>{{ $rfq->preferred_currency }}</td>
                        <td>{{ $rfq->submitted_at->isoFormat('LL') }}</td>
                        <td>{{ $rfq->assignee?->name ?? '—' }}</td>
                        <td><span class="badge">{{ $rfq->status->label() }}</span></td>
                        <td><a class="btn btn-outline btn-sm" href="{{ route('admin.rfqs.show', $rfq) }}">Open</a></td>
                    </tr>
                @empty
                    <tr><td colspan="8" class="muted">No RFQs match.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>

    <div style="margin-top:1rem">{{ $rfqs->links() }}</div>
</div>
