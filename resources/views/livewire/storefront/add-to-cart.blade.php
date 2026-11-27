<div>
    @if ($available < 1)
        <span class="badge badge-warn">{{ __('Out of stock') }}</span>
    @else
        <form wire:submit="add" style="display:flex;gap:.4rem;align-items:center">
            <input class="input qty" type="number" min="{{ $min }}"
                   max="{{ min($available, config('commerce.cart.max_line_quantity')) }}" wire:model="quantity">
            <button class="btn btn-primary btn-sm" type="submit">{{ __('Add to cart') }}</button>
        </form>
        @error('quantity')<p class="error">{{ $message }}</p>@enderror
        @if ($notice)<p class="small" style="color:var(--ok);margin:.25rem 0 0">{{ $notice }}</p>@endif
    @endif
</div>
