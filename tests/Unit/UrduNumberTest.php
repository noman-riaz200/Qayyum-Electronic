<?php

namespace Tests\Unit;

use App\Support\UrduNumber;
use PHPUnit\Framework\TestCase;

class UrduNumberTest extends TestCase
{
    public function test_it_writes_common_rupee_amounts_in_urdu_words(): void
    {
        $this->assertSame('صفر', UrduNumber::words(0));
        $this->assertSame('ایک', UrduNumber::words(1));
        $this->assertSame('پندرہ', UrduNumber::words(15));
        $this->assertSame('پچیس', UrduNumber::words(25));
        $this->assertSame('ایک سو', UrduNumber::words(100));
        $this->assertSame('پندرہ ہزار', UrduNumber::words(15000));
        $this->assertSame('ایک لاکھ بیس ہزار', UrduNumber::words(120000));
        $this->assertSame('پندرہ ہزار روپے', UrduNumber::rupees(15000));
    }
}
