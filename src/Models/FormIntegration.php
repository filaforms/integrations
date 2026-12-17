<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Models;

use Carbon\Carbon;
use FilaForms\Core\FilaForms;
use FilaForms\Core\Models\Form;
use FilaForms\Integrations\Database\Factories\FormIntegrationFactory;
use FilaForms\Integrations\Enums\IntegrationEvent;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Database\Eloquent\Concerns\HasUlids;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

/**
 * @property string $id ULID primary key
 * @property string $form_id ULID foreign key
 * @property string|null $connection_id
 * @property string $integration_key
 * @property string $name
 * @property array<string, mixed> $config
 * @property array<string> $events
 * @property array<string, mixed>|null $meta
 * @property array<string>|null $tags
 * @property bool $is_active
 * @property int $position
 * @property Carbon $created_at
 * @property Carbon $updated_at
 * @property-read Form $form
 * @property-read IntegrationConnection|null $connection
 * @property-read Collection<int, IntegrationDelivery> $deliveries
 */
class FormIntegration extends Model
{
    use HasFactory;
    use HasUlids;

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
            $this->setTable(config('filaforms.database.table_names.form_integrations', 'form_integrations'));
        }

        parent::__construct($attributes);
    }

    /**
     * Create a new factory instance for the model
     */
    protected static function newFactory(): Factory
    {
        return FormIntegrationFactory::new();
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'config' => 'array',
            'events' => 'array',
            'meta' => 'array',
            'tags' => 'array',
            'is_active' => 'boolean',
            'position' => 'integer',
        ];
    }

    /**
     * @return BelongsTo<Form, $this>
     */
    public function form(): BelongsTo
    {
        return $this->belongsTo(FilaForms::formModel());
    }

    /**
     * @return HasMany<IntegrationDelivery, $this>
     */
    public function deliveries(): HasMany
    {
        return $this->hasMany(IntegrationDelivery::class);
    }

    /**
     * @return BelongsTo<IntegrationConnection, $this>
     */
    public function connection(): BelongsTo
    {
        return $this->belongsTo(IntegrationConnection::class, 'connection_id');
    }

    /**
     * Check if this integration responds to a specific event
     */
    public function respondsToEvent(IntegrationEvent $event): bool
    {
        return in_array($event->value, $this->events, true);
    }

    /**
     * Get the most recent delivery for this integration
     *
     * @return HasOne<IntegrationDelivery, $this>
     */
    public function latestDelivery(): HasOne
    {
        return $this->hasOne(IntegrationDelivery::class, 'form_integration_id')
            ->latestOfMany('created_at');
    }

    /**
     * Scope to only active integrations
     *
     * @param  Builder<FormIntegration>  $query
     * @return Builder<FormIntegration>
     */
    #[Scope]
    protected function active(Builder $query): Builder
    {
        return $query->where('is_active', true);
    }

    /**
     * Scope to integrations that respond to a specific event
     *
     * @param  Builder<FormIntegration>  $query
     * @return Builder<FormIntegration>
     */
    #[Scope]
    protected function forEvent(Builder $query, IntegrationEvent $event): Builder
    {
        return $query->whereJsonContains('events', $event->value);
    }

    /**
     * Scope to a specific integration type
     *
     * @param  Builder<FormIntegration>  $query
     * @return Builder<FormIntegration>
     */
    #[Scope]
    protected function ofType(Builder $query, string $integrationKey): Builder
    {
        return $query->where('integration_key', $integrationKey);
    }

    /**
     * Find the active integration config for a form by type.
     *
     * @return array<string, mixed>|null
     */
    public static function activeConfigFor(string $formId, string $integrationKey): ?array
    {
        return static::query()
            ->where('form_id', $formId)
            ->ofType($integrationKey)
            ->active()
            ->value('config');
    }
}
