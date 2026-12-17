<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Models;

use Carbon\Carbon;
use FilaForms\Integrations\Enums\ConnectionStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Auth;

/**
 * @property string $id ULID primary key
 * @property int $user_id
 * @property string|null $tenant_id
 * @property string $provider
 * @property string $label
 * @property array<string, mixed>|null $credentials
 * @property string|null $account_identifier
 * @property array<string>|null $scopes
 * @property ConnectionStatus $status
 * @property Carbon|null $expires_at
 * @property Carbon|null $connected_at
 * @property Carbon|null $last_used_at
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Model $user
 * @property-read Collection<int, FormIntegration> $formIntegrations
 */
class IntegrationConnection extends Model
{
    use HasUlids;

    protected $table = 'integration_connections';

    protected $fillable = [
        'user_id',
        'tenant_id',
        'provider',
        'label',
        'credentials',
        'account_identifier',
        'scopes',
        'status',
        'expires_at',
        'connected_at',
        'last_used_at',
    ];

    protected function casts(): array
    {
        return [
            'credentials' => 'encrypted:array',
            'scopes' => 'array',
            'status' => ConnectionStatus::class,
            'expires_at' => 'datetime',
            'connected_at' => 'datetime',
            'last_used_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (self $connection): void {
            $connection->user_id ??= Auth::id();
            $connection->connected_at ??= now();
        });
    }

    /**
     * @return BelongsTo<Model, $this>
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(config('auth.providers.users.model', 'App\\Models\\User'));
    }

    /**
     * @return HasMany<FormIntegration, $this>
     */
    public function formIntegrations(): HasMany
    {
        return $this->hasMany(FormIntegration::class, 'connection_id');
    }

    public function getAccessToken(): ?string
    {
        return $this->credentials['access_token'] ?? null;
    }

    public function getRefreshToken(): ?string
    {
        return $this->credentials['refresh_token'] ?? null;
    }

    public function isExpired(): bool
    {
        return $this->expires_at?->isPast() ?? false;
    }

    public function willExpireWithin(int $minutes): bool
    {
        return $this->expires_at?->isBefore(now()->addMinutes($minutes)) ?? false;
    }

    public function markConnected(?string $accountIdentifier = null): void
    {
        $wasDisconnected = $this->status === ConnectionStatus::Disconnected;

        $this->update([
            'status' => ConnectionStatus::Connected,
            'account_identifier' => $accountIdentifier ?? $this->account_identifier,
            'connected_at' => now(),
        ]);

        if ($wasDisconnected) {
            $this->formIntegrations()->update(['is_active' => true]);
        }
    }

    public function mergeOrMarkConnected(): void
    {
        if ($this->account_identifier) {
            $existing = static::query()
                ->where('user_id', $this->user_id)
                ->forProvider($this->provider)
                ->connected()
                ->where('account_identifier', $this->account_identifier)
                ->where('id', '!=', $this->id)
                ->first();

            if ($existing) {
                $existing->update([
                    'credentials' => $this->credentials,
                    'scopes' => $this->scopes,
                ]);
                $existing->markConnected($this->account_identifier);
                $this->delete();

                return;
            }
        }

        $this->markConnected();
    }

    public function markExpired(): void
    {
        $this->update(['status' => ConnectionStatus::Expired]);
    }

    public function markError(): void
    {
        $this->update(['status' => ConnectionStatus::Error]);
    }

    public function markDisconnected(): void
    {
        $this->update([
            'status' => ConnectionStatus::Disconnected,
            'credentials' => null,
        ]);
    }

    public function touchLastUsed(): void
    {
        $this->update(['last_used_at' => now()]);
    }

    /** @return Builder<IntegrationConnection> */
    #[Scope]
    protected function forProvider(Builder $query, string $provider): Builder
    {
        return $query->where('provider', $provider);
    }

    /** @return Builder<IntegrationConnection> */
    #[Scope]
    protected function connected(Builder $query): Builder
    {
        return $query->where('status', ConnectionStatus::Connected);
    }

    /** @return Builder<IntegrationConnection> */
    #[Scope]
    protected function forCurrentUser(Builder $query): Builder
    {
        return $query->where('user_id', Auth::id());
    }
}
