<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Validation\ValidationException;

class PaymentBalanceService
{
    public function create(Model $transaction, string $relation, array $data): void
    {
        $this->assertOpen($transaction);

        $amount = (float) $data['amount'];
        $due = (float) $transaction->due_amount;

        if ($amount <= 0 || $amount > $due) {
            throw ValidationException::withMessages([
                'amount' => 'Pembayaran harus lebih dari nol dan tidak boleh melebihi sisa tagihan.',
            ]);
        }

        $transaction->{$relation}()->create($data);

        $this->sync($transaction, $relation);
    }

    public function update(
        Model $transaction,
        string $relation,
        Model $payment,
        array $data
    ): void {
        $this->assertOpen($transaction);

        $amount = (float) $data['amount'];
        $maximum = (float) $transaction->due_amount + (float) $payment->amount;

        if ($amount <= 0 || $amount > $maximum) {
            throw ValidationException::withMessages([
                'amount' => 'Jumlah pembayaran tidak valid atau melebihi sisa tagihan.',
            ]);
        }

        $payment->update($data);

        $this->sync($transaction, $relation);
    }

    public function delete(
        Model $transaction,
        string $relation,
        Model $payment
    ): void {
        $this->assertOpen($transaction);

        $payment->delete();

        $this->sync($transaction, $relation);
    }

    private function assertOpen(Model $transaction): void
    {
        if (($transaction->status ?? null) === 'Cancelled') {
            throw ValidationException::withMessages([
                'transaction' => 'Transaksi yang sudah dibatalkan (Void) tidak dapat diubah pembayarannya.',
            ]);
        }
    }

    private function sync(Model $transaction, string $relation): void
    {
        $totalCents = (int) $transaction->getRawOriginal('total_amount');
        $paidCents = (int) $transaction->{$relation}()->sum('amount');

        if ($paidCents > $totalCents) {
            throw ValidationException::withMessages([
                'amount' => 'Total pembayaran melebihi total transaksi.',
            ]);
        }

        $dueCents = $totalCents - $paidCents;

        $transaction->forceFill([
            'paid_amount' => $paidCents,
            'due_amount' => $dueCents,
            'payment_status' => $dueCents <= 0
                ? 'Paid'
                : ($paidCents > 0 ? 'Partial' : 'Unpaid'),
        ])->save();
    }
}