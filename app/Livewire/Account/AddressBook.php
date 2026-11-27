<?php

namespace App\Livewire\Account;

use App\Domain\Shipping\Services\ShippingCalculator;
use App\Support\CountryList;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.store')]
class AddressBook extends Component
{
    #[Url(as: 'return')]
    public string $return = '';

    public ?int $editingId = null;
    public string $type = 'shipping';
    public string $recipient_name = '';
    public string $company = '';
    public string $phone = '';
    public string $country_code = '';
    public string $state = '';
    public string $city = '';
    public string $postal_code = '';
    public string $address_line1 = '';
    public string $address_line2 = '';
    public bool $is_default = false;

    public function edit(int $id): void
    {
        $address = auth()->user()->addresses()->findOrFail($id); // scoped to the owner

        $this->editingId = $address->id;
        $this->type = $address->type;
        $this->recipient_name = $address->recipient_name;
        $this->company = (string) $address->company;
        $this->phone = (string) $address->phone;
        $this->country_code = $address->country_code;
        $this->state = (string) $address->state;
        $this->city = $address->city;
        $this->postal_code = (string) $address->postal_code;
        $this->address_line1 = $address->address_line1;
        $this->address_line2 = (string) $address->address_line2;
        $this->is_default = $address->is_default;
    }

    public function cancel(): void
    {
        $this->reset([
            'editingId', 'type', 'recipient_name', 'company', 'phone', 'country_code', 'state',
            'city', 'postal_code', 'address_line1', 'address_line2', 'is_default',
        ]);
        $this->resetValidation();
    }

    public function save()
    {
        $user = auth()->user();

        $data = $this->validate([
            'type' => ['required', Rule::in(['shipping', 'billing'])],
            'recipient_name' => ['required', 'string', 'max:255'],
            'company' => ['nullable', 'string', 'max:255'],
            'phone' => ['nullable', 'regex:/^\+?[0-9 ()\-]{6,20}$/'],
            'country_code' => ['required', Rule::in(array_keys($this->countryOptions($this->type)))],
            'state' => ['nullable', 'string', 'max:255'],
            'city' => ['required', 'string', 'max:255'],
            'postal_code' => ['nullable', 'string', 'max:20'],
            'address_line1' => ['required', 'string', 'max:255'],
            'address_line2' => ['nullable', 'string', 'max:255'],
            'is_default' => ['boolean'],
        ], [
            'country_code.in' => __('We do not ship to this country yet.'),
        ]);

        DB::transaction(function () use ($user, $data) {
            $address = $this->editingId
                ? $user->addresses()->findOrFail($this->editingId)
                : $user->addresses()->make();

            $address->fill($data)->save();

            if ($address->is_default) {
                $user->addresses()->where('type', $address->type)->where('id', '!=', $address->id)->update(['is_default' => false]);
            } elseif (! $user->addresses()->where('type', $address->type)->where('is_default', true)->exists()) {
                $address->update(['is_default' => true]); // the first address of a type becomes its default
            }
        });

        session()->flash('status', __('Address saved.'));
        $returnToCheckout = $this->return === 'checkout';
        $this->cancel();

        if ($returnToCheckout) {
            return $this->redirectRoute('checkout');
        }
    }

    public function delete(int $id): void
    {
        auth()->user()->addresses()->findOrFail($id)->delete();
    }

    public function render()
    {
        return view('livewire.account.address-book', [
            'addresses' => auth()->user()->addresses()->orderBy('type')->orderByDesc('is_default')->get(),
            'countries' => $this->countryOptions($this->type),
        ])->title(__('Address book'));
    }

    /** Shipping addresses are limited to countries we ship to; billing addresses may be anywhere. */
    private function countryOptions(string $type): array
    {
        return $type === 'shipping'
            ? CountryList::options(app(ShippingCalculator::class)->shippableCountries())
            : CountryList::all();
    }
}
