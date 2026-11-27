<?php

namespace App\Console\Commands;

use App\Domain\Cart\Models\Cart;
use App\Domain\Orders\Actions\PlaceRetailOrder;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Str;
use Throwable;

class DrillAttempt extends Command
{
    protected $signature = 'drill:attempt {userId}';

    protected $description = 'Internal: place one order for a drill customer (used by drill:oversell)';

    protected $hidden = true;

    public function handle(PlaceRetailOrder $action): int
    {
        if (! app()->environment('local')) {
            return self::FAILURE;
        }

        $user = User::findOrFail($this->argument('userId'));
        $cart = Cart::where('user_id', $user->id)->where('status', 'active')->firstOrFail();
        $address = $user->addresses()->firstOrFail();

        try {
            $action->handle($user, $cart, $address, $address, (string) Str::ulid());
            $this->line('RESULT:OK');
        } catch (Throwable $e) {
            $this->line('RESULT:FAIL:' . class_basename($e));
        }

        return self::SUCCESS;
    }
}
