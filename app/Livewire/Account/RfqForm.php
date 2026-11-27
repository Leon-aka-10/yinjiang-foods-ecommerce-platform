<?php

namespace App\Livewire\Account;

use App\Domain\Catalog\Models\Product;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Pricing\Services\CurrentCurrency;
use App\Domain\RFQ\Actions\SubmitRfq;
use App\Support\CountryList;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.store')]
class RfqForm extends Component
{
    /** One token per form: a double click or retry can only create one RFQ. */
    public string $token = '';

    public string $company_name = '';
    public string $contact_name = '';
    public string $contact_email = '';
    public string $contact_phone = '';
    public string $destination_country = '';
    public string $destination_port = '';
    public string $incoterm = '';
    public string $preferred_currency = 'USD';

    public string $ship_recipient = '';
    public string $ship_address_line1 = '';
    public string $ship_address_line2 = '';
    public string $ship_city = '';
    public string $ship_state = '';
    public string $ship_postal_code = '';

    public string $requirements = '';

    /** @var array<int, array{product_id: string, variant_id: string, quantity: string, requirements: string}> */
    public array $lines = [];

    public function mount(): void
    {
        $user = auth()->user();

        $this->token = (string) Str::ulid();
        $this->company_name = (string) $user->company_name;
        $this->contact_name = $user->name;
        $this->contact_email = $user->email;
        $this->contact_phone = (string) $user->phone;
        $this->ship_recipient = $this->company_name;
        $this->preferred_currency = CurrentCurrency::code();
        $this->lines = [$this->blankLine()];

        // /rfq/new?variant=123 pre-fills the first line.
        $variant = ProductVariant::with('product')->find((int) request()->query('variant'));

        if (SubmitRfq::isQuotable($variant)) {
            $this->lines[0] = [
                'product_id' => (string) $variant->product_id,
                'variant_id' => (string) $variant->id,
                'quantity' => (string) max(1, $variant->moq),
                'requirements' => '',
            ];
        }
    }

    public function addLine(): void
    {
        if (count($this->lines) < config('commerce.rfq.max_lines')) {
            $this->lines[] = $this->blankLine();
        }
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) > 1) {
            unset($this->lines[$index]);
            $this->lines = array_values($this->lines);
        }
    }

    /** Keep a line coherent when its product or packaging changes. */
    public function updatedLines($value, $key): void
    {
        [$index, $field] = array_pad(explode('.', (string) $key, 2), 2, null);

        if ($field === 'product_id') {
            $this->lines[$index]['variant_id'] = '';
            $this->lines[$index]['quantity'] = '';
        }

        if ($field === 'variant_id' && $value !== '' && ($this->lines[$index]['quantity'] ?? '') === '') {
            $variant = ProductVariant::find((int) $value);
            $this->lines[$index]['quantity'] = (string) max(1, (int) $variant?->moq);
        }
    }

    public function submit(SubmitRfq $action)
    {
        $data = $this->validate($this->rules());

        $data['ship_to'] = [
            'recipient_name' => $this->ship_recipient,
            'company' => $this->company_name,
            'phone' => $this->contact_phone,
            'country_code' => strtoupper($this->destination_country),
            'state' => $this->ship_state,
            'city' => $this->ship_city,
            'postal_code' => $this->ship_postal_code,
            'address_line1' => $this->ship_address_line1,
            'address_line2' => $this->ship_address_line2,
        ];

        // A ValidationException thrown by the action is shown against the matching field.
        $rfq = $action->handle(auth()->user(), $data, $this->token);

        session()->flash('status', __('Your quote request has been submitted.'));

        return $this->redirectRoute('account.rfqs.show', ['rfq' => $rfq]);
    }

    public function render()
    {
        $products = Product::active()
            ->whereIn('purchase_mode', ['wholesale', 'both', 'enquiry_only'])
            ->with(['translations', 'variants' => fn ($q) => $q->where('is_active', true)->orderBy('id')])
            ->get()
            ->sortBy(fn ($p) => $p->trans('name'))
            ->values();

        return view('livewire.account.rfq-form', [
            'products' => $products,
            'countries' => CountryList::all(),
        ])->title(__('New quote request'));
    }

    protected function rules(): array
    {
        return [
            'company_name' => ['required', 'string', 'max:255'],
            'contact_name' => ['required', 'string', 'max:255'],
            'contact_email' => ['required', 'email', 'max:255'],
            'contact_phone' => ['required', 'regex:/^\+?[0-9 ()\-]{6,20}$/'],
            'destination_country' => ['required', Rule::in(array_keys(CountryList::all()))],
            'destination_port' => ['nullable', 'string', 'max:120'],
            'incoterm' => ['nullable', Rule::in(config('commerce.rfq.incoterms'))],
            'preferred_currency' => ['required', Rule::in(array_keys(config('commerce.currencies')))],

            'ship_recipient' => ['required', 'string', 'max:255'],
            'ship_address_line1' => ['required', 'string', 'max:255'],
            'ship_address_line2' => ['nullable', 'string', 'max:255'],
            'ship_city' => ['required', 'string', 'max:255'],
            'ship_state' => ['nullable', 'string', 'max:255'],
            'ship_postal_code' => ['nullable', 'string', 'max:20'],

            'requirements' => ['nullable', 'string', 'max:5000'],

            'lines' => ['required', 'array', 'min:1', 'max:' . config('commerce.rfq.max_lines')],
            'lines.*.product_id' => ['required'],
            'lines.*.variant_id' => ['required', 'integer', 'distinct'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.requirements' => ['nullable', 'string', 'max:500'],
        ];
    }

    private function blankLine(): array
    {
        return ['product_id' => '', 'variant_id' => '', 'quantity' => '', 'requirements' => ''];
    }
}
