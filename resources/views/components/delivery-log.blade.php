@props(['deliveries'])

@if($deliveries->isEmpty())
    <div class="text-center py-8">
        <x-filament::icon
            icon="heroicon-o-clock"
            class="w-10 h-10 mx-auto text-gray-400 dark:text-gray-500"
        />
        <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
            No events recorded yet.
        </p>
    </div>
@else
    <div class="max-h-96 overflow-y-auto -mx-6">
        <table class="w-full text-sm">
            <thead class="sticky top-0 bg-gray-50 dark:bg-white/5">
                <tr class="text-left text-xs font-medium uppercase tracking-wider text-gray-500 dark:text-gray-400">
                    <th class="px-6 py-2">Status</th>
                    <th class="px-6 py-2">Submission ID</th>
                    <th class="px-6 py-2">Response</th>
                    <th class="px-6 py-2 text-right">Date</th>
                </tr>
            </thead>
            <tbody class="divide-y divide-gray-100 dark:divide-white/5">
                @foreach($deliveries as $delivery)
                    @php
                        $dotColor = match($delivery->status) {
                            \FilaForms\Integrations\Enums\DeliveryStatus::SUCCESS => 'bg-green-500',
                            \FilaForms\Integrations\Enums\DeliveryStatus::FAILED => 'bg-red-500',
                            \FilaForms\Integrations\Enums\DeliveryStatus::RETRYING => 'bg-amber-500',
                            \FilaForms\Integrations\Enums\DeliveryStatus::PROCESSING => 'bg-blue-500',
                            default => 'bg-gray-400',
                        };
                        $textColor = match($delivery->status) {
                            \FilaForms\Integrations\Enums\DeliveryStatus::SUCCESS => 'text-green-600 dark:text-green-400',
                            \FilaForms\Integrations\Enums\DeliveryStatus::FAILED => 'text-red-600 dark:text-red-400',
                            \FilaForms\Integrations\Enums\DeliveryStatus::RETRYING => 'text-amber-600 dark:text-amber-400',
                            \FilaForms\Integrations\Enums\DeliveryStatus::PROCESSING => 'text-blue-600 dark:text-blue-400',
                            default => 'text-gray-500 dark:text-gray-400',
                        };
                    @endphp

                    <tr>
                        <td class="px-6 py-2.5">
                            <div class="flex items-center gap-2">
                                <div class="shrink-0 w-2 h-2 rounded-full {{ $dotColor }}"></div>
                                <span class="font-medium {{ $textColor }}">{{ $delivery->status->label() }}</span>
                            </div>
                        </td>
                        <td class="px-6 py-2.5 text-gray-600 dark:text-gray-300 font-mono text-xs">
                            {{ $delivery->submission_id ? \Illuminate\Support\Str::limit($delivery->submission_id, 12) : '-' }}
                        </td>
                        <td class="px-6 py-2.5 text-gray-500 dark:text-gray-400">
                            @if($delivery->response_status)
                                <span class="font-mono text-xs">{{ $delivery->response_status }}</span>
                            @endif
                            @if($delivery->error_message)
                                <span class="text-xs truncate max-w-xs inline-block align-bottom" title="{{ $delivery->error_message }}">
                                    {{ \Illuminate\Support\Str::limit($delivery->error_message, 40) }}
                                </span>
                            @elseif(! $delivery->response_status)
                                <span class="text-xs">-</span>
                            @endif
                        </td>
                        <td class="px-6 py-2.5 text-right text-gray-400 dark:text-gray-500 text-xs whitespace-nowrap">
                            {{ $delivery->created_at->format('M d, Y H:i:s') }}
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endif
