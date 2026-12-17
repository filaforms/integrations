@props(['integration', 'integrationName' => null, 'integrationIcon' => null, 'subtitle' => null])

@php
    $name = $integration->name ?: ($integrationName ?? $integration->integration_key);
    $icon = $integrationIcon ?? 'heroicon-o-puzzle-piece';
    $isActive = $integration->is_active;
@endphp

<div class="flex items-center justify-between rounded-lg border border-gray-200 bg-white px-3 py-2 dark:border-white/10 dark:bg-white/5">
    <div class="flex items-center gap-3 min-w-0">
        {{-- Icon with tooltip --}}
        <div
            class="flex shrink-0 items-center justify-center w-8 h-8 rounded-lg bg-gray-100 dark:bg-white/10"
            @if($integrationName)
                x-data x-tooltip.raw="{{ $integrationName }}"
            @endif
        >
            <x-filament::icon
                :icon="$icon"
                class="w-4 h-4 text-gray-600 dark:text-gray-400"
            />
        </div>

        {{-- Name + dot + subtitle --}}
        <div class="min-w-0">
            <div class="flex items-center gap-2">
                <span class="text-sm font-medium text-gray-950 dark:text-white truncate">
                    {{ $name }}
                </span>
                <div @class([
                    'shrink-0 w-2 h-2 rounded-full',
                    'bg-green-500' => $isActive,
                    'bg-gray-300 dark:bg-gray-600' => ! $isActive,
                ])></div>
            </div>
            @if($subtitle)
                <p class="text-xs text-gray-500 dark:text-gray-400 truncate mt-0.5">
                    {!! $subtitle !!}
                </p>
            @endif
        </div>
    </div>

    <div class="flex items-center gap-2 shrink-0">
        {{-- Toggle switch --}}
        <button
            type="button"
            wire:click="toggleIntegration('{{ $integration->id }}')"
            @class([
                'relative inline-flex h-5 w-9 shrink-0 cursor-pointer rounded-full border-2 border-transparent transition-colors duration-200 ease-in-out focus:outline-none',
                'bg-primary-600' => $isActive,
                'bg-gray-200 dark:bg-white/10' => ! $isActive,
            ])
            role="switch"
            aria-checked="{{ $isActive ? 'true' : 'false' }}"
        >
            <span @class([
                'pointer-events-none inline-block h-4 w-4 transform rounded-full bg-white shadow ring-0 transition duration-200 ease-in-out',
                'translate-x-4' => $isActive,
                'translate-x-0' => ! $isActive,
            ])></span>
        </button>

        <x-filament::icon-button
            icon="heroicon-o-clock"
            color="gray"
            size="sm"
            wire:click="viewDeliveries('{{ $integration->id }}')"
            tooltip="Events log"
        />

        <x-filament::icon-button
            icon="heroicon-o-pencil-square"
            color="gray"
            size="sm"
            wire:click="editIntegration('{{ $integration->id }}')"
            tooltip="Edit"
        />

        <x-filament::icon-button
            icon="heroicon-o-trash"
            color="danger"
            size="sm"
            wire:click="deleteIntegration('{{ $integration->id }}')"
            wire:confirm="Are you sure you want to delete this integration?"
            tooltip="Delete"
        />
    </div>
</div>
