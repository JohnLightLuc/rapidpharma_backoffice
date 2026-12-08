<?php

namespace Tests\Feature;

use App\Services\WalletService;
use Tests\TestCase;

class ReservationFeeTest extends TestCase
{
    public function test_fee_split_is_30_pharmacy_70_platform(): void
    {
        $this->assertSame(['pharmacy' => 30, 'platform' => 70], WalletService::splitReservationFee(100));
    }
}
