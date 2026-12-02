<?php

namespace App\Services;

use Illuminate\Validation\ValidationException;

/**
 * Menentukan alokasi pembayaran penjualan dalam satuan rupiah.
 * Nilai database transaksi disimpan sebagai integer dalam satuan 1/100 rupiah,
 * mengikuti konvensi model Sale yang sudah ada.
 */
class SalePaymentCalculator
{
    public function calculate(float $totalAmount, float $receivedAmount, string $paymentMethod): array
    {
        $totalCents = max(0, (int) round($totalAmount * 100));
        $receivedCents = max(0, (int) round($receivedAmount * 100));
        $isCash = strcasecmp(trim($paymentMethod), 'Cash') === 0;

        if (!$isCash && $receivedCents > $totalCents) {
            throw ValidationException::withMessages([
                'paid_amount' => 'Pembayaran non-tunai tidak boleh melebihi total transaksi.',
            ]);
        }

        $paidCents = min($receivedCents, $totalCents);
        $changeCents = $isCash ? max(0, $receivedCents - $totalCents) : 0;
        $dueCents = max(0, $totalCents - $paidCents);

        return [
            'total_cents' => $totalCents,
            'received_cents' => $receivedCents,
            'paid_cents' => $paidCents,
            'change_cents' => $changeCents,
            'due_cents' => $dueCents,
            'paid_amount' => $paidCents / 100,
            'change_amount' => $changeCents / 100,
            'due_amount' => $dueCents / 100,
            'payment_status' => $dueCents === 0
                ? 'Paid'
                : ($paidCents > 0 ? 'Partial' : 'Unpaid'),
        ];
    }
}
