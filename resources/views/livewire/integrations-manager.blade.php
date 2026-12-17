@php
    $configured = $this->getConfiguredIntegrations();
    $available = $this->getAvailableIntegrations();
    $registry = app(\FilaForms\Integrations\Services\IntegrationRegistry::class);
@endphp

<div class="space-y-6">
    {{-- Section 1: My Connections --}}
    <x-filament::section>
        <x-slot name="heading">
            <div class="flex items-center gap-2">
                <span>My Connections</span>
                @if($configured->isNotEmpty())
                    <x-filament::badge size="sm">
                        {{ $configured->count() }}
                    </x-filament::badge>
                @endif
            </div>
        </x-slot>

        @if($configured->isEmpty())
            <div class="text-center py-6">
                <x-filament::icon
                    icon="heroicon-o-puzzle-piece"
                    class="w-12 h-12 mx-auto text-gray-400 dark:text-gray-500"
                />
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    No integrations configured yet. Browse available integrations below.
                </p>
            </div>
        @else
            <div class="space-y-2">
                @foreach($configured as $formIntegration)
                    @php
                        $handler = $registry->get($formIntegration->integration_key);
                    @endphp
                    <x-filaforms-integrations::integration-row
                        :integration="$formIntegration"
                        :integration-name="$handler?->getName()"
                        :integration-icon="$handler?->getIcon()"
                        :subtitle="$handler?->getInstanceSummary($formIntegration)"
                    />
                @endforeach
            </div>
        @endif
    </x-filament::section>

    {{-- Section 2: Discover Integrations --}}
    <x-filament::section>
        <x-slot name="heading">
            Discover Integrations
        </x-slot>

        <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4">
            @foreach($available as $integrationData)
                @php
                    $isExternal = $integrationData['is_external'] ?? false;
                @endphp

                @if($isExternal)
                    <a href="{{ $integrationData['external_url'] }}" target="_blank" rel="noopener noreferrer">
                        <x-filaforms-integrations::integration-card
                            :integration="$integrationData"
                            :external="true"
                        />
                    </a>
                @else
                    <div wire:click="connectIntegration('{{ $integrationData['key'] }}')">
                        <x-filaforms-integrations::integration-card
                            :integration="$integrationData"
                        />
                    </div>
                @endif
            @endforeach
        </div>
    </x-filament::section>

    <x-filament-actions::modals />

    @script
    <script>
        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;
            if (event.data?.type !== 'oauth-complete') return;

            if (event.data.success) {
                $wire.dispatch('connection-complete', {integrationKey: event.data.integration});
            } else {
                $wire.dispatch('connection-failed', {integrationKey: event.data.integration, message: event.data.message});
            }
        });

        $wire.on('select-new-connection', ({connectionId}) => {
            $wire.set('mountedActions.0.data.connection_id', connectionId);
        });
    </script>
    @endscript
</div>
