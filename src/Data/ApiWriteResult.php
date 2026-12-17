<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data;

use Illuminate\Http\Client\Response;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * Result of an API write operation
 */
#[MapName(SnakeCaseMapper::class)]
class ApiWriteResult extends Data
{
    public function __construct(
        public bool $success,
        public ?int $statusCode = null,

        /**
         * @var array<string, mixed>|string|null
         */
        public mixed $response = null,

        public ?string $error = null,
        public ?string $errorCode = null,

        /** External ID of created/updated record */
        public ?string $externalId = null,

        /** Duration in milliseconds */
        public ?int $duration = null,
    ) {}

    /**
     * Create a successful result from HTTP response
     */
    public static function fromResponse(Response $response, ?int $duration = null): self
    {
        if ($response->successful()) {
            return new self(
                success: true,
                statusCode: $response->status(),
                response: $response->json() ?? $response->body(),
                duration: $duration,
            );
        }

        return new self(
            success: false,
            statusCode: $response->status(),
            response: $response->body(),
            error: sprintf('HTTP %s: %s', $response->status(), $response->body()),
            errorCode: 'HTTP_ERROR',
            duration: $duration,
        );
    }

    /**
     * Create a successful result
     */
    public static function success(
        mixed $response = null,
        ?string $externalId = null,
        ?int $statusCode = 200,
        ?int $duration = null,
    ): self {
        return new self(
            success: true,
            statusCode: $statusCode,
            response: $response,
            externalId: $externalId,
            duration: $duration,
        );
    }

    /**
     * Create a failed result
     */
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
}
