<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>
        Payment {{ $status === \FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus::SUCCEEDED ? 'Complete' : 'Processing' }}
        - {{ $form->name }}</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-gray-50 font-sans antialiased">
<div class="min-h-screen flex items-center justify-center px-4">
    <div class="w-full max-w-md">
        @if($status === \FilaForms\Integrations\Integrations\Payments\Enums\PaymentStatus::SUCCEEDED)
            <div class="rounded-xl border border-green-200 bg-white p-8 text-center shadow-sm">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-green-100">
                    <svg class="h-8 w-8 text-green-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/>
                    </svg>
                </div>
                <h1 class="mt-4 text-xl font-semibold text-gray-900">Payment Successful</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Your payment for {{ $form->name }} has been received. Thank you!
                </p>
            </div>
        @else
            <div class="rounded-xl border border-yellow-200 bg-white p-8 text-center shadow-sm">
                <div class="mx-auto flex h-16 w-16 items-center justify-center rounded-full bg-yellow-100">
                    <svg class="h-8 w-8 animate-spin text-yellow-600" fill="none" viewBox="0 0 24 24">
                        <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"/>
                        <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4z"/>
                    </svg>
                </div>
                <h1 class="mt-4 text-xl font-semibold text-gray-900">Processing Payment</h1>
                <p class="mt-2 text-sm text-gray-600">
                    Your payment is being processed. You will receive a confirmation shortly.
                </p>
            </div>
        @endif
    </div>
</div>
</body>
</html>
