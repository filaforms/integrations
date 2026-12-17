<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Models;

use Carbon\Carbon;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * @property string $id ULID primary key
 * @property string $form_submission_id
 * @property int $amount Amount in smallest currency unit (e.g., cents)
 * @property string $currency Three-letter ISO currency code
 * @property PaymentStatus $status
 * @property array<string, mixed>|null $provider_metadata
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class Payment extends Model
{
    use HasUlids;

    protected $table = 'form_submission_payments';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'status' => PaymentStatus::class,
            'provider_metadata' => 'array',
        ];
    }

    /**
     * @return BelongsTo<FormSubmission, $this>
     */
    public function submission(): BelongsTo
    {
        return $this->belongsTo(FormSubmission::class, 'form_submission_id');
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function succeeded(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::SUCCEEDED);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function pending(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::PENDING);
    }

    /**
     * @param  Builder<Payment>  $query
     * @return Builder<Payment>
     */
    #[Scope]
    protected function failed(Builder $query): Builder
    {
        return $query->where('status', PaymentStatus::FAILED);
    }
}
