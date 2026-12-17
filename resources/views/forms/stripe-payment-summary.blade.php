<x-dynamic-component :component="$getFieldWrapperView()" :field="$field">
    <div class="rounded-lg border border-gray-200 bg-gray-50 p-4 dark:border-gray-700 dark:bg-gray-800">
        <div class="flex items-center justify-between">
            <span class="text-sm text-gray-600 dark:text-gray-400">
                {{ $getDescription() }}
            </span>
            <span class="text-lg font-semibold text-gray-900 dark:text-white">
                {{ $getFormattedAmount() }}
            </span>
        </div>
    </div>
</x-dynamic-component>
