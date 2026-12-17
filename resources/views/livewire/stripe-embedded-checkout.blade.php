<div>
    @if($errorMessage)
        <div class="rounded-lg border border-red-200 bg-red-50 p-4 text-center dark:border-red-800 dark:bg-red-900/20">
            <p class="text-sm text-red-600 dark:text-red-400">{{ $errorMessage }}</p>
        </div>
    @elseif($isLoading)
        <div class="flex items-center justify-center p-8">
            <x-filament::loading-indicator class="h-8 w-8" />
        </div>
    @elseif($clientSecret)
        <div
            x-data="{
                confirming: false,
                confirmError: '',
                checkout: null,
                async init() {
                    await this.loadStripe();

                    const stripe = Stripe('{{ $publishableKey }}', {
                        stripeAccount: '{{ $connectedAccountId }}'
                    });
                    this.checkout = await stripe.initEmbeddedCheckout({
                        clientSecret: '{{ $clientSecret }}',
                        onComplete: () => this.handleComplete(),
                    });
                    this.checkout.mount('#stripe-checkout-container');
                },
                async handleComplete() {
                    this.confirming = true;

                    const result = await $wire.confirmPayment();

                    if (result.success) {
                        this.checkout.destroy();
                    } else {
                        this.confirming = false;
                        this.confirmError = result.message;
                    }
                },
                loadStripe() {
                    return new Promise((resolve, reject) => {
                        if (typeof Stripe !== 'undefined') {
                            resolve();
                            return;
                        }

                        const script = document.createElement('script');
                        script.src = 'https://js.stripe.com/v3/';
                        script.onload = resolve;
                        script.onerror = () => reject(new Error('Failed to load Stripe.js'));
                        document.head.appendChild(script);
                    });
                }
            }"
        >
            <div id="stripe-checkout-container" x-show="!confirming"></div>

            <div x-show="confirming" x-cloak class="flex flex-col items-center justify-center gap-3 p-8">
                <x-filament::loading-indicator class="h-8 w-8" />
                <p class="text-sm text-gray-500 dark:text-gray-400">Confirming payment...</p>
            </div>

            <template x-if="confirmError">
                <div class="mt-4 rounded-lg border border-red-200 bg-red-50 p-4 text-center dark:border-red-800 dark:bg-red-900/20">
                    <p class="text-sm text-red-600 dark:text-red-400" x-text="confirmError"></p>
                </div>
            </template>
        </div>
    @endif
</div>
