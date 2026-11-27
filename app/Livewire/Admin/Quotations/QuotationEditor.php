<?php

namespace App\Livewire\Admin\Quotations;

use App\Domain\Catalog\Enums\PriceType;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Quotations\Actions\SaveQuotationDraft;
use App\Domain\Quotations\Actions\SendQuotation;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Support\Money;
use App\Support\MoneyParser;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Throwable;

#[Layout('components.layouts.admin')]
class QuotationEditor extends Component
{
    public Quotation $quotation;

    public string $currency = 'USD';
    public string $valid_until = '';
    public string $incoterm = '';
    public string $payment_terms = '';
    public string $deposit_percent = '';
    public string $customer_notes = '';
    public string $internal_notes = '';
    public string $discount = '';
    public string $shipping = '';
    public string $tax = '';
    public string $newVariantId = '';

    /** @var array<int, array<string, mixed>> */
    public array $lines = [];

    public function mount(Quotation $quotation)
    {
        Gate::authorize('quotations.manage');

        if (! $quotation->isDraft()) {
            return $this->redirectRoute('admin.quotations.show', ['quotation' => $quotation]);
        }

        $this->quotation = $quotation->load('items');
        $this->currency = $quotation->currency;
        $this->valid_until = $quotation->valid_until?->toDateString() ?? '';
        $this->incoterm = (string) $quotation->incoterm;
        $this->payment_terms = (string) $quotation->payment_terms;
        $this->deposit_percent = (string) $quotation->deposit_percent;
        $this->customer_notes = (string) $quotation->customer_notes;
        $this->internal_notes = (string) $quotation->internal_notes;
        $this->discount = $this->plain($quotation->discount_minor);
        $this->shipping = $this->plain($quotation->shipping_minor);
        $this->tax = $this->plain($quotation->tax_minor);

        $this->lines = $quotation->items->map(fn ($item) => [
            'rfq_item_id' => $item->rfq_item_id,
            'variant_id' => $item->variant_id,
            'sku' => $item->sku_snapshot,
            'name' => $item->name_snapshot,
            'name_zh' => $item->name_snapshot_zh,
            'packaging' => $item->packaging_snapshot,
            'description' => (string) $item->description,
            'quantity' => (string) $item->quantity,
            'unit_price' => $item->unit_price_minor > 0 ? $this->plain($item->unit_price_minor) : '',
        ])->all();
    }

    public function addLine(): void
    {
        $variant = ProductVariant::with('product.translations')->find((int) $this->newVariantId);

        if (! $variant) {
            return;
        }

        $product = $variant->product;
        $price = $variant->priceFor($this->currency, PriceType::Wholesale);

        $this->lines[] = [
            'rfq_item_id' => null,
            'variant_id' => $variant->id,
            'sku' => $variant->sku,
            'name' => $product->translations->firstWhere('locale', 'en')?->name ?? $product->sku,
            'name_zh' => $product->translations->firstWhere('locale', 'zh_CN')?->name,
            'packaging' => trim($variant->packaging_size . ' ' . $variant->unit),
            'description' => '',
            'quantity' => (string) max(1, $variant->moq),
            'unit_price' => $price ? $price->toDecimalString() : '',
        ];

        $this->newVariantId = '';
    }

    public function removeLine(int $index): void
    {
        if (count($this->lines) > 1) {
            unset($this->lines[$index]);
            $this->lines = array_values($this->lines);
        }
    }

    public function save(SaveQuotationDraft $action): bool
    {
        Gate::authorize('quotations.manage');

        $this->resetErrorBag();
        $this->validate($this->rules());

        try {
            $this->quotation = $action->handle($this->quotation, $this->payload());
        } catch (QuotationException $e) {
            $this->addError('save', $e->getMessage());

            return false;
        }

        return true;
    }

    public function saveDraft(SaveQuotationDraft $action): void
    {
        if ($this->save($action)) {
            session()->flash('status', 'Draft saved.');
        }
    }

    public function send(SaveQuotationDraft $save, SendQuotation $sender)
    {
        Gate::authorize('quotations.manage');

        if (! $this->save($save)) {
            return;
        }

        try {
            $sender->handle($this->quotation, auth()->user());
        } catch (QuotationException $e) {
            $this->addError('save', $e->getMessage());

            return;
        }

        session()->flash('status', 'Quotation sent to the customer.');

        return $this->redirectRoute('admin.rfqs.show', ['rfq' => $this->quotation->rfq]);
    }

    public function render()
    {
        return view('livewire.admin.quotations.quotation-editor', [
            'variants' => ProductVariant::with('product.translations')
                ->where('is_active', true)
                ->whereHas('product', fn ($q) => $q->active())
                ->orderBy('sku')
                ->get(),
            'preview' => $this->preview(),
        ]);
    }

    protected function rules(): array
    {
        return [
            'currency' => ['required', Rule::in(array_keys(config('commerce.currencies')))],
            'valid_until' => ['nullable', 'date'],
            'incoterm' => ['nullable', Rule::in(config('commerce.rfq.incoterms'))],
            'payment_terms' => ['nullable', 'string', 'max:2000'],
            'deposit_percent' => ['nullable', 'integer', 'min:0', 'max:100'],
            'customer_notes' => ['nullable', 'string', 'max:5000'],
            'internal_notes' => ['nullable', 'string', 'max:5000'],
            'discount' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
            'shipping' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
            'tax' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
            'lines' => ['required', 'array', 'min:1'],
            'lines.*.quantity' => ['required', 'integer', 'min:1', 'max:10000000'],
            'lines.*.unit_price' => ['nullable', 'regex:/^\d+(\.\d+)?$/'],
            'lines.*.description' => ['nullable', 'string', 'max:500'],
        ];
    }

    protected function messages(): array
    {
        return ['*.regex' => 'Use digits and a "." decimal point, for example 12.50.'];
    }

    private function payload(): array
    {
        return [
            'currency' => $this->currency,
            'valid_until' => $this->valid_until,
            'incoterm' => $this->incoterm,
            'payment_terms' => $this->payment_terms,
            'deposit_percent' => $this->deposit_percent,
            'customer_notes' => $this->customer_notes,
            'internal_notes' => $this->internal_notes,
            'discount' => $this->discount,
            'shipping' => $this->shipping,
            'tax' => $this->tax,
            'lines' => $this->lines,
        ];
    }

    /** Live totals for the screen only; the saved numbers come from SaveQuotationDraft. */
    private function preview(): ?array
    {
        try {
            $subtotal = 0;

            foreach ($this->lines as $line) {
                $unit = blank($line['unit_price']) ? 0 : MoneyParser::toMinor($line['unit_price'], $this->currency);
                $subtotal += $unit * max(0, (int) $line['quantity']);
            }

            $discount = blank($this->discount) ? 0 : MoneyParser::toMinor($this->discount, $this->currency);
            $shipping = blank($this->shipping) ? 0 : MoneyParser::toMinor($this->shipping, $this->currency);
            $tax = blank($this->tax) ? 0 : MoneyParser::toMinor($this->tax, $this->currency);

            return [
                'subtotal' => Money::of($subtotal, $this->currency),
                'total' => Money::of(max(0, $subtotal - $discount + $shipping + $tax), $this->currency),
            ];
        } catch (Throwable) {
            return null;
        }
    }

    private function plain(int $minor): string
    {
        return $minor > 0 ? $this->quotation->money($minor)->toDecimalString() : '';
    }
}
