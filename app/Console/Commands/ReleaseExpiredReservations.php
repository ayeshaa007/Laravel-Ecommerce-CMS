<?php

namespace App\Console\Commands;

use App\Models\Cart;
use App\Models\StockMovement;
use App\Services\StockService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

class ReleaseExpiredReservations extends Command
{
    protected $signature = 'stock:release-expired {--minutes=60}';

    protected $description = 'Return stock from cart reservations older than the given age (abandoned carts)';

    public function handle(): int
    {
        $cutoff = now()->subMinutes((int) $this->option('minutes'));

        $stale = Cart::with('product')
            ->where('updated_at', '<', $cutoff)
            ->get();

        if ($stale->isEmpty()) {
            $this->info('No expired reservations.');

            return self::SUCCESS;
        }

        $released = 0;

        foreach ($stale as $cart) {
            DB::transaction(function () use ($cart, &$released) {
                if ($cart->product) {
                    StockService::releaseReservation(
                        $cart->product,
                        $cart->quantity,
                        $cart
                    );
                }

                $cart->delete();
                $released += 1;
            });
        }

        $this->info("Released {$released} expired reservation(s).");

        return self::SUCCESS;
    }
}
