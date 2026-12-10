<?php

namespace Tests\Unit;

use App\Logging\SensitiveDataProcessor;
use Monolog\Level;
use Monolog\LogRecord;
use PHPUnit\Framework\TestCase;

class SensitiveDataProcessorTest extends TestCase
{
    public function test_redacts_sensitive_keys_and_query_parameters(): void
    {
        $record = new LogRecord(
            new \DateTimeImmutable(),
            'test',
            Level::Error,
            'Request failed for https://example.test/signup?token=plain-token',
            [
                'token' => 'plain-token',
                'password' => 'plain-password',
                'nested' => [
                    'password_confirmation' => 'plain-confirmation',
                ],
            ],
        );

        $processed = (new SensitiveDataProcessor())($record);

        $this->assertStringNotContainsString('plain-token', $processed->message);
        $this->assertSame('[REDACTED]', $processed->context['token']);
        $this->assertSame('[REDACTED]', $processed->context['password']);
        $this->assertSame('[REDACTED]', $processed->context['nested']['password_confirmation']);
        $this->assertStringContainsString('token=[REDACTED]', $processed->message);
    }
}
