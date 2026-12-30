<?php

namespace Tests\Unit;

use App\Services\SaldoKasBankService;
use PHPUnit\Framework\TestCase;

class SaldoKasBankServiceTest extends TestCase
{
    public function test_to_cents_handles_positive_zero_and_negative_decimal_values_accurately(): void
    {
        $this->assertSame(0, SaldoKasBankService::toCents(0));
        $this->assertSame(0, SaldoKasBankService::toCents('0.00'));
        $this->assertSame(100050, SaldoKasBankService::toCents('1000.50'));
        $this->assertSame(125000075, SaldoKasBankService::toCents(1250000.75));
        $this->assertSame(-100050, SaldoKasBankService::toCents('-1000.50'));
        $this->assertSame(-100050, SaldoKasBankService::toCents(-1000.50));
        $this->assertSame(-25, SaldoKasBankService::toCents('-0.25'));
        $this->assertSame(-1, SaldoKasBankService::toCents(-0.01));
        $this->assertSame(-50000000, SaldoKasBankService::toCents('-500000.00'));
    }
}
