<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;

class InventoryService
{
    public function lock(int $branch, int $product): object
    {
        return DB::table('branch_stocks')->where('branch_id', $branch)->where('product_id', $product)->lockForUpdate()->first() ?? abort(422, 'Saldo stok produk tidak ditemukan.');
    }

    public function move(int $branch, int $product, int $quantity, int $user, string $type, string $reference, ?string $reason = null, ?int $incomingCost = null, bool $allowNegative = false): object
    {
        $stock = $this->lock($branch, $product);
        $after = $stock->quantity + $quantity;
        abort_if(! $allowNegative && $after < 0, 422, 'Stok tidak cukup untuk produk #'.$product.'.');
        $cost = (int) $stock->average_cost;
        if ($quantity > 0 && $incomingCost !== null) {
            $cost = $stock->quantity > 0 ? (int) round(($stock->quantity * $cost + $quantity * $incomingCost) / ($stock->quantity + $quantity)) : $incomingCost;
        }
        DB::table('branch_stocks')->where('id', $stock->id)->update(['quantity' => $after, 'average_cost' => $cost]);
        DB::table('stock_movements')->insert(['branch_id' => $branch, 'product_id' => $product, 'user_id' => $user, 'type' => $type, 'quantity' => $quantity, 'before_qty' => $stock->quantity, 'after_qty' => $after, 'reference' => $reference, 'reason' => $reason, 'created_at' => now()]);

        return (object) ['before' => $stock->quantity, 'after' => $after, 'cost' => $cost];
    }
}
