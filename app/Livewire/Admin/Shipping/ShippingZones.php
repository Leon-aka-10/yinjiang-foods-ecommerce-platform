<?php

namespace App\Livewire\Admin\Shipping;

use App\Domain\Shipping\Models\ShippingZone;
use App\Domain\Shipping\Models\ShippingZoneCountry;
use App\Support\MoneyParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Symfony\Component\Intl\Countries;

#[Layout('components.layouts.admin')]
class ShippingZones extends Component
{
    public ?int $editingId = null;
    public string $name = '';
    public string $days_min = '';
    public string $days_max = '';
    public bool $is_active = true;
    public string $countries = '';

    /** @var array<string,string> currency => decimal string */
    public array $rates = [];

    public function mount(): void
    {
        Gate::authorize('shipments.manage');

        $this->rates = $this->blankRates();
    }

    public function edit(int $id): void
    {
        Gate::authorize('shipments.manage');

        $zone = ShippingZone::with(['countries', 'rates'])->findOrFail($id);

        $this->editingId = $zone->id;
        $this->name = $zone->name;
        $this->days_min = (string) $zone->delivery_days_min;
        $this->days_max = (string) $zone->delivery_days_max;
        $this->is_active = $zone->is_active;
        $this->countries = $zone->countries->pluck('country_code')->sort()->implode(', ');
        $this->rates = $this->blankRates();

        foreach ($zone->rates as $rate) {
            $this->rates[$rate->currency] = \App\Support\Money::of($rate->amount_minor, $rate->currency)->toDecimalString();
        }
    }

    public function cancel(): void
    {
        $this->reset(['editingId', 'name', 'days_min', 'days_max', 'is_active', 'countries']);
        $this->rates = $this->blankRates();
        $this->resetValidation();
    }

    public function save(): void
    {
        Gate::authorize('shipments.manage');

        $this->validate([
            'name' => ['required', 'string', 'max:120'],
            'days_min' => ['nullable', 'integer', 'min:0', 'max:365'],
            'days_max' => ['nullable', 'integer', 'min:0', 'max:365'],
            'countries' => ['required', 'string'],
            'rates.*' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
        ], ['rates.*.regex' => 'Use digits and a "." decimal point, for example 8.50.']);

        if ($this->days_min !== '' && $this->days_max !== '' && (int) $this->days_max < (int) $this->days_min) {
            $this->addError('days_max', 'Maximum days cannot be lower than minimum days.');

            return;
        }

        $codes = collect(preg_split('/[\s,;]+/', strtoupper($this->countries), -1, PREG_SPLIT_NO_EMPTY))->unique()->values();

        foreach ($codes as $code) {
            if (! Countries::exists($code)) {
                $this->addError('countries', "Unknown country code: $code");

                return;
            }
        }

        $conflicts = ShippingZoneCountry::whereIn('country_code', $codes)
            ->when($this->editingId, fn ($q) => $q->where('shipping_zone_id', '!=', $this->editingId))
            ->pluck('country_code');

        if ($conflicts->isNotEmpty()) {
            $this->addError('countries', 'Already assigned to another zone: ' . $conflicts->implode(', '));

            return;
        }

        DB::transaction(function () use ($codes) {
            $attributes = [
                'name' => $this->name,
                'delivery_days_min' => $this->days_min !== '' ? (int) $this->days_min : null,
                'delivery_days_max' => $this->days_max !== '' ? (int) $this->days_max : null,
                'is_active' => $this->is_active,
            ];

            $zone = $this->editingId
                ? tap(ShippingZone::findOrFail($this->editingId))->update($attributes)
                : ShippingZone::create($attributes);

            $zone->countries()->whereNotIn('country_code', $codes)->delete();

            foreach ($codes as $code) {
                $zone->countries()->firstOrCreate(['country_code' => $code]);
            }

            foreach ($this->rates as $currency => $raw) {
                if (trim($raw) === '') {
                    $zone->rates()->where('currency', $currency)->delete();
                } else {
                    $zone->rates()->updateOrCreate(
                        ['currency' => $currency],
                        ['amount_minor' => MoneyParser::toMinor($raw, $currency)],
                    );
                }
            }
        });

        session()->flash('status', 'Shipping zone saved.');
        $this->cancel();
    }

    public function delete(int $id): void
    {
        Gate::authorize('shipments.manage');

        ShippingZone::findOrFail($id)->delete();
        session()->flash('status', 'Shipping zone deleted.');
    }

    public function render()
    {
        return view('livewire.admin.shipping.shipping-zones', [
            'zones' => ShippingZone::with(['countries', 'rates'])->orderBy('name')->get(),
        ]);
    }

    private function blankRates(): array
    {
        return collect(array_keys(config('commerce.currencies')))->mapWithKeys(fn ($c) => [$c => ''])->all();
    }
}
