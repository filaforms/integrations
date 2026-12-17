<?php

declare(strict_types=1);

use FilaForms\Integrations\Data\FieldMappingData;
use FilaForms\Integrations\Services\FieldMapper;

it('maps form fields to integration fields', function (): void {
    $mapper = new FieldMapper;

    $submissionData = [
        'email' => 'test@example.com',
        'full_name' => 'John Doe',
        'company_name' => 'Acme Inc',
    ];

    $mapping = new FieldMappingData(
        fieldMappings: [
            'email' => 'email_address',
            'full_name' => 'name',
            'company_name' => 'company',
        ]
    );

    $result = $mapper->map($submissionData, $mapping);

    expect($result)->toBe([
        'email_address' => 'test@example.com',
        'name' => 'John Doe',
        'company' => 'Acme Inc',
    ]);
});

it('applies transformations to field values', function (): void {
    $mapper = new FieldMapper;

    $submissionData = [
        'email' => 'TEST@EXAMPLE.COM',
        'name' => '  John Doe  ',
        'created_at' => '2024-01-15',
    ];

    $mapping = new FieldMappingData(
        fieldMappings: [
            'email' => 'email',
            'name' => 'name',
            'created_at' => 'date',
        ],
        transformations: [
            'email' => 'lowercase',
            'name' => 'trim',
            'created_at' => 'date_iso',
        ]
    );

    $result = $mapper->map($submissionData, $mapping);

    expect($result['email'])->toBe('test@example.com');
    expect($result['name'])->toBe('John Doe');
    expect($result['date'])->toContain('2024-01-15');
});

it('includes static values in mapped data', function (): void {
    $mapper = new FieldMapper;

    $submissionData = [
        'email' => 'test@example.com',
    ];

    $mapping = new FieldMappingData(
        fieldMappings: ['email' => 'email'],
        staticValues: [
            'source' => 'web_form',
            'status' => 'active',
        ]
    );

    $result = $mapper->map($submissionData, $mapping);

    expect($result)->toBe([
        'email' => 'test@example.com',
        'source' => 'web_form',
        'status' => 'active',
    ]);
});

it('handles array transformation types', function (): void {
    $mapper = new FieldMapper;

    $submissionData = [
        'tags' => ['php', 'laravel', 'filament'],
        'items' => ['first', 'second', 'third'],
    ];

    $mapping = new FieldMappingData(
        fieldMappings: [
            'tags' => 'tags_csv',
            'items' => 'first_item',
        ],
        transformations: [
            'tags' => 'comma_separated',
            'items' => 'first_item',
        ]
    );

    $result = $mapper->map($submissionData, $mapping);

    expect($result['tags_csv'])->toBe('php, laravel, filament');
    expect($result['first_item'])->toBe('first');
});
