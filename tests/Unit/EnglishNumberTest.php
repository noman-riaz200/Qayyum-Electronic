<?php

namespace Tests\Unit;

use App\Support\EnglishNumber;
use PHPUnit\Framework\TestCase;

class EnglishNumberTest extends TestCase
{
    public function test_it_writes_common_rupee_amounts_in_english_words(): void
    {
        $this->assertSame('zero', EnglishNumber::words(0));
        $this->assertSame('one', EnglishNumber::words(1));
        $this->assertSame('fifteen', EnglishNumber::words(15));
        $this->assertSame('twenty five', EnglishNumber::words(25));
        $this->assertSame('one hundred', EnglishNumber::words(100));
        $this->assertSame('fifteen thousand', EnglishNumber::words(15000));
        $this->assertSame('one lakh twenty thousand', EnglishNumber::words(120000));
        $this->assertSame('Fifteen thousand rupees', EnglishNumber::rupees(15000));
    }
}
