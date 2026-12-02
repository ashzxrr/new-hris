<?php

namespace Tests\Unit;

use App\Services\Kpi\PenilaiAccountService;
use PHPUnit\Framework\TestCase;

class PenilaiAccountServiceTest extends TestCase
{
    public function test_default_password_is_waj123(): void
    {
        $this->assertSame('waj123', PenilaiAccountService::defaultPassword());
    }
}
