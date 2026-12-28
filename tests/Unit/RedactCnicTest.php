<?php

namespace Tests\Unit;

use App\Logging\RedactCnic;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

class RedactCnicTest extends TestCase
{
    public function test_cnic_numbers_are_removed_from_log_messages_and_context(): void
    {
        $record = new LogRecord(
            datetime: new \DateTimeImmutable,
            channel: 'testing',
            level: Level::Info,
            message: 'Customer 36302-1234567-1 saved',
            context: [
                'cnic' => '3630212345671',
                'note' => 'card 3630212345671',
            ],
        );

        $clean = (new RedactCnic)($record);

        $this->assertSame('Customer [cnic] saved', $clean->message);
        $this->assertSame('[cnic]', $clean->context['cnic']);
        $this->assertSame('card [cnic]', $clean->context['note']);
        $this->assertStringNotContainsString('36302', $clean->message);
    }
}
