<?php

namespace App\Messaging;

final class SendResult
{
    public function __construct(
        public readonly bool $ok,
        public readonly ?string $providerMessageId = null,
        public readonly ?array $response = null,
        public readonly ?string $error = null,
        public readonly bool $retryable = false,
    ) {}

    public static function success(?string $id, ?array $response = null): self
    {
        return new self(true, $id, $response);
    }

    public static function failure(string $error, ?array $response = null, bool $retryable = false): self
    {
        return new self(false, null, $response, $error, $retryable);
    }
}
