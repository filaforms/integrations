<x-dynamic-component
        :component="$getFieldWrapperView()"
        :field="$field"
>
    @php
        $delivery = $field->getLatestDelivery();
        $webhookUrl = $field->getWebhookUrl();
        $status = $delivery?->status;
    @endphp

    <div class="rounded-lg px-4 py-3 ring-1 @if($delivery === null)
            bg-gray-50 dark:bg-gray-800 ring-gray-200 dark:ring-gray-700
        @elseif($status === \FilaForms\Integrations\Enums\DeliveryStatus::SUCCESS)
            bg-success-50 dark:bg-success-900/20 ring-success-300 dark:ring-success-700
        @elseif($status === \FilaForms\Integrations\Enums\DeliveryStatus::RETRYING)
            bg-warning-50 dark:bg-warning-900/20 ring-warning-300 dark:ring-warning-700
        @else
            bg-danger-50 dark:bg-danger-900/20 ring-danger-300 dark:ring-danger-700
        @endif">

        <div class="flex items-center justify-between gap-3">
            <div class="flex items-center gap-3 min-w-0">
                @if($delivery === null)
                    <x-icon name="heroicon-o-signal-slash" class="w-5 h-5 text-gray-400 flex-shrink-0"/>
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-gray-600 dark:text-gray-300 block">No deliveries yet</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">Send a test to verify your endpoint</span>
                    </div>
                @elseif($status === \FilaForms\Integrations\Enums\DeliveryStatus::SUCCESS)
                    <x-icon name="heroicon-o-check-circle"
                            class="w-5 h-5 text-success-600 dark:text-success-400 flex-shrink-0"/>
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-gray-900 dark:text-white block">Last delivery successful</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">
                            {{ $delivery->created_at->diffForHumans() }}
                            &middot; {{ $delivery->response_status }} OK
                            @if($delivery->completed_at && $delivery->started_at)
                                &middot; {{ abs($delivery->started_at->diffInMilliseconds($delivery->completed_at)) }}ms
                            @endif
                        </span>
                    </div>
                @elseif($status === \FilaForms\Integrations\Enums\DeliveryStatus::RETRYING)
                    <x-icon name="heroicon-o-arrow-path" class="w-5 h-5 text-warning-500 flex-shrink-0"/>
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-warning-700 dark:text-warning-300 block">Retrying</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 block">
                            Attempt {{ $delivery->attempts }} of {{ $delivery->max_attempts }}
                            @if($delivery->next_retry_at)
                                &middot; Next retry {{ $delivery->next_retry_at->diffForHumans() }}
                            @endif
                        </span>
                    </div>
                @else
                    <x-icon name="heroicon-o-x-circle"
                            class="w-5 h-5 text-danger-600 dark:text-danger-400 flex-shrink-0"/>
                    <div class="min-w-0">
                        <span class="text-sm font-medium text-danger-700 dark:text-danger-300 block">Last delivery failed</span>
                        <span class="text-xs text-gray-500 dark:text-gray-400 truncate block">{{ Str::limit($delivery->error_message, 80) }}</span>
                    </div>
                @endif
            </div>

            <div class="flex-shrink-0">
                {{ $getAction('sendTest') }}
            </div>
        </div>
    </div>
</x-dynamic-component>
