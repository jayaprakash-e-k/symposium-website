<?php

namespace App\Http\Controllers;

use App\Services\Payments\PaymentGateway;
use App\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentGateway $gateway, PaymentService $payments): JsonResponse
    {
        $payload = $request->getContent();

        if (! $gateway->verifyWebhookSignature($payload, (string) $request->header('X-Razorpay-Signature'))) {
            Log::warning('Rejected Razorpay webhook with invalid signature', ['ip' => $request->ip()]);

            return response()->json(['message' => 'Invalid signature.'], 400);
        }

        $payments->handleWebhook((array) json_decode($payload, true, 512, JSON_THROW_ON_ERROR));

        return response()->json(['status' => 'ok']);
    }
}
