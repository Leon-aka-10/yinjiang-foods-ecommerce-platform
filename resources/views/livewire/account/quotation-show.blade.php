<div class="container">
    <div class="page-title">
        <h1>{{ __('Quotation') }} {{ $quotation->label() }}</h1>
        <div style="display:flex;gap:.6rem">
            <a class="btn btn-outline" href="{{ route('documents.quotations.pdf', $quotation) }}">{{ __('Download PDF') }}</a>
            <a class="btn btn-outline" href="{{ route('account.rfqs.show', $quotation->rfq) }}">{{ $quotation->rfq->reference }}</a>
        </div>
    </div>

    @if (session('status'))<div class="flash">{{ session('status') }}</div>@endif
    @error('response')<div class="flash" style="background:#fbeceb;color:var(--accent);border-color:#f0c9c5">{{ $message }}</div>@enderror

    <div class="panel">
        <span class="badge">{{ $quotation->status->label() }}</span>
        @if ($quotation->hasExpired() && $quotation->status === \App\Domain\Quotations\Enums\QuotationStatus::Sent)
            <span class="badge badge-warn">{{ __('This quotation has expired.') }}</span>
        @endif
        @if ($quotation->revision_notes)<p class="small muted" style="margin:.6rem 0 0">{{ $quotation->revision_notes }}</p>@endif
        @if ($quotation->order)
            <p style="margin:.8rem 0 0">
                {{ __('Order created') }}: <strong>{{ $quotation->order->reference }}</strong>
                <a class="btn btn-primary btn-sm" style="margin-left:.6rem" href="{{ route('account.orders.show', $quotation->order) }}">{{ __('View order') }}</a>
            </p>
        @endif
    </div>

    <div class="panel">
        <x-quotation-summary :quotation="$quotation" />
    </div>

    @can('respond', $quotation)
        <div class="panel">
            <h2>{{ __('Your response') }}</h2>

            <label style="display:block;margin-bottom:.6rem"><input type="checkbox" wire:model="acceptTerms"> {{ __('I accept the terms of this quotation') }}</label>
            @error('acceptTerms')<p class="error">{{ $message }}</p>@enderror
            <button class="btn btn-primary" wire:click="accept" wire:confirm="{{ __('Accept this quotation?') }}" wire:loading.attr="disabled">{{ __('Accept quotation') }}</button>

            <hr style="margin:1.2rem 0;border:0;border-top:1px solid var(--line)">

            <label class="label">{{ __('Describe the changes you need') }}</label>
            <textarea class="input" wire:model="responseNote" maxlength="2000"></textarea>
            @error('responseNote')<p class="error">{{ $message }}</p>@enderror
            <div style="margin-top:.6rem;display:flex;gap:.6rem">
                <button class="btn btn-outline" wire:click="requestChanges" wire:loading.attr="disabled">{{ __('Request changes') }}</button>
                <button class="btn btn-danger" wire:click="reject" wire:confirm="{{ __('Reject this quotation?') }}" wire:loading.attr="disabled">{{ __('Reject quotation') }}</button>
            </div>
        </div>
    @endcan
</div>
