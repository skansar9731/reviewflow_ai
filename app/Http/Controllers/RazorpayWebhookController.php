<?php

namespace App\Http\Controllers;

use App\Models\SubscriptionPayment;
use App\Services\Subscriptions\RazorpayGatewayService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class RazorpayWebhookController extends Controller
{
    public function __invoke(Request $request, RazorpayGatewayService $razorpay): JsonResponse
    {
        $rawPayload = $request->getContent();
        $signature = (string) $request->header('X-Razorpay-Signature', '');

        if (! $razorpay->verifyWebhookSignature($rawPayload, $signature)) {
            return response()->json(['message' => 'Invalid webhook signature.'], 403);
        }

        $data = json_decode($rawPayload, true);
        if (! is_array($data)) {
            return response()->json(['message' => 'Invalid JSON payload.'], 400);
        }

        $event = (string) ($data['event'] ?? '');
        $paymentEntity = $data['payload']['payment']['entity'] ?? [];
        $orderEntity = $data['payload']['order']['entity'] ?? [];

        $orderId = (string) ($paymentEntity['order_id'] ?? $orderEntity['id'] ?? '');
        $paymentId = (string) ($paymentEntity['id'] ?? '');

        $payment = null;
        if ($orderId !== '') {
            $payment = SubscriptionPayment::query()
                ->with('subscription')
                ->where('gateway_order_id', $orderId)
                ->latest('id')
                ->first();
        }

        if (! $payment && $paymentId !== '') {
            $payment = $razorpay->findExistingPayment($paymentId);
            $payment?->load('subscription');
        }

        if (! $payment || ! $payment->subscription) {
            return response()->json(['status' => 'ignored']);
        }

        if (in_array($event, ['payment.captured', 'order.paid'], true) && $paymentId !== '') {
            $expectedPaise = (int) round(((float) $payment->amount) * 100);
            $actualPaise = isset($paymentEntity['amount']) ? (int) $paymentEntity['amount'] : $expectedPaise;

            if ($actualPaise !== $expectedPaise) {
                return response()->json(['message' => 'Payment amount mismatch.'], 422);
            }

            $razorpay->activateFromVerifiedPayment(
                $payment->subscription,
                $orderId !== '' ? $orderId : (string) $payment->gateway_order_id,
                $paymentId,
                null,
                $data
            );
        } elseif ($event === 'payment.failed') {
            $razorpay->markPaymentFailed(
                $payment->subscription,
                $orderId !== '' ? $orderId : null,
                $paymentId !== '' ? $paymentId : null,
                $data
            );
        }

        return response()->json(['status' => 'ok']);
    }
}
