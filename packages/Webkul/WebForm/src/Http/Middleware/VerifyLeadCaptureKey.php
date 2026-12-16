<?php

namespace Webkul\WebForm\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Webkul\WebForm\Repositories\WebFormRepository;

class VerifyLeadCaptureKey
{
    const HEADER = 'X-Lead-Capture-Key';

    public function handle(Request $request, Closure $next)
    {
        $formRef = (string) $request->route('form_id');

        $webForm = ctype_digit($formRef)
            ? app(WebFormRepository::class)->find($formRef)
            : app(WebFormRepository::class)->findOneByField('form_id', $formRef);

        $candidate = $request->header(self::HEADER);

        if (
            ! $webForm
            || ! $webForm->intake_key_hash
            || ! is_string($candidate)
            || $candidate === ''
            || ! hash_equals($webForm->intake_key_hash, hash('sha256', $candidate))
        ) {
            return response()->json([
                'message' => 'Invalid lead capture key.',
            ], 401);
        }

        $webForm->forceFill(['intake_key_last_used_at' => now()])->saveQuietly();

        $request->attributes->set('leadCaptureWebForm', $webForm);

        return $next($request);
    }
}
