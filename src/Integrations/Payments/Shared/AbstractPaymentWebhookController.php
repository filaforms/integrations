<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments\Shared;

use Exception;
use FilaForms\Integrations\Integrations\Payments\Events\PaymentWebhookReceived;
use FilaForms\Integrations\Integrations\Payments\PaymentManager;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\Log;

abstract class AbstractPaymentWebhookController extends Controller
{
    public function __construct(
        protected PaymentManager $paymentManager,
    ) {}

    abstract protected function getProviderKey(): string;

    abstract protected function getSignature(Request $request): string;

    public function handle(Request $request): JsonResponse
    {
        $payload = $request->getContent();
        $headers = $request->headers->all();
        $signature = $this->getSignature($request);
        $providerKey = $this->getProviderKey();

        $driver = $this->paymentManager->driver($providerKey);

        if (! $driver->verifyWebhookSignature($payload, $signature, $headers)) {
            Log::warning($providerKey.' webhook signature verification failed');

            return response()->json(['error' => 'Invalid signature'], 401);
        }

        try {
            $event = $driver->parseWebhookEvent($payload, $headers);

            event(new PaymentWebhookReceived(
                provider: $providerKey,
                event: $event,
            ));

            return response()->json(['status' => 'success']);
        } catch (Exception $exception) {
            Log::error(sprintf('Failed to process %s webhook', $providerKey), [
                'error' => $exception->getMessage(),
                'trace' => $exception->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Processing failed'], 500);
        }
    }
}
