<?php

namespace App\Exceptions;

use Exception;

class InsufficientStockException extends Exception
{
    public array $shortages = [];

    public function __construct(string $message, array $shortages = [])
    {
        parent::__construct($message);
        $this->shortages = $shortages;
    }

    /**
     * Format shortages jadi list message.
     */
    public function getDetailedMessage(): string
    {
        if (empty($this->shortages)) return $this->getMessage();

        $lines = ["Stok bahan tidak cukup untuk pesanan ini:"];
        foreach ($this->shortages as $s) {
            $lines[] = sprintf(
                "• %s — butuh %s %s, tersedia %s %s",
                $s['item_name'],
                number_format($s['needed'], 2),
                $s['unit'],
                number_format($s['available'], 2),
                $s['unit']
            );
        }
        return implode("\n", $lines);
    }
}
