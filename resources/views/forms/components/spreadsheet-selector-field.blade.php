<x-dynamic-component
    :component="$getFieldWrapperView()"
    :field="$field"
>
    @php
        $connectionId = $field->getConnectionId();
        $pickerUrl = $connectionId
            ? route('filaforms.google-sheets.picker', ['connection' => $connectionId])
            : null;
        $statePath = $field->getStatePath();
        $titleStatePath = preg_replace('/[^.]+$/', 'spreadsheet_title', $statePath);
    @endphp

    <div x-on:integration-connection-changed.window="clear()" x-data="{
        spreadsheetId: $wire.get('{{ $statePath }}'),
        spreadsheetTitle: $wire.get('{{ $titleStatePath }}'),
        titleStatePath: @js($titleStatePath),
        messageHandler: null,
        openPicker(url) {
            const w = 800, h = 600;
            const left = (screen.width - w) / 2;
            const top = (screen.height - h) / 2;
            window.open(url, 'Google Sheets Picker', `width=${w},height=${h},left=${left},top=${top},toolbar=no,location=no,status=no,menubar=no,scrollbars=yes,resizable=yes`);

            if (this.messageHandler) {
                window.removeEventListener('message', this.messageHandler);
            }

            this.messageHandler = (event) => {
                if (event.origin !== window.location.origin) return;
                if (event.data.type === 'spreadsheet-selected') {
                    window.removeEventListener('message', this.messageHandler);
                    this.messageHandler = null;

                    this.spreadsheetId = event.data.spreadsheetId;
                    this.spreadsheetTitle = event.data.spreadsheetTitle;

                    $wire.set('{{ $statePath }}', event.data.spreadsheetId);
                    $wire.set(this.titleStatePath, event.data.spreadsheetTitle);
                }
            };
            window.addEventListener('message', this.messageHandler);
        },
        clear() {
            this.spreadsheetId = null;
            this.spreadsheetTitle = null;
            $wire.set('{{ $statePath }}', null);
            $wire.set(this.titleStatePath, null);
        }
    }">
        <template x-if="spreadsheetTitle && spreadsheetId">
            <div class="flex items-center justify-between gap-3 px-4 py-3 rounded-lg bg-success-50 dark:bg-success-900/20 ring-1 ring-success-300 dark:ring-success-700">
                <div class="flex items-center gap-3 min-w-0">
                    <x-icon name="heroicon-o-table-cells" class="w-5 h-5 text-success-600 dark:text-success-400 flex-shrink-0" />
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-gray-900 dark:text-white truncate block" x-text="spreadsheetTitle"></span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 truncate block" x-text="spreadsheetId"></span>
                    </div>
                </div>

                <button
                    type="button"
                    x-on:click="clear()"
                    class="p-1 rounded-md text-gray-400 hover:text-danger-600 hover:bg-danger-50 dark:hover:text-danger-400 dark:hover:bg-danger-900/20 transition"
                    title="Remove spreadsheet"
                >
                    <x-icon name="heroicon-m-x-mark" class="w-4 h-4" />
                </button>
            </div>
        </template>

        <template x-if="!(spreadsheetTitle && spreadsheetId)">
            <div>
                @if($pickerUrl)
                    <button
                        type="button"
                        x-on:click="openPicker('{{ $pickerUrl }}')"
                        class="flex items-center justify-center gap-2 px-4 py-4 rounded-lg border-2 border-dashed border-gray-300 dark:border-gray-600 bg-gray-50 dark:bg-gray-800 cursor-pointer transition hover:border-primary-400 hover:bg-primary-50 dark:hover:border-primary-500 dark:hover:bg-primary-900/20 w-full"
                    >
                        <x-icon name="heroicon-o-plus" class="w-5 h-5 text-gray-400" />
                        <span class="text-sm font-medium text-gray-500 dark:text-gray-400">Select a Google Spreadsheet</span>
                    </button>
                @else
                    <div class="flex items-center gap-2 px-4 py-3 rounded-lg bg-warning-50 dark:bg-warning-900/20 ring-1 ring-warning-300 dark:ring-warning-700">
                        <x-icon name="heroicon-o-exclamation-triangle" class="w-5 h-5 text-warning-500 flex-shrink-0" />
                        <span class="text-sm text-warning-700 dark:text-warning-400">Select a connected account first.</span>
                    </div>
                @endif
            </div>
        </template>
    </div>
</x-dynamic-component>
