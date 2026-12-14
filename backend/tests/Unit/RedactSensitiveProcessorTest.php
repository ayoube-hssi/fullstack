<?php

namespace Tests\Unit;

use App\Logging\RedactSensitiveProcessor;
use Monolog\Handler\TestHandler;
use Monolog\Logger;
use PHPUnit\Framework\TestCase;

final class RedactSensitiveProcessorTest extends TestCase
{
    public function test_it_redacts_secrets_and_personal_identifiers_from_log_records(): void
    {
        $handler = new TestHandler;
        $logger = new Logger('phase12');
        $logger->pushHandler($handler);
        (new RedactSensitiveProcessor)($logger);

        $logger->warning('Connexion de ayoub@example.test avec token=abc123 et Bearer xyz789', [
            'password' => 'Password!12345',
            'email' => 'user@example.test',
            'user' => [
                'email' => 'nested@example.test',
                'remember_token' => 'secret-value',
            ],
            'safe' => 'evenement',
        ]);

        $records = $handler->getRecords();
        $this->assertCount(1, $records);

        $record = $records[0];
        $serialized = json_encode($record, JSON_UNESCAPED_UNICODE);
        $this->assertIsString($serialized);

        foreach (['Password!12345', 'secret-value', 'abc123', 'xyz789', 'ayoub@example.test', 'user@example.test', 'nested@example.test'] as $sensitive) {
            $this->assertStringNotContainsString($sensitive, $serialized);
        }

        $this->assertSame('[REDACTED]', $record['context']['password']);
        $this->assertSame('[EMAIL_REDACTED]', $record['context']['email']);
        $this->assertSame('[REDACTED]', $record['context']['user']['remember_token']);
        $this->assertSame('evenement', $record['context']['safe']);
    }
}
