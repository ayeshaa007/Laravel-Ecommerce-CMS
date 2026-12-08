<?php

namespace App\Services;

use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\Product;
use App\Models\User;
use App\Support\Rbac;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class StockService
{
    /**
     * Single source of truth for every stock change.
     * Must be called inside a transaction by callers.
     */
    public static function move(
        Product $product,
        int $delta,
        string $reason,
        ?string $note = null,
        $reference = null,
        ?User $actor = null
    ): StockMovement {
        if (!in_array($reason, StockMovement::REASONS, true)) {
            throw new \InvalidArgumentException("Unknown stock movement reason: {$reason}");
        }

        // Lock the row so concurrent carts cannot oversell the last units.
        $product = Product::whereKey($product->getKey())->lockForUpdate()->firstOrFail();

        $before = $product->quantity;
        $newQty = $before + $delta;

        if ($newQty < 0) {
            throw new \DomainException("Insufficient stock for {$product->name}.");
        }

        $product->quantity = $newQty;
        $product->save();

        $movement = StockMovement::create([
            'product_id'     => $product->id,
            'quantity_delta' => $delta,
            'quantity_after' => $newQty,
            'reason'         => $reason,
            'note'           => $note,
            'reference_id'   => $reference?->getKey(),
            'reference_type' => $reference ? $reference::class : null,
            'user_id'        => $actor?->id ?? auth()->id(),
        ]);

        // Alert only when stock CROSSES the threshold, not on every movement below it.
        if ($before > $product->low_stock_threshold && $newQty <= $product->low_stock_threshold) {
            self::alertLowStock($product);
        }

        return $movement;
    }

    /**
     * Reserve stock for a cart item (deducts immediately, logged as reservation).
     * Called on add-to-cart / increase-quantity.
     */
    public static function reserve(Product $product, int $qty = 1, $cart = null): void
    {
        self::move($product, -$qty, 'reservation', 'Reserved for cart', $cart);
    }

    /**
     * Release a reservation back to available stock.
     */
    public static function releaseReservation(Product $product, int $qty = 1, $cart = null): void
    {
        self::move($product, $qty, 'reservation_released', 'Reservation released', $cart);
    }

    /**
     * Convert cart reservations into a permanent deduction when an order is placed.
     * The stock was already deducted at reservation time, so the net effect is
     * zero — this logs the conversion so the ledger tells the full story:
     * reservation → order_placed, linked to the order.
     */
    public static function convertReservation($orderItem, $order): void
    {
        $product = $orderItem->product;

        if (!$product) {
            return;
        }

        StockMovement::create([
            'product_id'     => $product->id,
            'quantity_delta' => 0,
            'quantity_after' => $product->quantity,
            'reason'         => 'order_placed',
            'note'           => "Reservation converted to order #{$order->id}",
            'reference_id'   => $order->getKey(),
            'reference_type' => $order::class,
            'user_id'        => $order->user_id,
        ]);
    }

    /**
     * Restock when an order is cancelled: return every item's quantity
     * and log it against the order.
     */
    public static function restockCancelledOrder($order, ?User $actor = null): void
    {
        self::restockOrder($order, 'order_cancelled', "Order #{$order->id} cancelled", $actor);
    }

    /**
     * Return stock when an open order is archived. Delivered and cancelled
     * orders must not call this: their stock position is already final.
     */
    public static function restockArchivedOrder($order, ?User $actor = null): void
    {
        self::restockOrder($order, 'order_archived', "Order #{$order->id} archived", $actor);
    }

    private static function restockOrder($order, string $reason, string $note, ?User $actor = null): void
    {
        foreach ($order->orderItems as $item) {
            $product = Product::find($item->product_id);

            if ($product) {
                self::move($product, $item->quantity, $reason, $note, $order, $actor);
            }
        }
    }

    /**
     * Re-take stock when a cancelled order is reopened. Throws DomainException
     * (rolling back the caller's transaction) if any item is no longer available.
     */
    public static function redeductReopenedOrder($order, ?User $actor = null): void
    {
        foreach ($order->orderItems as $item) {
            $product = Product::find($item->product_id);

            if ($product) {
                self::move($product, -$item->quantity, 'order_placed', "Order #{$order->id} reopened", $order, $actor);
            }
        }
    }

    /** Admin manual adjustment (+/-) with reason note. */
    public static function adjust(Product $product, int $delta, string $note, ?User $actor = null): StockMovement
    {
        return DB::transaction(fn () => self::move($product, $delta, 'manual_adjustment', $note, null, $actor));
    }

    public static function isLow(Product $product): bool
    {
        return $product->quantity <= $product->low_stock_threshold;
    }

    /**
     * Email staff when a product crosses below its threshold. Sent after the
     * transaction commits, and a mail failure must never roll back or break
     * a customer's cart action.
     */
    protected static function alertLowStock(Product $product): void
    {
        $recipients = User::role([Rbac::SUPER_ADMIN, Rbac::CATALOG_MANAGER])
            ->pluck('email')
            ->unique()
            ->all();

        if (empty($recipients)) {
            return;
        }

        $body = "Low stock alert: {$product->name} is down to {$product->quantity} units (threshold {$product->low_stock_threshold}).";
        $subject = "[AYZORA] Low stock: {$product->name}";

        DB::afterCommit(function () use ($recipients, $body, $subject) {
            try {
                Mail::raw($body, fn ($message) => $message->to($recipients)->subject($subject));
            } catch (\Throwable $e) {
                report($e);
            }
        });
    }
}
