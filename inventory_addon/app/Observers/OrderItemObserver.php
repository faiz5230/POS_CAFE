<?php

namespace App\Observers;

use App\Models\OrderItem;
use App\Models\StockMovement;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-deduct stok bahan saat order item dibuat.
 *
 * Cara kerja:
 *  - Saat OrderItem created → cek apakah produk punya recipe
 *  - Kalau punya → deduct stok ingredient sesuai resep × qty order
 *  - Kalau tidak punya recipe → tidak ada deduct (produk tidak track stok)
 */
class OrderItemObserver
{
    public function created(OrderItem $orderItem): void
    {
        $this->deductStock($orderItem);
    }

    /**
     * Deduct stok ingredient berdasarkan recipe.
     */
    private function deductStock(OrderItem $orderItem): void
    {
        $product = $orderItem->product;
        if (!$product) return;

        $recipeItems = $product->recipeItems ?? collect();
        if ($recipeItems->isEmpty()) {
            // Produk tidak punya recipe → skip auto-deduct
            return;
        }

        DB::transaction(function () use ($orderItem, $recipeItems) {
            foreach ($recipeItems as $recipe) {
                $supItem = $recipe->supplierItem;
                if (!$supItem) continue;

                // Total qty yang harus di-deduct
                $deductQty = $recipe->quantity * $orderItem->quantity;

                try {
                    $supItem->adjustStock(
                        -$deductQty,
                        StockMovement::TYPE_USAGE,
                        'order_item',
                        $orderItem->id,
                        $supItem->avg_price,
                        "Auto-deduct dari Order #{$orderItem->order_id}: " .
                        "{$orderItem->quantity} x {$orderItem->product->name}"
                    );
                } catch (\Exception $e) {
                    Log::warning("Auto-deduct stock failed: " . $e->getMessage(), [
                        'order_item_id' => $orderItem->id,
                        'supplier_item_id' => $supItem->id,
                    ]);
                }
            }
        });
    }
}
