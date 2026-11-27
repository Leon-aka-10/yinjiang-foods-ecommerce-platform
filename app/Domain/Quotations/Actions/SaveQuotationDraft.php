<?php

namespace App\Domain\Quotations\Actions;

use App\Domain\Quotations\Enums\QuotationStatus;
use App\Domain\Quotations\Exceptions\QuotationException;
use App\Domain\Quotations\Models\Quotation;
use App\Domain\Quotations\Services\QuotationLocks;
use App\Support\MoneyParser;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use InvalidArgumentException;

class SaveQuotationDraft
{
    /**
     * @param array $data currency, valid_until, incoterm, payment_terms, deposit_percent, customer_notes,
     *                    internal_notes, discount, shipping, tax (decimal strings),
     *                    lines: [[rfq_item_id, variant_id, sku, name, name_zh, packaging, description, quantity, unit_price]]
     */
    public function handle(Quotation $quotation, array $data): Quotation
    {
        return DB::transaction(function () use ($quotation, $data) {
            [, $locked] = QuotationLocks::forQuotation($quotation->id);

            if ($locked->status !== QuotationStatus::Draft) {
                throw new QuotationException('Only a draft quotation can be edited.');
            }

            $currency = strtoupper($data['currency']);

            if (! array_key_exists($currency, config('commerce.currencies'))) {
                throw new QuotationException('Unsupported currency.');
            }

            $lines = [];
            $subtotal = 0;

            foreach (array_values($data['lines']) as $i => $line) {
                $unit = $this->money($line['unit_price'] ?? '', $currency, "lines.$i.unit_price");
                $quantity = (int) $line['quantity'];

                if ($quantity < 1) {
                    throw ValidationException::withMessages(["lines.$i.quantity" => 'Quantity must be at least 1.']);
                }

                $lines[] = [
                    'rfq_item_id' => $line['rfq_item_id'] ?? null,
                    'variant_id' => $line['variant_id'] ?? null,
                    'sku_snapshot' => $line['sku'],
                    'name_snapshot' => $line['name'],
                    'name_snapshot_zh' => $line['name_zh'] ?? null,
                    'packaging_snapshot' => $line['packaging'],
                    'description' => ($line['description'] ?? '') !== '' ? $line['description'] : null,
                    'quantity' => $quantity,
                    'unit_price_minor' => $unit,
                    'line_total_minor' => $unit * $quantity,
                ];

                $subtotal += $unit * $quantity;
            }

            if ($lines === []) {
                throw ValidationException::withMessages(['lines' => 'A quotation needs at least one item.']);
            }

            $discount = $this->money($data['discount'] ?? '', $currency, 'discount');
            $shipping = $this->money($data['shipping'] ?? '', $currency, 'shipping');
            $tax = $this->money($data['tax'] ?? '', $currency, 'tax');
            $total = $subtotal - $discount + $shipping + $tax;

            if ($total < 0) {
                throw ValidationException::withMessages(['discount' => 'The discount cannot be larger than the order value.']);
            }

            $locked->update([
                'currency' => $currency,
                'currency_precision' => config("commerce.currencies.$currency"),
                'valid_until' => filled($data['valid_until'] ?? null) ? $data['valid_until'] : null,
                'incoterm' => filled($data['incoterm'] ?? null) ? $data['incoterm'] : null,
                'payment_terms' => filled($data['payment_terms'] ?? null) ? $data['payment_terms'] : null,
                'deposit_percent' => filled($data['deposit_percent'] ?? null) ? (int) $data['deposit_percent'] : null,
                'customer_notes' => filled($data['customer_notes'] ?? null) ? $data['customer_notes'] : null,
                'internal_notes' => filled($data['internal_notes'] ?? null) ? $data['internal_notes'] : null,
                'subtotal_minor' => $subtotal,
                'discount_minor' => $discount,
                'shipping_minor' => $shipping,
                'tax_minor' => $tax,
                'total_minor' => $total,
            ]);

            $locked->items()->delete();

            foreach ($lines as $line) {
                $locked->items()->create($line);
            }

            return $locked->refresh();
        });
    }

    private function money(?string $raw, string $currency, string $field): int
    {
        if (blank($raw)) {
            return 0;
        }

        try {
            return MoneyParser::toMinor(trim($raw), $currency);
        } catch (InvalidArgumentException $e) {
            throw ValidationException::withMessages([$field => $e->getMessage()]);
        }
    }
}
