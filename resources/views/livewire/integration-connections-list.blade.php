<div>
    {{ $this->table }}

    <x-filament-actions::modals />

    @script
    <script>
        window.addEventListener('message', (event) => {
            if (event.origin !== window.location.origin) return;
            if (event.data?.type !== 'oauth-complete') return;

            if (event.data.success) {
                $wire.call('handleConnectionComplete', event.data.integration);
            } else {
                $wire.call('handleConnectionFailed', event.data.integration, event.data.message);
            }
        });
    </script>
    @endscript
</div>
