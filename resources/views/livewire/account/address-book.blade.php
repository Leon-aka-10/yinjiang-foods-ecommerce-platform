<div class="container">
    <div class="page-title"><h1>{{ __('Address book') }}</h1></div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif

    <div class="two-col">
        <div>
            @forelse ($addresses as $address)
                <div class="panel" wire:key="addr-{{ $address->id }}">
                    <span class="badge">{{ $address->type === 'shipping' ? __('Shipping address') : __('Billing address') }}</span>
                    @if ($address->is_default)<span class="badge badge-ok">{{ __('Default') }}</span>@endif
                    <p style="margin:.6rem 0 0">
                        <strong>{{ $address->recipient_name }}</strong>@if ($address->company), {{ $address->company }}@endif<br>
                        {{ $address->address_line1 }}@if ($address->address_line2), {{ $address->address_line2 }}@endif<br>
                        {{ $address->city }}@if ($address->state), {{ $address->state }}@endif {{ $address->postal_code }}<br>
                        {{ \App\Support\CountryList::name($address->country_code) }}
                        @if ($address->phone)<br>{{ $address->phone }}@endif
                    </p>
                    <div style="margin-top:.6rem;display:flex;gap:.5rem">
                        <button class="btn btn-outline btn-sm" wire:click="edit({{ $address->id }})">{{ __('Edit') }}</button>
                        <button class="btn btn-danger btn-sm" wire:click="delete({{ $address->id }})" wire:confirm="{{ __('Delete this address?') }}">{{ __('Delete') }}</button>
                    </div>
                </div>
            @empty
                <p class="muted">{{ __('No saved addresses yet.') }}</p>
            @endforelse
        </div>

        <form wire:submit="save" class="panel">
            <h2>{{ $editingId ? __('Edit address') : __('Add address') }}</h2>

            <label class="label">{{ __('Address type') }}</label>
            <select class="input" wire:model.live="type" @disabled($editingId)>
                <option value="shipping">{{ __('Shipping address') }}</option>
                <option value="billing">{{ __('Billing address') }}</option>
            </select>

            <label class="label" style="margin-top:.6rem">{{ __('Recipient name') }}</label>
            <input class="input" type="text" wire:model="recipient_name">
            @error('recipient_name')<p class="error">{{ $message }}</p>@enderror

            <label class="label" style="margin-top:.6rem">{{ __('Company') }}</label>
            <input class="input" type="text" wire:model="company">

            <label class="label" style="margin-top:.6rem">{{ __('Phone (with country code)') }}</label>
            <input class="input" type="text" wire:model="phone" placeholder="+65 6123 4567">
            @error('phone')<p class="error">{{ $message }}</p>@enderror

            <label class="label" style="margin-top:.6rem">{{ __('Country') }}</label>
            <select class="input" wire:model="country_code">
                <option value="">{{ __('Select...') }}</option>
                @foreach ($countries as $code => $name)<option value="{{ $code }}">{{ $name }}</option>@endforeach
            </select>
            @error('country_code')<p class="error">{{ $message }}</p>@enderror
            @if ($type === 'shipping' && $countries === [])<p class="small muted">{{ __('We are not shipping to any countries yet.') }}</p>@endif

            <label class="label" style="margin-top:.6rem">{{ __('State / Province') }}</label>
            <input class="input" type="text" wire:model="state">

            <label class="label" style="margin-top:.6rem">{{ __('City') }}</label>
            <input class="input" type="text" wire:model="city">
            @error('city')<p class="error">{{ $message }}</p>@enderror

            <label class="label" style="margin-top:.6rem">{{ __('Postal code') }}</label>
            <input class="input" type="text" wire:model="postal_code">

            <label class="label" style="margin-top:.6rem">{{ __('Address line 1') }}</label>
            <input class="input" type="text" wire:model="address_line1">
            @error('address_line1')<p class="error">{{ $message }}</p>@enderror

            <label class="label" style="margin-top:.6rem">{{ __('Address line 2') }}</label>
            <input class="input" type="text" wire:model="address_line2">

            <label style="display:block;margin-top:.7rem"><input type="checkbox" wire:model="is_default"> {{ __('Default address') }}</label>

            <div style="margin-top:.9rem;display:flex;gap:.6rem">
                <button class="btn btn-primary" type="submit">{{ __('Save address') }}</button>
                @if ($editingId)<button class="btn btn-outline" type="button" wire:click="cancel">{{ __('Cancel') }}</button>@endif
            </div>
        </form>
    </div>
</div>
