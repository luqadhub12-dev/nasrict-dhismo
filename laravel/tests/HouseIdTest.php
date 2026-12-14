<?php
namespace Tests;

use App\Services\PlusCode;
use PHPUnit\Framework\TestCase;

class HouseIdTest extends TestCase
{
    public function test_plus_code_matches_slide_example(): void
    {
        $this->assertSame('6HJ728GC+MH', PlusCode::encode(2.026687, 45.321382));
    }

    public function test_decode_roundtrip(): void
    {
        [$lat, $lng] = PlusCode::decode('6HJ728GC+MH');
        $this->assertSame('6HJ728GC+MH', PlusCode::encode($lat, $lng));
    }
}
