<?php

namespace App\Http\Controllers;

use App\Services\Health\HealthCheck;
use App\Services\Health\HealthChecker;
use App\Support\FormData;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Uptime-monitor endpoint. Anyone gets the overall status; the individual checks are shown only with
 * the HEALTH_CHECK_TOKEN or to a signed-in user with the 'system.health' permission.
 */
class HealthController extends Controller
{
    public function __invoke(Request $request, HealthChecker $checker): JsonResponse
    {
        $checks = $checker->run();
        $status = HealthChecker::overall($checks);
        $body = ['status' => $status];

        if ($this->showsDetails($request)) {
            $body['checked_at'] = now()->toIso8601String();
            $body['checks'] = array_map(fn (HealthCheck $check): array => $check->toArray(), $checks);
        }

        return response()->json($body, $status === 'down' ? 503 : 200)
            ->header('Cache-Control', 'no-store')
            ->header('X-Robots-Tag', 'noindex');
    }

    private function showsDetails(Request $request): bool
    {
        $token = FormData::textOf(config('symposium.health_token'));
        $given = $request->string('token')->toString();

        if ($token !== '' && $given !== '' && hash_equals($token, $given)) {
            return true;
        }

        return (bool) $request->user()?->can('system.health');
    }
}
