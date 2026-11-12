<?php

class OrderProcessor
{
    private const TAX_RATE          = 0.11;
    private const DISCOUNT_TIER_1   = 500_000;
    private const DISCOUNT_TIER_2   = 1_000_000;
    private const DISCOUNT_RATE_1   = 0.05;
    private const DISCOUNT_RATE_2   = 0.10;

    public function process(array $order): float
    {
        $subtotal = $this->calculateSubtotal($order['items']);
        $discount = $this->calculateDiscount($subtotal);
        $tax      = $this->calculateTax($subtotal - $discount);
        $total    = $this->calculateTotal($subtotal, $discount, $tax);

        $this->printReceipt($order['items'], $subtotal, $discount, $tax, $total);

        return $total;
    }

    private function calculateSubtotal(array $items): float
    {
        $subtotal = 0.0;
        foreach ($items as $item) {
            $subtotal += $item['price'] * $item['qty'];
        }
        return $subtotal;
    }

    private function calculateDiscount(float $subtotal): float
    {
        if ($subtotal > self::DISCOUNT_TIER_2) return $subtotal * self::DISCOUNT_RATE_2;
        if ($subtotal > self::DISCOUNT_TIER_1) return $subtotal * self::DISCOUNT_RATE_1;
        return 0.0;
    }

    private function calculateTax(float $amountAfterDiscount): float
    {
        return $amountAfterDiscount * self::TAX_RATE;
    }

    private function calculateTotal(float $subtotal, float $discount, float $tax): float
    {
        return $subtotal - $discount + $tax;
    }

    private function printReceipt(array $items, float $subtotal, float $discount, float $tax, float $total): void
    {
        echo "=== STRUK ===\n";
        foreach ($items as $item) {
            $lineTotal = $item['price'] * $item['qty'];
            echo "{$item['name']} x{$item['qty']} = {$lineTotal}\n";
        }
        echo "Subtotal: {$subtotal}\n";
        echo "Diskon: {$discount}\n";
        echo "Pajak: {$tax}\n";
        echo "Total: {$total}\n";
    }
}