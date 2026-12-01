<?php

namespace App\Http\Controllers;

use App\Support\Health\LocalProbe;
use Illuminate\Contracts\Debug\ExceptionHandler;
use Illuminate\Foundation\Events\DiagnosingHealth;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Event;
use Throwable;

class HealthController extends Controller
{
    public function __invoke(Request $request): JsonResponse
    {
        $failure = null;

        try {
            Event::dispatch(new DiagnosingHealth);
        } catch (Throwable $e) {
            if (app()->hasDebugModeEnabled()) {
                throw $e;
            }

            app(ExceptionHandler::class)->report($e);

            $failure = $e->getMessage();
        }

        $payload = ['status' => $failure ? 'down' : 'up'];

        if (LocalProbe::isFromHost($request)) {
            $payload['version'] = core()->version();
        }

        return response()->json($payload, $failure ? 500 : 200);
    }
}
