<?php

namespace App\Console\Commands;

use App\Domain\Catalog\Models\ProductVariant;
use App\Domain\Inventory\Models\Inventory;
use App\Domain\Inventory\Models\InventoryMovement;
use App\Domain\Orders\Models\Order;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Process\Pool;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Process;
use Illuminate\Support\Str;

class OversellDrill extends Command
{
    protected $signature = 'drill:oversell {variantSku} {--stock=10} {--attempts=20}';

    protected $description = 'Prove concurrent checkouts cannot oversell stock (local environment only, needs MySQL)';

    public function handle(): int
    {
        if (! app()->environment('local')) {
            $this->error('This drill only runs in the local environment.');

            return self::FAILURE;
        }

        if (DB::getDriverName() !== 'mysql') {
            $this->error('Run this against MySQL: SQLite cannot demonstrate row-level locking.');

            return self::FAILURE;
        }

        $stock = (int) $this->option('stock');
        $attempts = (int) $this->option('attempts');

        $variant = ProductVariant::where('sku', $this->argument('variantSku'))->firstOrFail();
        $inventory = Inventory::where('variant_id', $variant->id)->orderBy('warehouse_id')->firstOrFail();
        $original = $inventory->only(['quantity_on_hand', 'quantity_reserved']);

        $inventory->update(['quantity_on_hand' => $stock, 'quantity_reserved' => 0]);
        $this->info("Variant {$variant->sku}: stock set to {$stock}; {$attempts} customers will check out at once.");

        $userIds = [];

        try {
            for ($i = 1; $i <= $attempts; $i++) {
                $user = User::create([
                    'name' => "Drill $i",
                    'email' => 'drill-' . Str::lower(Str::random(10)) . '@example.test',
                    'password' => Str::random(32),
                    'account_type' => 'retail',
                    'status' => 'active',
                ]);
                $user->forceFill(['email_verified_at' => now()])->save();
                $userIds[] = $user->id;

                $user->addresses()->create([
                    'type' => 'shipping', 'recipient_name' => "Drill $i", 'country_code' => 'SG', 'city' => 'Singapore',
                    'address_line1' => '1 Test Street', 'is_default' => true,
                ]);
                $user->carts()->create(['status' => 'active'])->items()->create(['variant_id' => $variant->id, 'quantity' => 1]);
            }

            $results = Process::pool(function (Pool $pool) use ($userIds) {
                foreach ($userIds as $id) {
                    $pool->path(base_path())->timeout(120)->command(['php', 'artisan', 'drill:attempt', (string) $id]);
                }
            })->start()->wait();

            $outputs = $results->collect()->map(fn ($r) => trim($r->output()));
            $ok = $outputs->filter(fn ($o) => str_contains($o, 'RESULT:OK'))->count();
            $failures = $outputs->filter(fn ($o) => str_contains($o, 'RESULT:FAIL'))->groupBy(fn ($o) => $o)->map->count();

            $inventory->refresh();
            $orders = Order::whereIn('user_id', $userIds)->count();
            $expected = min($stock, $attempts);

            $this->table(['Metric', 'Value'], [
                ['Orders created', $orders],
                ['Successful attempts', $ok],
                ['Reserved quantity', $inventory->quantity_reserved],
                ['On hand', $inventory->quantity_on_hand],
                ['Expected successes', $expected],
            ]);

            foreach ($failures as $label => $count) {
                $this->line("  $label x$count");
            }

            $pass = $orders === $expected && $ok === $expected
                && $inventory->quantity_reserved === $expected
                && $inventory->quantity_reserved <= $inventory->quantity_on_hand;

            $pass ? $this->info('PASS: no oversell.') : $this->error('FAIL: stock accounting is wrong.');

            return $pass ? self::SUCCESS : self::FAILURE;
        } finally {
            $this->cleanup($userIds, $inventory, $original);
        }
    }

    private function cleanup(array $userIds, Inventory $inventory, array $original): void
    {
        $orderIds = Order::withTrashed()->whereIn('user_id', $userIds)->pluck('id');

        InventoryMovement::where('reference_type', (new Order)->getMorphClass())->whereIn('reference_id', $orderIds)->delete();
        Order::withTrashed()->whereIn('id', $orderIds)->forceDelete();
        User::withTrashed()->whereIn('id', $userIds)->forceDelete(); // carts and addresses cascade

        $inventory->update($original);
        $this->line('Drill data removed and original stock restored.');
    }
}
