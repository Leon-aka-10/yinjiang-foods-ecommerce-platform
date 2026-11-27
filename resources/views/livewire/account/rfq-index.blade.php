<div class="container">
    <div class="page-title">
        <h1>{{ __('Quote requests') }}</h1>
        <a class="btn btn-primary" href="{{ route('rfq.create') }}">{{ __('New quote request') }}</a>
    </div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif

    @if ($rfqs->isEmpty())
        <p class="muted">{{ __('You have not submitted any quote requests yet.') }}</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Reference') }}</th><th>{{ __('Date') }}</th><th>{{ __('Destination country') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($rfqs as $rfq)
                        <tr wire:key="r-{{ $rfq->id }}">
                            <td>{{ $rfq->reference }}</td>
                            <td>{{ $rfq->submitted_at->timezone(auth()->user()->preference?->timezone ?? 'UTC')->isoFormat('LL') }}</td>
                            <td>{{ \App\Support\CountryList::name($rfq->destination_country) }}</td>
                            <td><span class="badge">{{ $rfq->status->label() }}</span></td>
                            <td><a class="btn btn-outline btn-sm" href="{{ route('account.rfqs.show', $rfq) }}">{{ __('View') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem">{{ $rfqs->links() }}</div>
    @endif
</div>
