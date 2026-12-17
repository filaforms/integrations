@php
    use FilaForms\Integrations\Enums\DeliveryStatus;

    $accountIdentifier = $connection->account_identifier ?? $connection->label;
    $formIntegrations = $connection->formIntegrations;
@endphp

<div class="space-y-6">
    {{-- Account Details Header --}}
    <div class="flex items-center gap-4">
        <div class="flex shrink-0 items-center justify-center w-12 h-12 rounded-xl bg-gray-100 dark:bg-white/10">
            <x-filament::icon
                :icon="$integrationIcon"
                class="w-6 h-6 text-gray-600 dark:text-gray-400"
            />
        </div>

        <div class="min-w-0 flex-1">
            <h3 class="text-lg font-semibold text-gray-950 dark:text-white">
                {{ $integrationName }}
            </h3>
            <p class="text-sm text-gray-500 dark:text-gray-400 truncate">
                {{ $accountIdentifier }}
            </p>
        </div>

        <x-filament::badge :color="$connection->status->color()">
            {{ $connection->status->label() }}
        </x-filament::badge>
    </div>

    {{-- Metadata Grid --}}
    <div class="grid grid-cols-2 gap-4 rounded-xl border border-gray-200 bg-gray-50 p-4 dark:border-white/10 dark:bg-white/5">
        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Connected by</p>
            <p class="mt-1 text-sm text-gray-950 dark:text-white">
                {{ $connection->user?->name ?? 'Unknown' }}
            </p>
        </div>

        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Connected at</p>
            <p class="mt-1 text-sm text-gray-950 dark:text-white">
                {{ $connection->connected_at?->format('M d, Y H:i') ?? 'N/A' }}
            </p>
        </div>

        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Last used</p>
            <p class="mt-1 text-sm text-gray-950 dark:text-white">
                {{ $connection->last_used_at?->diffForHumans() ?? 'Never' }}
            </p>
        </div>

        <div>
            <p class="text-xs font-medium text-gray-500 dark:text-gray-400">Last updated</p>
            <p class="mt-1 text-sm text-gray-950 dark:text-white">
                {{ $connection->updated_at?->diffForHumans() ?? 'N/A' }}
            </p>
        </div>
    </div>

    {{-- Used by Section --}}
    <div>
        <h4 class="text-sm font-semibold text-gray-950 dark:text-white">Used by</h4>

        @if($formIntegrations->isEmpty())
            <div class="mt-3 flex flex-col items-center rounded-xl border border-dashed border-gray-300 py-8 dark:border-white/20">
                <x-filament::icon
                    icon="heroicon-o-rectangle-stack"
                    class="w-10 h-10 text-gray-400 dark:text-gray-500"
                />
                <p class="mt-2 text-sm text-gray-500 dark:text-gray-400">
                    This account isn't used by any forms yet.
                </p>
            </div>
        @else
            <div class="mt-3 overflow-hidden rounded-xl border border-gray-200 dark:border-white/10">
                <table class="w-full text-left text-sm">
                    <thead class="border-b border-gray-200 bg-gray-50 dark:border-white/10 dark:bg-white/5">
                        <tr>
                            <th class="px-4 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400">Form</th>
                            <th class="px-4 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400">Status</th>
                            <th class="px-4 py-2.5 text-xs font-medium text-gray-500 dark:text-gray-400">Last delivery</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-gray-200 dark:divide-white/10">
                        @foreach($formIntegrations as $fi)
                            @php
                                $delivery = $fi->latestDelivery;
                                $deliveryStatus = $delivery?->status;
                            @endphp

                            <tr class="bg-white dark:bg-white/5">
                                <td class="px-4 py-3">
                                    <div class="font-medium text-gray-950 dark:text-white">
                                        @if($fi->form)
                                            @php
                                                $formUrl = \FilaForms\Core\FilaFormsPlugin::get()?->getFormUrl($fi->form, ['tab' => 'integrate']);
                                            @endphp
                                            @if($formUrl)
                                                <a href="{{ $formUrl }}" wire:navigate class="hover:underline text-primary-600 dark:text-primary-400">
                                                    {{ $fi->form->name }}
                                                </a>
                                            @else
                                                {{ $fi->form->name }}
                                            @endif
                                        @else
                                            Deleted form
                                        @endif
                                    </div>
                                    <div class="text-xs text-gray-500 dark:text-gray-400">
                                        {{ $fi->name }}
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    <div class="flex items-center gap-1.5">
                                        <div @class([
                                            'w-2 h-2 rounded-full',
                                            'bg-green-500' => $fi->is_active,
                                            'bg-gray-300 dark:bg-gray-600' => ! $fi->is_active,
                                        ])></div>
                                        <span @class([
                                            'text-xs font-medium',
                                            'text-gray-950 dark:text-white' => $fi->is_active,
                                            'text-gray-500 dark:text-gray-400' => ! $fi->is_active,
                                        ])>
                                            {{ $fi->is_active ? 'Active' : 'Inactive' }}
                                        </span>
                                    </div>
                                </td>
                                <td class="px-4 py-3">
                                    @if($delivery)
                                        <span @class([
                                            'text-xs font-medium',
                                            'text-green-600 dark:text-green-400' => $deliveryStatus === DeliveryStatus::SUCCESS,
                                            'text-red-600 dark:text-red-400' => $deliveryStatus === DeliveryStatus::FAILED,
                                            'text-gray-500 dark:text-gray-400' => ! in_array($deliveryStatus, [DeliveryStatus::SUCCESS, DeliveryStatus::FAILED], true),
                                        ])>
                                            {{ $deliveryStatus->label() }}
                                        </span>
                                        <span class="text-xs text-gray-400 dark:text-gray-500">
                                            {{ $delivery->created_at?->diffForHumans() }}
                                        </span>
                                    @else
                                        <span class="text-xs text-gray-400 dark:text-gray-500">No deliveries</span>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        @endif
    </div>
</div>
