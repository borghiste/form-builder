<?php

namespace App\Logging;

use Monolog\LogRecord;
use Monolog\Processor\ProcessorInterface;

class SensitiveDataProcessor implements ProcessorInterface
{
    private const SENSITIVE_KEYS = [
        'token',
        'password',
        'password_confirmation',
        'authorization',
        'cookie',
        'set-cookie',
        'api_key',
        'secret',
    ];

    public function __invoke(LogRecord $record): LogRecord
    {
        return $record->with(
            message: $this->redactText($record->message),
            context: $this->redactValue($record->context),
        );
    }

    private function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            $redacted = [];

            foreach ($value as $key => $item) {
                $normalizedKey = strtolower((string) $key);

                $redacted[$key] = in_array($normalizedKey, self::SENSITIVE_KEYS, true)
                    ? '[REDACTED]'
                    : $this->redactValue($item);
            }

            return $redacted;
        }

        if (is_string($value)) {
            return $this->redactText($value);
        }

        return $value;
    }

    private function redactText(string $text): string
    {
        $text = preg_replace(
            '/([?&](?:token|password|password_confirmation|authorization|api_key|secret)=)[^&#\s]+/i',
            '$1[REDACTED]',
            $text,
        ) ?? $text;

        return preg_replace(
            '/(["\']?(?:token|password|password_confirmation|authorization|api_key|secret)["\']?\s*[:=]\s*)(["\'][^"\']*["\']|[^,;\s}\]]+)/i',
            '$1[REDACTED]',
            $text,
        ) ?? $text;
    }
}
