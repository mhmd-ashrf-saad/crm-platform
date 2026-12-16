<?php

namespace Webkul\WebForm\Http\Controllers;

use Illuminate\Database\QueryException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Webkul\WebForm\Models\LeadCaptureRequest;
use Webkul\WebForm\Services\LeadCaptureService;

class LeadCaptureIntakeController extends Controller
{
    public function __construct(
        protected LeadCaptureService $leadCaptureService,
    ) {}

    public function store(Request $request): JsonResponse
    {
        $webForm = $request->attributes->get('leadCaptureWebForm');

        if (! $webForm->create_lead) {
            return response()->json([
                'message' => 'This form does not capture leads.',
            ], 403);
        }

        $idempotencyKey = $request->header('Idempotency-Key');

        if ($idempotencyKey) {
            $existing = LeadCaptureRequest::where('web_form_id', $webForm->id)
                ->where('idempotency_key', $idempotencyKey)
                ->first();

            if ($existing) {
                return $this->replayResponse($existing);
            }
        }

        $errors = $this->validateIntake($request, $webForm);

        if ($errors) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $errors,
            ], 422);
        }

        try {
            $result = $this->leadCaptureService->capture($webForm);
        } catch (ValidationException $exception) {
            return response()->json([
                'message' => 'The given data was invalid.',
                'errors' => $exception->errors(),
            ], 422);
        }

        $lead = $result['lead'] ?? null;
        $person = $result['person'] ?? null;

        if ($idempotencyKey) {
            try {
                LeadCaptureRequest::create([
                    'web_form_id' => $webForm->id,
                    'idempotency_key' => $idempotencyKey,
                    'lead_id' => $lead?->id,
                    'person_id' => $person?->id,
                ]);
            } catch (QueryException $exception) {
                $existing = LeadCaptureRequest::where('web_form_id', $webForm->id)
                    ->where('idempotency_key', $idempotencyKey)
                    ->first();

                if ($existing) {
                    return $this->replayResponse($existing);
                }

                throw $exception;
            }
        }

        return response()->json([
            'lead_id' => $lead?->id,
            'person_id' => $person?->id,
        ], 201);
    }

    protected function replayResponse(LeadCaptureRequest $existing): JsonResponse
    {
        return response()->json([
            'lead_id' => $existing->lead_id,
            'person_id' => $existing->person_id,
        ], 200)->header('X-Idempotent-Replay', 'true');
    }

    protected function validateIntake(Request $request, $webForm): array
    {
        $payload = $request->json()->all();

        if (! is_array($payload)) {
            $payload = [];
        }

        $rules = [
            'persons' => ['required', 'array'],
            'persons.emails' => ['nullable', 'array'],
            'persons.emails.*.value' => ['nullable', 'email'],
            'persons.emails.*.label' => ['nullable'],
            'persons.contact_numbers' => ['nullable', 'array'],
            'persons.contact_numbers.*.value' => ['nullable'],
            'persons.contact_numbers.*.label' => ['nullable'],
        ];

        if (blank($payload['persons']['emails'][0]['value'] ?? null) && blank($payload['persons']['contact_numbers'][0]['value'] ?? null)) {
            $rules['persons.emails.0.value'] = ['required', 'email'];
        }

        $fileErrors = [];

        foreach ($webForm->attributes as $webFormAttribute) {
            $attribute = $webFormAttribute->attribute;

            if (! $attribute) {
                continue;
            }

            $key = $attribute->entity_type.'.'.$attribute->code;

            if (in_array($attribute->type, ['file', 'image'], true)) {
                if (array_key_exists($attribute->code, $payload[$attribute->entity_type] ?? [])) {
                    $fileErrors[$key] = ['File uploads are not accepted by the intake endpoint; use the public form.'];
                }

                continue;
            }

            if ($attribute->is_required) {
                $rules[$key] = ['required'];
            }
        }

        $validator = Validator::make($payload, $rules);

        if ($validator->fails()) {
            return array_merge($validator->errors()->toArray(), $fileErrors);
        }

        return $fileErrors;
    }
}
