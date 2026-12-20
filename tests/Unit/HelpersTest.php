<?php

namespace Tests\Unit;

use PHPUnit\Framework\TestCase;

class HelpersTest extends TestCase
{
    public function test_format_rupiah_positive_values(): void
    {
        $this->assertSame('Rp0', format_rupiah(0));
        $this->assertSame('Rp3.500', format_rupiah(3500));
        $this->assertSame('Rp15.000.000', format_rupiah(15000000));
    }

    public function test_format_rupiah_negative_values(): void
    {
        $this->assertSame('-Rp500', format_rupiah(-500));
        $this->assertSame('-Rp15.000.000', format_rupiah(-15000000));
    }

    public function test_format_tanggal_returns_indonesian_format(): void
    {
        $this->assertSame('20/12/2026', format_tanggal('2026-12-20'));
    }
}