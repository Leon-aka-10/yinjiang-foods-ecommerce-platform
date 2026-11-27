<div class="container">
    <div class="page-title"><h1>{{ __('My orders') }}</h1></div>

    @if ($orders->isEmpty())
        <p class="muted">{{ __('You have not placed any orders yet.') }}</p>
    @else
        <div class="table-wrap">
            <table class="table">
                <thead><tr><th>{{ __('Order') }}</th><th>{{ __('Date') }}</th><th>{{ __('Status') }}</th><th>{{ __('Total') }}</th><th></th></tr></thead>
                <tbody>
                    @foreach ($orders as $order)
                        <tr wire:key="o-{{ $order->id }}">
                            <td>{{ $order->reference }}</td>
                            <td>{{ $order->placed_at->timezone(auth()->user()->preference?->timezone ?? 'UTC')->isoFormat('LL') }}</td>
                            <td><span class="badge">{{ $order->status->label() }}</span></td>
                            <td>{{ $order->total()->format() }}</td>
                            <td><a class="btn btn-outline btn-sm" href="{{ route('account.orders.show', $order) }}">{{ __('View') }}</a></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div style="margin-top:1rem">{{ $orders->links() }}</div>
    @endif
</div>
