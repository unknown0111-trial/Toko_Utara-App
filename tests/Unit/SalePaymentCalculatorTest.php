<?php

namespace Tests\Unit;

use App\Services\SalePaymentCalculator;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class SalePaymentCalculatorTest extends TestCase
{
    public function test_cash_payment_above_total_is_capped_and_change_is_calculated(): void
    {
        $result = app(SalePaymentCalculator::class)->calculate(10000, 100000, 'Cash');

        $this->assertSame(1000000, $result['total_cents']);
        $this->assertSame(1000000, $result['paid_cents']);
        $this->assertSame(9000000, $result['change_cents']);
        $this->assertSame(0, $result['due_cents']);
        $this->assertSame('Paid', $result['payment_status']);
    }

    public function test_exact_cash_payment_has_no_change(): void
    {
        $result = app(SalePaymentCalculator::class)->calculate(10000, 10000, 'Cash');

        $this->assertSame(1000000, $result['paid_cents']);
        $this->assertSame(0, $result['change_cents']);
        $this->assertSame(0, $result['due_cents']);
    }

    public function test_partial_cash_payment_leaves_a_positive_due_amount(): void
    {
        $result = app(SalePaymentCalculator::class)->calculate(10000, 6000, 'Cash');

        $this->assertSame(600000, $result['paid_cents']);
        $this->assertSame(0, $result['change_cents']);
        $this->assertSame(400000, $result['due_cents']);
        $this->assertSame('Partial', $result['payment_status']);
    }

    public function test_non_cash_overpayment_is_rejected(): void
    {
        $this->expectException(ValidationException::class);

        app(SalePaymentCalculator::class)->calculate(10000, 100000, 'Bank Transfer');
    }
}
