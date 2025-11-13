<?php

namespace App\Services;

use App\Exceptions\InsufficientStockException;
use App\Models\AppSetting;
use App\Models\Product;
use App\Models\SupplierItem;
use App\Models\UnitConversion;
use Illuminate\Support\Collection;

class StockValidator
{
    /**
     * Cek apakah cart bisa di-checkout berdasarkan ketersediaan stok.
     *
     * @param array $cartItems  Format: [['product_id' => int, 'quantity' => int], ...]
     * @return array  ['ok' => bool, 'shortages' => [...]]
     */
    public function validateCart(array $cartItems): array
    {
        $strictMode = AppSetting::get('strict_stock_mode', true);

        // Kumpulkan total kebutuhan per supplier_item
        // Format: [supplier_item_id => total_qty_in_base_unit]
        $required = $this->aggregateRequirements($cartItems);

        if (empty($required)) {
            return ['ok' => true, 'shortages' => [], 'strict_mode' => $strictMode];
        }

        // Load supplier items + cek stok
        $itemIds = array_keys($required);
        $items = SupplierItem::whereIn('id', $itemIds)->get()->keyBy('id');
        $unitMap = UnitConversion::getMap();

        $shortages = [];
        foreach ($required as $itemId => $needed) {
            $item = $items[$itemId] ?? null;
            if (!$item) continue;

            // current_stock di unit master, perlu convert ke base_unit
            $unitInfo = $unitMap[$item->unit] ?? null;
            $availableInBase = $unitInfo
                ? $item->current_stock * (float) $unitInfo->factor
                : $item->current_stock;

            if ($needed > $availableInBase) {
                $shortages[] = [
                    'item_id'    => $item->id,
                    'item_name'  => $item->name,
                    'needed'     => $needed,
                    'available'  => $availableInBase,
                    'unit'       => $item->base_unit ?? $item->unit,
                    'shortfall'  => $needed - $availableInBase,
                ];
            }
        }

        return [
            'ok'           => empty($shortages),
            'shortages'    => $shortages,
            'strict_mode'  => $strictMode,
            'will_block'   => !empty($shortages) && $strictMode,
        ];
    }

    /**
     * Throw exception kalau strict mode dan ada shortage.
     */
    public function enforceCart(array $cartItems): void
    {
        $result = $this->validateCart($cartItems);

        if ($result['will_block']) {
            throw new InsufficientStockException(
                'Stok bahan tidak cukup untuk memproses pesanan ini.',
                $result['shortages']
            );
        }
    }

    /**
     * Aggregasi kebutuhan stok dari cart items.
     * Output: [supplier_item_id => total_qty_in_base_unit]
     */
    public function aggregateRequirements(array $cartItems): array
    {
        $required = [];
        $productIds = collect($cartItems)->pluck('product_id')->unique()->all();

        // Eager load
        $products = Product::with(['recipeItems.supplierItem'])
            ->whereIn('id', $productIds)
            ->get()
            ->keyBy('id');

        $unitMap = UnitConversion::getMap();

        foreach ($cartItems as $cart) {
            $product = $products[$cart['product_id']] ?? null;
            if (!$product) continue;

            $orderQty = (int) ($cart['quantity'] ?? 0);
            if ($orderQty <= 0) continue;

            foreach ($product->recipeItems as $recipe) {
                $supItem = $recipe->supplierItem;
                if (!$supItem) continue;

                // Hitung qty dalam base unit
                // Prioritas: pakai quantity_base kalau ada (cached)
                $qtyInBase = $recipe->quantity_base;

                // Fallback: convert real-time
                if ($qtyInBase === null || $qtyInBase == 0) {
                    $unitInput = $recipe->unit_input ?? $supItem->unit;
                    $unitInfo = $unitMap[$unitInput] ?? null;
                    $qtyInBase = $unitInfo
                        ? $recipe->quantity * (float) $unitInfo->factor
                        : $recipe->quantity;
                }

                $totalNeeded = $qtyInBase * $orderQty;
                $required[$supItem->id] = ($required[$supItem->id] ?? 0) + $totalNeeded;
            }
        }

        return $required;
    }

    /**
     * Cek apakah 1 produk (single) tersedia stoknya untuk qty tertentu.
     * Dipakai untuk indicator di menu customer.
     */
    public function isProductAvailable(Product $product, int $quantity = 1): bool
    {
        $result = $this->validateCart([[
            'product_id' => $product->id,
            'quantity'   => $quantity,
        ]]);
        return $result['ok'];
    }

    /**
     * Hitung berapa qty maksimal produk yang masih bisa dibuat dari stok.
     */
    public function getMaxAvailableQty(Product $product): ?int
    {
        if ($product->recipeItems->isEmpty()) return null; // tidak track stok

        $maxByItem = [];
        $unitMap = UnitConversion::getMap();

        foreach ($product->recipeItems as $recipe) {
            $supItem = $recipe->supplierItem;
            if (!$supItem) continue;

            $qtyInBase = $recipe->quantity_base ?? $recipe->quantity;
            if ($qtyInBase <= 0) continue;

            $unitInfo = $unitMap[$supItem->unit] ?? null;
            $availableInBase = $unitInfo
                ? $supItem->current_stock * (float) $unitInfo->factor
                : $supItem->current_stock;

            $max = (int) floor($availableInBase / $qtyInBase);
            $maxByItem[] = max(0, $max);
        }

        return empty($maxByItem) ? null : (int) min($maxByItem);
    }
}
