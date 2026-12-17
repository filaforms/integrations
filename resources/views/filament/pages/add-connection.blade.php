<div class="grid grid-cols-1 gap-3 sm:grid-cols-2">
    @foreach($integrations as $integration)
        <button
            type="button"
            wire:click="connectIntegration('{{ $integration['key'] }}')"
            wire:loading.attr="disabled"
            wire:target="connectIntegration('{{ $integration['key'] }}')"
            class="flex items-start gap-3 rounded-xl border border-gray-200 bg-white p-4 text-left transition hover:border-primary-500 hover:bg-primary-50 dark:border-white/10 dark:bg-white/5 dark:hover:border-primary-500 dark:hover:bg-primary-500/10 disabled:opacity-50 disabled:cursor-wait"
        >
            <div class="flex shrink-0 items-center justify-center w-10 h-10 rounded-lg bg-gray-100 dark:bg-white/10">
                <x-filament::icon
                    wire:loading.remove
                    wire:target="connectIntegration('{{ $integration['key'] }}')"
                    :icon="$integration['icon']"
                    class="w-5 h-5 text-gray-600 dark:text-gray-400"
                />
                <x-filament::loading-indicator
                    wire:loading
                    wire:target="connectIntegration('{{ $integration['key'] }}')"
                    class="w-5 h-5 text-primary-500"
                />
            </div>

            <div class="min-w-0">
                <p class="text-sm font-semibold text-gray-950 dark:text-white">
                    {{ $integration['name'] }}
                </p>
                <p class="mt-0.5 text-xs text-gray-500 dark:text-gray-400 line-clamp-2">
                    {{ $integration['description'] }}
                </p>
            </div>
        </button>
    @endforeach
</div>
