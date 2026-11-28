<div>
    <div class="stat-grid">
        @if ($toShip !== null)<a class="stat" style="text-decoration:none" href="{{ route('admin.orders.index', ['status' => 'processing']) }}"><strong>{{ $toShip }}</strong> orders to fulfil</a>@endif
        @if ($awaitingPaymentVerification !== null)<a class="stat" style="text-decoration:none" href="{{ route('admin.payments.index') }}"><strong>{{ $awaitingPaymentVerification }}</strong> bank transfers to verify</a>@endif
        @if ($newRfqs !== null)<a class="stat" style="text-decoration:none" href="{{ route('admin.rfqs.index') }}"><strong>{{ $newRfqs }}</strong> new RFQs</a>@endif
        @if ($quotesWaiting !== null)<div class="stat"><strong>{{ $quotesWaiting }}</strong> quotations awaiting a customer</div>@endif
        @if ($lowStock !== null)<a class="stat" style="text-decoration:none" href="{{ route('admin.inventory.index', ['low' => 1]) }}"><strong>{{ $lowStock }}</strong> low-stock items</a>@endif
    </div>

    <div class="panel" style="margin-top:1.2rem">
        <div style="display:flex;justify-content:space-between;align-items:center">
            <h2 style="margin:0">Notifications</h2>
            @if ($notifications->isNotEmpty())<button class="linklike" wire:click="markAllRead">Mark all read</button>@endif
        </div>
        @forelse ($notifications as $n)
            <p style="margin:.4rem 0" wire:key="n-{{ $n->id }}">
                <span class="small muted">{{ $n->created_at->isoFormat('LLL') }}</span><br>
                <a href="{{ $n->data['url'] ?? '#' }}">{{ $n->data['title'] ?? 'Notification' }}</a>
            </p>
        @empty
            <p class="muted" style="margin-bottom:0">Nothing new.</p>
        @endforelse
    </div>
</div>
