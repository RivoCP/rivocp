<?php

namespace Tests\Feature;

use App\Support\CustomerNumberGenerator;
use Carbon\CarbonImmutable;
use Tests\TestCase;

class CustomerNumberGeneratorTest extends TestCase
{
    public function test_formats_modern_and_legacy_customer_number_templates(): void
    {
        $now = CarbonImmutable::create(2026, 12, 28, 12, 0, 0);

        $this->assertSame('KD-2026-0001', CustomerNumberGenerator::format('KD-[YEAR]-[CUSTOMER_NO:4]', 1, $now));
        $this->assertSame('KD-2612-00042', CustomerNumberGenerator::format('KD-[YY][MONTH]-[CUSTOMER_NO:5]', 42, $now));
        $this->assertSame('KD-10001', CustomerNumberGenerator::format('KD-[CUSTOMER_NO:5]', 10001, $now));
        $this->assertSame('C7', CustomerNumberGenerator::format('C[CUSTOMER_NO]', 7, $now));
    }

    public function test_preview_respects_start_value_and_counter(): void
    {
        $samples = CustomerNumberGenerator::preview('KD-[CUSTOMER_NO:5]', 10001, 0, 3);
        $this->assertSame(['KD-10001', 'KD-10002', 'KD-10003'], $samples);

        $afterCounter = CustomerNumberGenerator::preview('KD-[CUSTOMER_NO:5]', 10001, 10005, 2);
        $this->assertSame(['KD-10006', 'KD-10007'], $afterCounter);
    }
}
