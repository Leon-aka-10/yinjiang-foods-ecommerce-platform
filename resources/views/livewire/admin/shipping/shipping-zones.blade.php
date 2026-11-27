<div>
    <div class="page-title"><h1>Shipping zones</h1></div>
    <p class="muted small">Customers can only choose a shipping country that belongs to an active zone. A zone needs a rate in every currency you want to sell in; with no rate in a currency, checkout in that currency is blocked for the zone.</p>

    <form wire:submit="save" class="panel">
        <h2>{{ $editingId ? 'Edit zone' : 'New zone' }}</h2>
        <div class="field-grid">
            <div>
                <label class="label">Zone name</label>
                <input class="input" type="text" wire:model="name">
                @error('name')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Delivery days (min)</label>
                <input class="input" type="text" inputmode="numeric" wire:model="days_min">
                @error('days_min')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Delivery days (max)</label>
                <input class="input" type="text" inputmode="numeric" wire:model="days_max">
                @error('days_max')<p class="error">{{ $message }}</p>@enderror
            </div>
            <div>
                <label class="label">Active</label>
                <label><input type="checkbox" wire:model="is_active"> Zone is shippable</label>
            </div>
        </div>

        <label class="label" style="margin-top:.8rem">Countries (ISO codes, comma or space separated)</label>
        <textarea class="input" wire:model="countries" placeholder="SG, MY, TH, VN"></textarea>
        @error('countries')<p class="error">{{ $message }}</p>@enderror

        <div class="price-grid">
            @foreach (array_keys(config('commerce.currencies')) as $currency)
                <div>
                    <label class="label">Flat rate {{ $currency }}</label>
                    <input class="input" type="text" inputmode="decimal" placeholder="0.00" wire:model="rates.{{ $currency }}">
                    @error("rates.$currency")<p class="error">{{ $message }}</p>@enderror
                </div>
            @endforeach
        </div>

        <div style="margin-top:.9rem;display:flex;gap:.6rem">
            <button class="btn btn-primary" type="submit">Save zone</button>
            @if ($editingId)<button class="btn btn-outline" type="button" wire:click="cancel">Cancel</button>@endif
        </div>
    </form>

    <div class="table-wrap">
        <table class="table">
            <thead><tr><th>Zone</th><th>Countries</th><th>Rates</th><th>Days</th><th>Status</th><th></th></tr></thead>
            <tbody>
                @forelse ($zones as $zone)
                    <tr wire:key="z-{{ $zone->id }}">
                        <td>{{ $zone->name }}</td>
                        <td>{{ $zone->countries->pluck('country_code')->sort()->implode(', ') }}</td>
                        <td>
                            @foreach ($zone->rates as $rate)
                                {{ $rate->currency }} {{ \App\Support\Money::of($rate->amount_minor, $rate->currency)->toDecimalString() }}@if (! $loop->last), @endif
                            @endforeach
                        </td>
                        <td>{{ $zone->delivery_days_min }}{{ $zone->delivery_days_max ? '-' . $zone->delivery_days_max : '' }}</td>
                        <td>{{ $zone->is_active ? 'active' : 'inactive' }}</td>
                        <td style="white-space:nowrap">
                            <button class="btn btn-outline btn-sm" wire:click="edit({{ $zone->id }})">Edit</button>
                            <button class="btn btn-danger btn-sm" wire:click="delete({{ $zone->id }})" wire:confirm="Delete this zone?">Delete</button>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="muted">No zones yet. Until you add one, no country is shippable and checkout cannot complete.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
