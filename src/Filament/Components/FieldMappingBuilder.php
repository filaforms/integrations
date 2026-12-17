<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Filament\Components;

use Closure;
use FilaForms\Core\Models\Form;
use Filament\Forms\Components\Checkbox;
use Filament\Forms\Components\Field;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Toggle;
use Filament\Infolists\Components\TextEntry;

/**
 * Field Mapping Builder Component
 *
 * Provides a JotForm-style interface for mapping form fields to integration fields.
 * Shows a list of all form fields with checkboxes and allows mapping to target fields.
 */
class FieldMappingBuilder extends Field
{
    protected string $view = 'filaforms-integrations::components.field-mapping-builder';

    protected ?Form $form = null;

    protected array|Closure $metadataFields = [];

    protected array|Closure $targetFieldOptions = [];

    protected bool $showSelectAll = true;

    protected bool $showSendExistingSubmissions = false;

    /**
     * Set the form model to get fields from
     */
    public function form(?Form $form): static
    {
        $this->form = $form;

        return $this;
    }

    /**
     * Get the form model
     */
    public function getForm(): ?Form
    {
        return $this->evaluate($this->form);
    }

    /**
     * Set metadata fields to include in the mapping
     *
     * @param  array<string, string>|Closure  $fields  ['submission_id' => 'Submission ID', 'submission_date' => 'Submission Date']
     */
    public function metadataFields(array|Closure $fields): static
    {
        $this->metadataFields = $fields;

        return $this;
    }

    /**
     * Get metadata fields
     *
     * @return array<string, string>
     */
    public function getMetadataFields(): array
    {
        return $this->evaluate($this->metadataFields);
    }

    /**
     * Set target field options (e.g., Google Sheets columns)
     *
     * @param  array<string, string>|Closure  $options  ['column_a' => 'Column A', 'column_b' => 'Column B']
     */
    public function targetFieldOptions(array|Closure $options): static
    {
        $this->targetFieldOptions = $options;

        return $this;
    }

    /**
     * Get target field options
     *
     * @return array<string, string>
     */
    public function getTargetFieldOptions(): array
    {
        return $this->evaluate($this->targetFieldOptions);
    }

    /**
     * Show/hide the "Select All" checkbox
     */
    public function showSelectAll(bool $show = true): static
    {
        $this->showSelectAll = $show;

        return $this;
    }

    /**
     * Show/hide the "Send Existing Submissions" toggle
     */
    public function showSendExistingSubmissions(bool $show = true): static
    {
        $this->showSendExistingSubmissions = $show;

        return $this;
    }

    /**
     * Get all available fields (form fields + metadata)
     *
     * @return array<string, string>
     */
    public function getAvailableFields(): array
    {
        $fields = [];

        // Get form fields
        $form = $this->getForm();
        if ($form instanceof Form) {
            $schema = $form->getFormSchema();
            $allFields = $schema->getAllFields();

            foreach ($allFields as $field) {
                $label = $field->label;
                if ($field->isRequired()) {
                    $label .= ' *';
                }

                $fields[$field->code] = $label;
            }
        }

        // Add metadata fields
        foreach ($this->getMetadataFields() as $key => $label) {
            $fields['_meta_'.$key] = $label;
        }

        return $fields;
    }

    /**
     * Get the default metadata fields
     *
     * @return array<string, string>
     */
    public static function getDefaultMetadataFields(): array
    {
        return [
            'submission_id' => 'Submission ID',
            'submission_date' => 'Submission Date',
            'submission_ip' => 'Submission IP Address',
            'submission_user_agent' => 'User Agent',
        ];
    }

    /**
     * Get the schema for the field mapping builder
     */
    public function getChildComponents(?string $key = null): array
    {
        $availableFields = $this->getAvailableFields();
        $targetOptions = $this->getTargetFieldOptions();

        if ($availableFields === []) {
            return [
                TextEntry::make('no_fields')
                    ->label('No Fields Available')
                    ->state('No form fields found. Please add fields to your form first.'),
            ];
        }

        $components = [];

        if ($this->showSelectAll) {
            $components[] = Checkbox::make('select_all_fields')
                ->label('Select All Fields')
                ->helperText('Automatically map all fields to columns in order')
                ->live()
                ->afterStateUpdated(function ($state, callable $set, callable $get) use ($availableFields, $targetOptions): void {
                    if ($state) {
                        // Auto-generate mappings for all fields
                        $mappings = [];
                        $columnKeys = array_keys($targetOptions);
                        $fieldKeys = array_keys($availableFields);

                        foreach ($fieldKeys as $index => $fieldKey) {
                            if (isset($columnKeys[$index])) {
                                $mappings[] = [
                                    'formField' => $fieldKey,
                                    'integrationField' => $columnKeys[$index],
                                ];
                            }
                        }

                        $set('field_mapping.fieldMappings', $mappings);
                    }
                });
        }

        $components[] = Repeater::make('field_mapping.fieldMappings')
            ->label('Field Mappings')
            ->schema([
                Select::make('formField')
                    ->label('Form Field')
                    ->required()
                    ->searchable()
                    ->options($availableFields)
                    ->placeholder('Select a form field'),

                Select::make('integrationField')
                    ->label('Map to')
                    ->required()
                    ->searchable()
                    ->options($targetOptions)
                    ->placeholder('Select target field'),
            ])
            ->addActionLabel('Add Field Mapping')
            ->collapsible()
            ->reorderable(false)
            ->columnSpanFull()
            ->defaultItems(0)
            ->helperText('Select which form fields to send and where they should be mapped.');

        if ($this->showSendExistingSubmissions) {
            $components[] = Toggle::make('send_existing_submissions')
                ->label('Send Existing Submissions')
                ->helperText('Send all existing form submissions to the integration when you save')
                ->default(false);
        }

        return $components;
    }
}
