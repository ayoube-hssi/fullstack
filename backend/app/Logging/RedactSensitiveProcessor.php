<?php

namespace App\Logging;

use Monolog\Logger;
use Monolog\LogRecord;

/**
 * Removes credentials, tokens and personal identifiers from log records.
 *
 * The processor is attached as a Monolog "tap" on the file channels so the
 * redaction also applies to exceptions recorded by Laravel.
 */
final class RedactSensitiveProcessor
{
    private const SECRET_KEY_PATTERN = '/(password|passwd|secret|token|authorization|api[_-]?key|remember[_-]?token|two[_-]?factor)/i';

    private const EMAIL_KEY_PATTERN = '/e-?mail/i';

    public function __invoke(Logger $logger): void
    {
        $logger->pushProcessor(function (LogRecord $record): LogRecord {
            $changes = [];

            if (is_string($record->message)) {
                $changes['message'] = $this->redactString($record->message);
            }

            if (is_array($record->context)) {
                $changes['context'] = $this->redactArray($record->context);
            }

            if (is_array($record->extra)) {
                $changes['extra'] = $this->redactArray($record->extra);
            }

            return $changes === [] ? $record : $record->with(...$changes);
        });
    }

    /**
     * @param  array<array-key, mixed>  $values
     * @return array<array-key, mixed>
     */
    private function redactArray(array $values): array
    {
        $redacted = [];

        foreach ($values as $key => $value) {
            if (is_string($key) && preg_match(self::SECRET_KEY_PATTERN, $key) === 1) {
                $redacted[$key] = '[REDACTED]';

                continue;
            }

            if (is_string($key) && preg_match(self::EMAIL_KEY_PATTERN, $key) === 1 && is_string($value)) {
                $redacted[$key] = $this->redactEmail($value);

                continue;
            }

            $redacted[$key] = $this->redactValue($value);
        }

        return $redacted;
    }

    private function redactValue(mixed $value): mixed
    {
        if (is_array($value)) {
            return $this->redactArray($value);
        }

        if (is_string($value)) {
            return $this->redactString($value);
        }

        return $value;
    }

    private function redactString(string $value): string
    {
        $value = $this->redactEmail($value);
        $value = preg_replace('/\b(Bearer\s+)[A-Za-z0-9._~+\/-]+=*/i', '$1[REDACTED]', $value) ?? $value;

        return preg_replace_callback(
            '/\b(password|passwd|secret|token|api[_-]?key|authorization)\s*=\s*([^\s,;}]+)/i',
            static fn (array $matches): string => $matches[1].'=[REDACTED]',
            $value,
        ) ?? $value;
    }

    private function redactEmail(string $value): string
    {
        return preg_replace(
            '/[A-Za-z0-9._%+\'-]+@[A-Za-z0-9.-]+\.[A-Za-z]{2,}/',
            '[EMAIL_REDACTED]',
            $value,
        ) ?? $value;
    }
}
