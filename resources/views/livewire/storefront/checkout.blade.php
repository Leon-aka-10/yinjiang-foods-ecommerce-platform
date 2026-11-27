<div class="container">
    <div class="page-title"><h1>{{ __('Checkout') }}</h1></div>

    @error('place')<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $message }}</div>@enderror

    @if ($quote)
        <div class="two-col">
            <div>
                <div class="panel">
                    <h2>{{ __('Shipping address') }}</h2>

                    @forelse ($shippingAddresses as $address)
                        @php($ships = in_array($address->country_code, $shippable, true))
                        <label class="addr {{ $ships ? '' : 'addr-disabled' }}" wire:key="ship-{{ $address->id }}">
                            <input type="radio" value="{{ $address->id }}" wire:model.live="shippingAddressId" @disabled(! $ships)>
                            <strong>{{ $address->recipient_name }}</strong><br>
                            <span class="small muted">
                                {{ $address->address_line1 }}, {{ $address->city }} {{ $address->postal_code }},
                                {{ \App\Support\CountryList::name($address->country_code) }}
                            </span>
                            @unless ($ships)<br><span class="issue">{{ __('We do not ship to this country yet.') }}</span>@endunless
                        </label>
                    @empty
                        <p class="muted">{{ __('You have no shipping address yet.') }}</p>
                    @endforelse

                    @error('shippingAddressId')<p class="error">{{ $message }}</p>@enderror
                    <a class="btn btn-outline btn-sm" href="{{ route('account.addresses', ['return' => 'checkout']) }}">{{ __('Add a new address') }}</a>
                </div>

                <div class="panel">
                    <h2>{{ __('Billing address') }}</h2>
                    <label><input type="checkbox" wire:model.live="billingSame"> {{ __('Same as shipping address') }}</label>

                    @if (! $billingSame)
                        <select class="input" style="margin-top:.6rem" wire:model="billingAddressId">
                            <option value="">{{ __('Select...') }}</option>
                            @foreach ($allAddresses as $address)
                                <option value="{{ $address->id }}">{{ $address->recipient_name }}, {{ $address->address_line1 }}, {{ \App\Support\CountryList::name($address->country_code) }}</option>
                            @endforeach
                        </select>
                        @error('billingAddressId')<p class="error">{{ $message }}</p>@enderror
                    @endif
                </div>

                <div class="panel">
                    <label class="label">{{ __('Order notes (optional)') }}</label>
                    <textarea class="input" wire:model="notes" maxlength="500"></textarea>
                </div>
            </div>

            <div class="panel">
                <h2>{{ __('Order summary') }}</h2>

                @foreach ($quote->lines as $line)
                    <div class="summary-row" wire:key="sum-{{ $line->item->id }}">
                        <span>{{ $line->variant?->product?->trans('name') }} <span class="small muted">({{ $line->variant?->packaging_size }} {{ $line->variant?->unit }}) &times; {{ $line->item->quantity }}</span></span>
                        <span>{{ $line->lineTotal?->format() }}</span>
                    </div>
                    @foreach ($line->issues as $issue)<div class="issue">{{ $issue }}</div>@endforeach
                @endforeach

                <div class="summary-row"><span>{{ __('Subtotal') }}</span><span>{{ $quote->subtotal->format() }}</span></div>
                <div class="summary-row">
                    <span>{{ __('Shipping') }}</span>
                    <span>
                        @if ($shippingQuote){{ $shippingQuote->amount->format() }}
                        @elseif ($selected)<span class="issue">{{ __('Not available in :currency', ['currency' => $quote->currency]) }}</span>
                        @else &mdash; @endif
                    </span>
                </div>
                @if ($shippingQuote && $shippingQuote->zone->delivery_days_min)
                    <p class="small muted">{{ __('Estimated delivery') }}: {{ $shippingQuote->zone->delivery_days_min }}&ndash;{{ $shippingQuote->zone->delivery_days_max ?? $shippingQuote->zone->delivery_days_min }} {{ __('days') }}</p>
                @endif

                <div class="summary-row summary-total"><span>{{ __('Total') }}</span><span>{{ $total?->format() ?? '—' }}</span></div>

                <button class="btn btn-primary" style="width:100%;margin-top:.8rem" wire:click="place" wire:loading.attr="disabled"
                        @disabled(! $quote->checkoutReady || ! $shippingQuote)>
                    {{ __('Place order') }}
                </button>
                @unless ($quote->checkoutReady)<p class="issue">{{ __('Some items in your cart need attention.') }} <a href="{{ route('cart') }}">{{ __('Review cart') }}</a></p>@endunless
            </div>
        </div>
    @endif
</div>
