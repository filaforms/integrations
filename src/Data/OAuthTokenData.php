<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Data;

use Carbon\Carbon;
use Spatie\LaravelData\Attributes\MapName;
use Spatie\LaravelData\Attributes\WithCast;
use Spatie\LaravelData\Casts\DateTimeInterfaceCast;
use Spatie\LaravelData\Data;
use Spatie\LaravelData\Mappers\SnakeCaseMapper;

/**
 * OAuth token information
 *
 * Stores OAuth access and refresh tokens with expiration data.
 */
#[MapName(SnakeCaseMapper::class)]
class OAuthTokenData extends Data
{
    public function __construct(
        public string $accessToken,
        public ?string $refreshToken = null,

        #[WithCast(DateTimeInterfaceCast::class)]
        public ?Carbon $expiresAt = null,

        /**
         * @var array<string>
         */
        public array $scopes = [],

        public ?string $tokenType = 'Bearer',
    ) {}

    /**
     * Check if the token is expired
     */
    public function isExpired(): bool
    {
        if (! $this->expiresAt instanceof Carbon) {
            return false;
        }

        return Carbon::now()->isAfter($this->expiresAt);
    }

    /**
     * Check if the token will expire within the next N minutes
     */
    public function willExpireWithin(int $minutes): bool
    {
        if (! $this->expiresAt instanceof Carbon) {
            return false;
        }

        return Carbon::now()->addMinutes($minutes)->isAfter($this->expiresAt);
    }
}
