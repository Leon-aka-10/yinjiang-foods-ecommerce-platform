<?php

namespace App\Domain\RFQ\Actions;

use App\Domain\Catalog\Enums\ProductStatus;
use App\Domain\Catalog\Enums\PurchaseMode;
use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\RFQ\Enums\RfqStatus;
use App\Domain\RFQ\Events\RfqSubmitted;
use App\Domain\RFQ\Models\Rfq;
use App\Models\User;
use App\Support\ReferenceGenerator;
use Illuminate\Database\UniqueConstraintViolationException;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class SubmitRfq
{
    /**
     * @param array $data company_name, contact_name, contact_email, contact_phone, destination_country,
     *                    destination_port, incoterm, preferred_currency, ship_to[], requirements,
     *                    lines: [[variant_id, quantity, requirements]]
     */
    public function handle(User $user, array $data, string $idempotencyKey): Rfq
    {
        if ($existing = $this->existing($user, $idempotencyKey)) {
            return $existing;
        }

        $variants = $this->assertRules($data);

        try {
            return DB::transaction(fn () => $this->create($user, $data, $variants, $idempotencyKey), attempts: 3);
        } catch (UniqueConstraintViolationException $e) {
            return $this->existing($user, $idempotencyKey) ?? throw $e;
        }
    }

    /** Products a customer may request a quotation for: everything except retail-only. */
    public static function isQuotable(?ProductVariant $variant): bool
    {
        return $variant
            && $variant->is_active
            && $variant->product
            && $variant->product->status === ProductStatus::Active
            && $variant->product->purchase_mode !== PurchaseMode::Retail;
    }

    private function existing(User $user, string $key): ?Rfq
    {
        return Rfq::where('idempotency_key', $key)->where('user_id', $user->id)->first();
    }

    /** @return \Illuminate\Support\Collection<int, ProductVariant> variants keyed by id */
    private function assertRules(array $data)
    {
        if (! array_key_exists($data['preferred_currency'], config('commerce.currencies'))) {
            throw ValidationException::withMessages(['preferred_currency' => __('Unsupported currency.')]);
        }

        $lines = $data['lines'] ?? [];

        if ($lines === [] || count($lines) > config('commerce.rfq.max_lines')) {
            throw ValidationException::withMessages(['lines' => __('Add between 1 and :max items.', ['max' => config('commerce.rfq.max_lines')])]);
        }

        $ids = collect($lines)->pluck('variant_id')->map(fn ($id) => (int) $id);

        if ($ids->unique()->count() !== $ids->count()) {
            throw ValidationException::withMessages(['lines' => __('Each product packaging can only be listed once.')]);
        }

        $variants = ProductVariant::with('product.translations')->whereIn('id', $ids)->get()->keyBy('id');

        foreach (array_values($lines) as $i => $line) {
            $variant = $variants->get((int) $line['variant_id']);

            if (! self::isQuotable($variant)) {
                throw ValidationException::withMessages(["lines.$i.variant_id" => __('This product cannot be requested for a quotation.')]);
            }

            if ((int) $line['quantity'] < max(1, $variant->moq)) {
                throw ValidationException::withMessages(["lines.$i.quantity" => __('Minimum order quantity is :count.', ['count' => max(1, $variant->moq)])]);
            }
        }

        return $variants;
    }

    private function create(User $user, array $data, $variants, string $key): Rfq
    {
        $rfq = Rfq::create([
            'reference' => ReferenceGenerator::make('RFQ', Rfq::class),
            'idempotency_key' => $key,
            'user_id' => $user->id,
            'status' => RfqStatus::Submitted,
            'company_name' => $data['company_name'],
            'contact_name' => $data['contact_name'],
            'contact_email' => $data['contact_email'],
            'contact_phone' => $data['contact_phone'],
            'destination_country' => strtoupper($data['destination_country']),
            'destination_port' => $data['destination_port'] ?: null,
            'incoterm' => $data['incoterm'] ?: null,
            'preferred_currency' => $data['preferred_currency'],
            'ship_to' => Arr::only($data['ship_to'], [
                'recipient_name', 'company', 'phone', 'country_code', 'state', 'city',
                'postal_code', 'address_line1', 'address_line2',
            ]),
            'requirements' => $data['requirements'] ?: null,
            'submitted_at' => now(),
        ]);

        foreach ($data['lines'] as $line) {
            $variant = $variants->get((int) $line['variant_id']);
            $product = $variant->product;

            $rfq->items()->create([
                'variant_id' => $variant->id,
                'sku_snapshot' => $variant->sku,
                'name_snapshot' => $product->translations->firstWhere('locale', 'en')?->name ?? $product->sku,
                'name_snapshot_zh' => $product->translations->firstWhere('locale', 'zh_CN')?->name,
                'packaging_snapshot' => trim($variant->packaging_size . ' ' . $variant->unit),
                'quantity' => (int) $line['quantity'],
                'requirements' => ($line['requirements'] ?? '') !== '' ? $line['requirements'] : null,
            ]);
        }

        $rfq->events()->create(['user_id' => $user->id, 'event_type' => 'submitted']);

        RfqSubmitted::dispatch($rfq);

        return $rfq;
    }
}
