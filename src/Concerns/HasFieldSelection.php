<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Concerns;

use FilaForms\Core\Models\Form as CoreForm;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\Hidden;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Component;
use Filament\Schemas\Components\Utilities\Get;
use Illuminate\Support\Arr;

trait HasFieldSelection
{
    /**
     * @return array<string, string>
     */
    protected function getSystemFieldOptions(): array
    {
        return [
            '_meta_submission_id' => 'Submission ID',
            '_meta_submission_date' => 'Submission Date',
        ];
    }

    /**
     * @return array<string, string>
     */
    protected function getFormFieldOptions(CoreForm $form): array
    {
        $options = [];
        $schema = $form->getFormSchema();

        foreach ($schema->getAllFields() as $field) {
            $label = $field->label;

            if ($field->isRequired()) {
                $label .= ' *';
            }

            $options[$field->code] = $label;
        }

        return $options;
    }

    /**
     * @return array<Component>
     */
    protected function buildFieldSelectionSchema(?CoreForm $form, string $helperText): array
    {
        if (! $form instanceof CoreForm) {
            return [
                TextEntry::make('no_form')
                    ->hiddenLabel()
                    ->state('Save the integration first to configure field mapping.')
                    ->columnSpanFull(),
            ];
        }

        $formFieldOptions = $this->getFormFieldOptions($form);
        $systemFieldOptions = $this->getSystemFieldOptions();
        $allOptions = array_merge($formFieldOptions, $systemFieldOptions);
        $allKeys = array_keys($allOptions);

        return [
            CheckboxList::make('_all_fields')
                ->label('Fields to Send')
                ->options($allOptions)
                ->columns(2)
                ->searchable()
                ->bulkToggleable()
                ->gridDirection('row')
                ->required()
                ->minItems(1)
                ->default($allKeys)
                ->afterStateHydrated(function (CheckboxList $component, mixed $record) use ($allKeys): void {
                    if (! $record) {
                        return;
                    }

                    $config = method_exists($record, 'toArray') ? $record->toArray() : (array) $record;
                    $config = $config['config'] ?? $config;

                    $selectedFields = Arr::get($config, 'selected_fields', []);
                    $selectedMetadata = Arr::get($config, 'selected_metadata', []);

                    if ($selectedFields === [] && $selectedMetadata === []) {
                        $component->state($allKeys);

                        return;
                    }

                    $component->state(array_merge($selectedFields, $selectedMetadata));
                })
                ->helperText($helperText)
                ->columnSpanFull(),

            Hidden::make('selected_fields')
                ->dehydrateStateUsing(function (mixed $state, Get $get): array {
                    $allFields = $get('_all_fields') ?? [];

                    return array_values(array_filter(
                        $allFields,
                        fn (string $key): bool => ! str_starts_with($key, '_meta_'),
                    ));
                }),

            Hidden::make('selected_metadata')
                ->dehydrateStateUsing(function (mixed $state, Get $get): array {
                    $allFields = $get('_all_fields') ?? [];

                    return array_values(array_filter(
                        $allFields,
                        fn (string $key): bool => str_starts_with($key, '_meta_'),
                    ));
                }),
        ];
    }
}
