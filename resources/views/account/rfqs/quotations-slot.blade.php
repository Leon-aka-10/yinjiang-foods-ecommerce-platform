@php($visible = $rfq->quotations->filter(fn ($q) => $q->status !== \App\Domain\Quotations\Enums\QuotationStatus::Draft))
@if ($visible->isNotEmpty())
    <div class="panel">
        <h2>{{ __('Quotations') }}</h2>
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Quotation') }}</th><th>{{ __('Total') }}</th><th>{{ __('Valid until') }}</th><th>{{ __('Status') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($visible->reverse() as $quotation)
                        <tr>
                            <td>{{ $quotation->label() }}</td>
                            <td>{{ $quotation->total()->format() }}</td>
                            <td>{{ $quotation->valid_until?->isoFormat('LL') }}</td>
                            <td><span class="badge">{{ $quotation->status->label() }}</span></td>
                            <td><a class="btn btn-outline btn-sm" href="{{ route('account.quotations.show', $quotation) }}">{{ __('View') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
@endif
