<?php

namespace App\Support;

use App\Models\Ingredient;
use App\Models\Member;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class OrderVoidService
{
    /**
     * Void a paid order and reverse its side effects atomically.
     *
     * The caller is responsible for authorization (role, password, shift scope).
     *
     * @throws RuntimeException when the order is no longer voidable.
     */
    public function void(Order $order, User $actor, string $reason): Order
    {
        return DB::transaction(function () use ($order, $actor, $reason) {
            // Re-lock and re-check status to prevent race conditions / double void.
            $locked = Order::query()->lockForUpdate()->find($order->id);

            if (! $locked || $locked->status !== 'paid') {
                throw new RuntimeException('Transaksi sudah diproses atau tidak ditemukan.');
            }

            // 1. Reverse stock: return ingredients deducted for this order.
            $movements = StockMovement::query()
                ->where('type', 'out')
                ->where('note', 'Penjualan '.$locked->order_number)
                ->get();

            foreach ($movements as $movement) {
                Ingredient::whereKey($movement->ingredient_id)->increment('stock_qty', (float) $movement->qty);

                StockMovement::create([
                    'ingredient_id' => $movement->ingredient_id,
                    'user_id' => $actor->id,
                    'type' => 'in',
                    'qty' => (float) $movement->qty,
                    'note' => 'Void '.$locked->order_number,
                ]);
            }

            // 2. Reverse member loyalty (points and total spend).
            if ($locked->member_id) {
                $member = Member::find($locked->member_id);
                if ($member) {
                    $member->decrement('total_spent', (float) $locked->total);
                    $member->decrement('points', (int) floor((float) $locked->total / 10000));
                }
            }

            // 3. Mark the order void with full audit trail.
            $locked->update([
                'status' => 'void',
                'void_reason' => $reason,
                'voided_by' => $actor->id,
                'voided_at' => now(),
            ]);

            return $locked;
        });
    }
}
