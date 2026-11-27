<div class="container">
    <div class="page-title">
        <h1>{{ $rfq->reference }}</h1>
        <a class="btn btn-outline" href="{{ route('account.rfqs') }}">{{ __('Quote requests') }}</a>
    </div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif

    <div class="panel">
        <span class="badge">{{ $rfq->status->label() }}</span>
        <p class="small muted" style="margin:.6rem 0 0">
            {{ __('Submitted') }}: {{ $rfq->submitted_at->timezone(auth()->user()->preference?->timezone ?? 'UTC')->isoFormat('LLL') }}
            &middot; {{ __('Destination country') }}: {{ \App\Support\CountryList::name($rfq->destination_country) }}
            @if ($rfq->destination_port)&middot; {{ $rfq->destination_port }}@endif
            @if ($rfq->incoterm)&middot; {{ $rfq->incoterm }}@endif
            &middot; {{ $rfq->preferred_currency }}
        </p>

        @can('cancel', $rfq)
            <button class="btn btn-danger btn-sm" style="margin-top:.8rem" wire:click="cancel" wire:confirm="{{ __('Cancel this request?') }}">{{ __('Cancel request') }}</button>
        @endcan
    </div>

    <div class="panel">
        <h2>{{ __('Items') }}</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Requirements (optional)') }}</th></tr></thead>
                <tbody>
                    @foreach ($rfq->items as $item)
                        <tr wire:key="i-{{ $item->id }}">
                            <td><strong>{{ $item->displayName() }}</strong><br><span class="small muted">{{ $item->packaging_snapshot }} &middot; {{ $item->sku_snapshot }}</span></td>
                            <td>{{ $item->quantity }}</td>
                            <td>{{ $item->requirements }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        @if ($rfq->requirements)<p style="margin-bottom:0"><strong>{{ __('Additional requirements') }}:</strong> {{ $rfq->requirements }}</p>@endif
    </div>

    {{-- Part B adds resources/views/account/rfqs/quotations-slot.blade.php, which lists the quotations. --}}
    @includeIf('account.rfqs.quotations-slot', ['rfq' => $rfq])
</div>
