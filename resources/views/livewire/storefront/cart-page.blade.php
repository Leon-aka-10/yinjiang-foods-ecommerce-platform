<div class="container">
    <div class="page-title"><h1>{{ __('Cart') }}</h1></div>

    @if ($error)<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $error }}</div>@endif

    @if (! $quote)
        <div class="panel">
            <p>{{ __('Your cart is empty.') }}</p>
            <a class="btn btn-primary" href="{{ route('products.index') }}">{{ __('Continue shopping') }}</a>
        </div>
    @else
        <div class="two-col">
            <div>
                @if ($quote->usesFallbackCurrency())
                    <p class="small muted">{{ __('Prices are shown in :currency because some items have no price in :preferred.', ['currency' => $quote->currency, 'preferred' => $quote->preferredCurrency]) }}</p>
                @endif

                <div class="table-wrap">
                    <table class="table">
                        <thead><tr><th>{{ __('Product') }}</th><th>{{ __('Price') }}</th><th>{{ __('Quantity') }}</th><th>{{ __('Total') }}</th><th></th></tr></thead>
                        <tbody>
                            @foreach ($quote->lines as $line)
                                <tr wire:key="line-{{ $line->item->id }}">
                                    <td>
                                        @if ($line->variant && $line->variant->product)
                                            <a href="{{ route('products.show', $line->variant->product->trans('slug')) }}"><strong>{{ $line->variant->product->trans('name') }}</strong></a><br>
                                            <span class="small muted">{{ $line->variant->packaging_size }} {{ $line->variant->unit }} &middot; {{ $line->variant->sku }}</span>
                                        @else
                                            <span class="muted">{{ __('Unavailable item') }}</span>
                                        @endif
                                        @foreach ($line->issues as $issue)<div class="issue">{{ $issue }}</div>@endforeach
                                    </td>
                                    <td>{{ $line->unitPrice?->format() }}</td>
                                    <td>
                                        <input class="input qty" type="number" min="1" value="{{ $line->item->quantity }}"
                                               wire:change="updateQuantity({{ $line->item->id }}, $event.target.value)">
                                    </td>
                                    <td>{{ $line->lineTotal?->format() }}</td>
                                    <td><button class="linklike" wire:click="remove({{ $line->item->id }})">{{ __('Remove') }}</button></td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="panel">
                <h2>{{ __('Order summary') }}</h2>
                <div class="summary-row"><span>{{ __('Subtotal') }}</span><strong>{{ $quote->subtotal->format() }}</strong></div>
                <p class="small muted">{{ __('Shipping is calculated at checkout.') }}</p>

                @if ($quote->checkoutReady)
                    <a class="btn btn-primary" style="display:block;text-align:center" href="{{ route('checkout') }}">{{ __('Checkout') }}</a>
                @else
                    <p class="issue">{{ __('Please fix the items marked above to continue.') }}</p>
                @endif
            </div>
        </div>
    @endif
</div>
