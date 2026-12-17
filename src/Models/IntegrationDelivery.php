<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Models;

use Carbon\Carbon;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Enums\DeliveryStatus;
use FilaForms\Integrations\Enums\IntegrationEvent;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Str;

/**
 * @property string $id ULID primary key
 * @property string|null $form_integration_id ULID foreign key (nullable for webhook subscriptions)
 * @property string|null $webhook_subscription_id ULID foreign key (nullable for form integrations)
 * @property-read WebhookSubscription|null $webhookSubscription
 * @property string|null $submission_id ULID reference
 * @property IntegrationEvent $event_type
 * @property DeliveryStatus $status
 * @property int $attempts
 * @property int $max_attempts
 * @property array<string, mixed>|null $request_payload
 * @property array<string, mixed>|null $request_headers
 * @property int|null $response_status
 * @property string|null $response_body
 * @property array<string, mixed>|null $response_headers
 * @property string|null $error_message
 * @property string|null $error_code
 * @property Carbon|null $next_retry_at
 * @property Carbon|null $started_at
 * @property Carbon|null $completed_at
 * @property Carbon $created_at
 * @property-read FormIntegration $integration
 * @property-read FormSubmission|null $submission
 */
class IntegrationDelivery extends Model
{
    use HasUlids;

    /**
     * Indicates if the model should be timestamped.
     */
    public const BODY_LIMIT = 1000;

    public $timestamps = false;

    /**
     * @var array<int, string>
     */
    protected $guarded = [];

    /**
     * @param  array<string, mixed>  $attributes
     */
    public function __construct(array $attributes = [])
    {
        if (! isset($this->table)) {
            $this->setTable(config('filaforms.database.table_names.integration_deliveries', 'integration_deliveries'));
        }

        parent::__construct($attributes);
    }

    protected static function booted(): void
    {
        static::creating(function (IntegrationDelivery $delivery): void {
            $delivery->created_at ??= now();
        });
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'status' => DeliveryStatus::class,
            'event_type' => IntegrationEvent::class,
            'request_payload' => 'array',
            'request_headers' => 'array',
            'response_status' => 'integer',
            'response_headers' => 'array',
            'attempts' => 'integer',
            'max_attempts' => 'integer',
            'next_retry_at' => 'datetime',
            'started_at' => 'datetime',
            'completed_at' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<FormIntegration, $this>
     */
    public function integration(): BelongsTo
    {
        return $this->belongsTo(FormIntegration::class, 'form_integration_id');
    }

    /**
     * @return BelongsTo<FormSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        /** @var BelongsTo<FormSubmission, $this> */
        return $this->belongsTo(FilaForms::submissionModel(), 'submission_id');
    }

    /**
     * @return BelongsTo<WebhookSubscription, $this>
     */
    public function webhookSubscription(): BelongsTo
    {
        return $this->belongsTo(WebhookSubscription::class);
    }

    /**
     * Check if this delivery can be retried
     */
    public function canRetry(): bool
    {
        return $this->attempts < $this->max_attempts
            && ! $this->status->isTerminal();
    }

    /**
     * Check if this delivery is complete (success or exhausted retries)
     */
    public function isComplete(): bool
    {
        return $this->status === DeliveryStatus::SUCCESS
            || ($this->status === DeliveryStatus::FAILED && ! $this->canRetry());
    }

    /**
     * Mark delivery as processing
     */
    public function markProcessing(): void
    {
        $this->update([
            'status' => DeliveryStatus::PROCESSING->value,
            'started_at' => now(),
            'attempts' => $this->attempts + 1,
        ]);
    }

    /**
     * Mark delivery as successful
     */
    public function markSuccess(
        int $responseStatus,
        ?string $responseBody = null,
        ?array $responseHeaders = null,
    ): void {
        $this->update([
            'status' => DeliveryStatus::SUCCESS->value,
            'response_status' => $responseStatus,
            'response_body' => $this->truncate($responseBody),
            'response_headers' => $responseHeaders,
            'completed_at' => now(),
        ]);
    }

    /**
     * Mark delivery as failed
     */
    public function markFailed(
        string $errorMessage,
        ?string $errorCode = null,
        ?int $responseStatus = null,
        ?string $responseBody = null,
        ?Carbon $nextRetryAt = null,
    ): void {
        $status = $this->canRetry() && $nextRetryAt instanceof Carbon
            ? DeliveryStatus::RETRYING
            : DeliveryStatus::FAILED;

        $this->update([
            'status' => $status->value,
            'error_message' => $this->truncate($errorMessage),
            'error_code' => $errorCode,
            'response_status' => $responseStatus,
            'response_body' => $this->truncate($responseBody),
            'next_retry_at' => $nextRetryAt,
            'completed_at' => $status === DeliveryStatus::FAILED ? now() : null,
        ]);
    }

    private function truncate(?string $value): ?string
    {
        return $value === null ? null : Str::limit($value, self::BODY_LIMIT);
    }

    /**
     * Scope to pending deliveries ready for processing
     *
     * @param  Builder<IntegrationDelivery>  $query
     * @return Builder<IntegrationDelivery>
     */
    #[Scope]
    protected function readyForRetry(Builder $query): Builder
    {
        return $query->where('status', DeliveryStatus::RETRYING->value)
            ->where('next_retry_at', '<=', now());
    }

    /**
     * Scope to failed deliveries
     *
     * @param  Builder<IntegrationDelivery>  $query
     * @return Builder<IntegrationDelivery>
     */
    #[Scope]
    protected function failed(Builder $query): Builder
    {
        return $query->where('status', DeliveryStatus::FAILED->value);
    }
}
