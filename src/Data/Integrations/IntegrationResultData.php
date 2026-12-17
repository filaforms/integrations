<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data\Integrations;

use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

#[MapName(SnakeCaseMapper::class)]
class IntegrationResultData extends Data
{
    public function __construct(
        public bool $success,
        public ?int $statusCode = null,

        /** @var array<string, mixed>|string|null */
        public mixed $response = null,

        /** @var array<string, array<string>>|null */
        public ?array $headers = null,

        public ?string $error = null,
        public ?string $errorCode = null,

        /** Duration in milliseconds */
        public ?int $duration = null,
    ) {}

    public static function success(
        int $statusCode,
        mixed $response = null,
        ?array $headers = null,
        ?int $duration = null,
    ): self {
        return new self(
            success: true,
            statusCode: $statusCode,
            response: $response,
            headers: $headers,
            duration: $duration,
        );
    }

    public static function failure(
        string $error,
        ?string $errorCode = null,
        ?int $statusCode = null,
        mixed $response = null,
        ?int $duration = null,
    ): self {
        return new self(
            success: false,
            statusCode: $statusCode,
            response: $response,
            error: $error,
            errorCode: $errorCode,
            duration: $duration,
        );
    }

    public function isRetryable(): bool
    {
        if ($this->success) {
            return false;
        }

        if ($this->statusCode === null) {
            return true;
        }

        if ($this->statusCode >= 500) {
            return true;
        }

        if ($this->statusCode === 429) {
            return true;
        }

        return $this->statusCode === 408;
    }

    public function shouldDisableEndpoint(): bool
    {
        return $this->statusCode === 410;
    }

    public function getResponseBodyAsString(): ?string
    {
        return match (true) {
            $this->response === null => null,
            is_string($this->response) => $this->response,
            default => json_encode($this->response),
        };
    }
}
