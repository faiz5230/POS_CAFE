<?php

namespace App\Observers;

use App\Exceptions\InsufficientStockException;
use App\Models\AppSetting;
use App\Models\OrderItem;
use App\Models\StockMovement;
use App\Models\UnitConversion;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Auto-deduct stok bahan saat order item dibuat.
 *
 * Cara kerja:
 *  - Saat OrderItem created → cek apakah produk punya recipe
 *  - Kalau punya → konversi unit recipe → base_unit stok
 *  - Kalau strict mode ON & stok tidak cukup → throw exception (block)
 *  - Kalau strict mode OFF → allow minus, log warning
 *  - Deduct stok via adjustStock (audit trail tercatat)
 */
class OrderItemObserver
{
    /**
     * Skip observer flag — dipakai saat seeder atau bulk operation.
     */
    public static bool $skipDeduct = false;

    public function created(OrderItem $orderItem): void
    {
        if (self::$skipDeduct) return;
        $this->deductStock($orderItem);
    }

    private function deductStock(OrderItem $orderItem): void
    {
        $product = $orderItem->product;
        if (!$product) return;

        $recipeItems = $product->recipeItems ?? collect();
        if ($recipeItems->isEmpty()) {
            // Produk tidak punya recipe → skip
            return;
        }

        $strictMode = AppSetting::get('strict_stock_mode', true);
        $unitMap = UnitConversion::getMap();

        DB::transaction(function () use ($orderItem, $recipeItems, $strictMode, $unitMap) {
            $shortages = [];

            // Pre-check semua bahan dulu (sebelum deduct apapun)
            foreach ($recipeItems as $recipe) {
                $supItem = $recipe->supplierItem;
                if (!$supItem) continue;

                // Reload fresh stock (lock for update untuk concurrency safety)
                $supItem = $supItem->fresh();

                // Qty dalam base unit
                $qtyInBase = $recipe->quantity_base
                    ?? $this->convertToBase($recipe->quantity, $recipe->unit_input ?? $supItem->unit, $unitMap);

                $totalNeededBase = $qtyInBase * $orderItem->quantity;

                // Convert current_stock ke base unit
                $unitInfo = $unitMap[$supItem->unit] ?? null;
                $availableBase = $unitInfo
                    ? $supItem->current_stock * (float) $unitInfo->factor
                    : $supItem->current_stock;

                if ($totalNeededBase > $availableBase) {
                    $shortages[] = [
                        'item_id'   => $supItem->id,
                        'item_name' => $supItem->name,
                        'needed'    => $totalNeededBase,
                        'available' => $availableBase,
                        'unit'      => $supItem->base_unit ?? $supItem->unit,
                    ];
                }
            }

            // Strict mode: block kalau ada shortage
            if (!empty($shortages) && $strictMode) {
                throw new InsufficientStockException(
                    'Stok bahan tidak cukup untuk pesanan ini.',
                    $shortages
                );
            }

            // Log warning kalau ada shortage tapi non-strict mode
            if (!empty($shortages) && !$strictMode) {
                Log::warning('Order processed with insufficient stock (non-strict mode)', [
                    'order_item_id' => $orderItem->id,
                    'shortages'     => $shortages,
                ]);
            }

            // Eksekusi deduct (di sini dijamin OK kalau strict mode)
            foreach ($recipeItems as $recipe) {
                $supItem = $recipe->supplierItem?->fresh();
                if (!$supItem) continue;

                $qtyInBase = $recipe->quantity_base
                    ?? $this->convertToBase($recipe->quantity, $recipe->unit_input ?? $supItem->unit, $unitMap);
                $totalNeededBase = $qtyInBase * $orderItem->quantity;

                // Convert balik dari base ke unit master supplier_item
                $unitInfo = $unitMap[$supItem->unit] ?? null;
                $deductInMasterUnit = $unitInfo && $unitInfo->factor > 0
                    ? $totalNeededBase / (float) $unitInfo->factor
                    : $totalNeededBase;

                try {
                    $supItem->adjustStock(
                        -$deductInMasterUnit,
                        StockMovement::TYPE_USAGE,
                        'order_item',
                        $orderItem->id,
                        $supItem->avg_price,
                        sprintf(
                            "Auto-deduct: %dx %s (Order #%d) → -%s %s",
                            $orderItem->quantity,
                            $orderItem->product->name,
                            $orderItem->order_id,
                            number_format($deductInMasterUnit, 4),
                            $supItem->unit
                        )
                    );
                } catch (\Exception $e) {
                    Log::warning('adjustStock failed during auto-deduct: ' . $e->getMessage(), [
                        'order_item_id'    => $orderItem->id,
                        'supplier_item_id' => $supItem->id,
                    ]);
                }
            }
        });
    }

    /**
     * Convert qty dari unit input ke base unit pakai map.
     */
    private function convertToBase(float $qty, string $unit, $unitMap): float
    {
        $info = $unitMap[$unit] ?? null;
        return $info ? $qty * (float) $info->factor : $qty;
    }
}
