<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Models;

use Carbon\Carbon;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Integrations\Webhook\WebhookUrlValidator;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * Automation platform webhook subscription
 *
 * @property string $id
 * @property int|null $user_id
 * @property string $form_id
 * @property string $event
 * @property string $target_url
 * @property AutomationPlatform|null $platform
 * @property array|null $filters
 * @property Carbon $created_at
 * @property Carbon $updated_at
 */
class WebhookSubscription extends Model
{
    use HasUlids;

    protected $table = 'webhook_subscriptions';

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'platform' => AutomationPlatform::class,
            'filters' => 'array',
        ];
    }

    public function form(): BelongsTo
    {
        return $this->belongsTo(Form::class);
    }

    public function notify(array $payload): bool
    {
        if (! app(WebhookUrlValidator::class)->isValid($this->target_url)) {
            return false;
        }

        return rescue(
            fn () => Http::timeout(30)
                ->withoutRedirecting()
                ->post($this->target_url, $payload)
                ->successful(),
            rescue: false,
            report: fn ($e) => Log::warning('Webhook subscription notification failed', [
                'subscription_id' => $this->id,
                'platform' => $this->platform,
                'error' => $e->getMessage(),
            ])
        );
    }
}
