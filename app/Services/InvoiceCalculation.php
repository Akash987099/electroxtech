<?php

namespace App\Services;

use App\Models\Tax;

class InvoiceCalculation
{
    public function calculate($items): array
    {
        $rates = Tax::query()->where('status', 1)->pluck('tax_value')
            ->filter(fn ($rate) => is_numeric($rate))
            ->map(fn ($rate) => (float) $rate)->all();

        $invoiceItems = $items->map(function ($item) use ($rates) {
            $qty = max(1, (int) $item->qty);
            $mrp = max(0, (float) ($item->product->ac_price ?? 0));
            $total = $item->final_price === null
                ? max(0, (float) $item->price - (float) ($item->discount ?? 0))
                : (float) $item->final_price;
            if ($mrp <= 0) {
                $mrp = max(0, (float) $item->price / $qty);
            }
            $tax = $item->product->tax ?? null;
            $rate = is_numeric($tax) && in_array((float) $tax, $rates, true) ? (float) $tax : 3.0;

            return (object) [
                'item' => $item,
                'qty' => $qty,
                'mrp' => $mrp,
                'discount' => max(0, round(($mrp * $qty) - $total, 2)),
                'gst_rate' => $rate,
                'gst_amount' => round($total * $rate / 100, 2),
                'total' => $total,
            ];
        });

        $gstTotal = $invoiceItems->sum('gst_amount');
        $total = $invoiceItems->sum('total');

        return [
            'items' => $invoiceItems,
            'summary' => [
                'mrp_total' => $invoiceItems->sum(fn ($item) => $item->mrp * $item->qty),
                'discount_total' => $invoiceItems->sum('discount'),
                'gst_total' => $gstTotal,
                'taxable_total' => $total - $gstTotal,
                'payable_total' => $total,
            ],
        ];
    }
}
