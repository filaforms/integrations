<?php

declare(strict_types=1);

namespace FilaForms\Integrations\Http\Controllers;

use Closure;
use FilaForms\Core\Models\Form;
use FilaForms\Core\Models\FormSubmission;
use FilaForms\Integrations\Enums\AutomationPlatform;
use FilaForms\Integrations\Integrations\Webhook\WebhookUrlValidator;
use FilaForms\Integrations\Models\WebhookSubscription;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Validation\Rule;

class AutomationWebhookController extends Controller
{
    public function subscribe(Request $request, WebhookUrlValidator $urlValidator): JsonResponse
    {
        $validated = $request->validate([
            'target_url' => ['bail', 'required', 'url', function (string $attribute, mixed $value, Closure $fail) use ($urlValidator): void {
                $error = $urlValidator->validate((string) $value)['error'];

                if ($error !== null) {
                    $fail($error);
                }
            }],
            'form_id' => ['required', 'string', Rule::exists(Form::class, 'id')->where('user_id', $request->user()->getAuthIdentifier())],
            'event' => 'nullable|string',
            'platform' => ['nullable', Rule::enum(AutomationPlatform::class)],
        ]);

        $subscription = WebhookSubscription::create([
            'user_id' => $request->user()->getAuthIdentifier(),
            'form_id' => $validated['form_id'],
            'target_url' => $validated['target_url'],
            'event' => $validated['event'] ?? 'submission.created',
            'platform' => $validated['platform'] ?? null,
        ]);

        return response()->json([
            'id' => $subscription->id,
            'status' => 'subscribed',
        ], 201);
    }

    public function unsubscribe(Request $request, string $id): JsonResponse
    {
        $subscription = WebhookSubscription::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->find($id);

        if (! $subscription) {
            return response()->json(['error' => 'Subscription not found'], 404);
        }

        $subscription->delete();

        return response()->json(['status' => 'unsubscribed']);
    }

    public function forms(Request $request): JsonResponse
    {
        $forms = Form::where('user_id', $request->user()->id)
            ->orderBy('name')
            ->get()
            ->map(fn (Form $form): array => [
                'id' => $form->id,
                'name' => $form->name,
            ]);

        return response()->json($forms);
    }

    public function submissions(Request $request): JsonResponse
    {
        $formId = $request->input('form_id');

        if (! $formId) {
            return response()->json(['error' => 'form_id required'], 400);
        }

        $form = Form::query()
            ->where('user_id', $request->user()->getAuthIdentifier())
            ->find($formId);

        if (! $form) {
            return response()->json(['error' => 'Form not found'], 404);
        }

        $submissions = FormSubmission::with('form')
            ->where('form_id', $form->id)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get()
            ->map(fn (FormSubmission $submission): array => $this->formatSubmission($submission));

        return response()->json($submissions);
    }

    public function testAuth(Request $request): JsonResponse
    {
        $user = $request->user();

        return response()->json([
            'status' => 'authenticated',
            'email' => $user->email, // @phpstan-ignore property.notFound
            'name' => $user->name, // @phpstan-ignore property.notFound
        ]);
    }

    private function formatSubmission(FormSubmission $submission): array
    {
        $data = [
            'id' => $submission->id,
            'form_id' => $submission->form_id,
            'form_name' => $submission->form->name ?? '',
            'submitted_at' => $submission->created_at->toIso8601String(),
        ];

        foreach (($submission->data['custom_fields'] ?? []) as $key => $value) {
            $data['field_'.$key] = $value;
        }

        return $data;
    }
}
