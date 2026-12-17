<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Integrations\Payments;

use FilaForms\Core\FilaForms;
use FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus;
use FilaForms\Integrations\Integrations\Payments\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Throwable;

class PaymentReturnController
{
    public function __invoke(
        Request $request,
        string $provider,
        string $submission,
        PaymentManager $paymentManager,
    ): View {
        $submissionModel = FilaForms::submissionModel();
        $submissionRecord = $submissionModel::findOrFail($submission);

        $status = PaymentStatus::PENDING;
        $sessionId = $request->query('session_id');

        $payment = $sessionId
            ? Payment::where('provider_session_id', $sessionId)
                ->where('form_submission_id', $submissionRecord->id)
                ->first()
            : null;

        if ($payment && $paymentManager->has($provider)) {
            $driver = $paymentManager->driver($provider);

            try {
                $result = $driver->retrieveSession($sessionId);

                if ($result->status === 'complete') {
                    $status = PaymentStatus::SUCCEEDED;
                    $payment->update(['status' => PaymentStatus::SUCCEEDED]);
                }
            } catch (Throwable $throwable) {
                report($throwable);
            }
        }

        return view('filaforms-integrations::payment-return', [
            'status' => $status,
            'form' => $submissionRecord->form,
        ]);
    }
}
