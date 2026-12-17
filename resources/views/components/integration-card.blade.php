@props(['integration', 'external' => false])

@php
    if (is_array($integration)) {
        $name = $integration['name'] ?? 'Unknown';
        $description = $integration['description'] ?? '';
        $icon = $integration['icon'] ?? 'heroicon-o-puzzle-piece';
        $subscriptionCount = $integration['subscription_count'] ?? 0;
    } else {
        $name = $integration->getName();
        $description = $integration->getDescription();
        $icon = $integration->getIcon();
        $subscriptionCount = 0;
    }
@endphp

<div {{ $attributes->merge([
    'class' => implode(' ', [
        'relative rounded-lg border p-6 transition-all duration-200 cursor-pointer',
        'hover:border-primary-600 hover:shadow-lg hover:-translate-y-0.5',
        'border-gray-300 bg-white hover:bg-gray-50',
        'dark:border-white/10 dark:bg-white/5 dark:hover:bg-white/10',
    ]),
]) }}>
    @if($external && $subscriptionCount > 0)
        <div class="absolute top-3 right-3">
            <x-filament::badge color="info">
                {{ $subscriptionCount }} {{ str('subscription')->plural($subscriptionCount) }}
            </x-filament::badge>
        </div>
    @endif

    <div class="flex flex-col items-center text-center space-y-4">
        <div class="flex items-center justify-center w-16 h-16 rounded-full bg-gray-100 dark:bg-white/10">
            <x-filament::icon
                :icon="$icon"
                class="w-8 h-8 text-gray-700 dark:text-gray-400"
            />
        </div>

        <div class="min-h-[60px]">
            <h3 class="text-base font-semibold text-gray-900 dark:text-white">
                {{ $name }}
            </h3>

            <p class="mt-1 text-xs text-gray-600 dark:text-gray-400 line-clamp-2">
                {{ $description }}
            </p>
        </div>

        <x-filament::button
            color="gray"
            size="sm"
            class="w-full"
            :tag="$external ? 'span' : 'button'"
        >
            <x-filament::icon
                :icon="$external ? 'heroicon-o-arrow-top-right-on-square' : 'heroicon-o-plus-circle'"
                class="w-4 h-4 mr-1"
            />
            Connect
        </x-filament::button>
    </div>
</div>
