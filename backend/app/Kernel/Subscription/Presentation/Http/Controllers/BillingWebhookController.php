<?php

declare(strict_types=1);

namespace App\Kernel\Subscription\Presentation\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Http\Responses\ApiResponse;
use App\Kernel\Subscription\Application\Services\BillingWebhookService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use RuntimeException;

class BillingWebhookController extends Controller
{
    public function __construct(
        private readonly BillingWebhookService $webhooks,
    ) {}

    public function handle(Request $request): JsonResponse
    {
        $rawPayload = (string) $request->getContent();
        $signature = (string) $request->header('X-Billing-Signature', '');
        $decoded = json_decode($rawPayload, true);

        if (! is_array($decoded)) {
            return ApiResponse::error('INVALID_WEBHOOK_PAYLOAD', 'Webhook payload must be valid JSON.', 400);
        }

        try {
            $event = $this->webhooks->handle($rawPayload, $signature, $decoded);

            return ApiResponse::success([
                'event_id' => $event->id,
                'status' => $event->status,
            ]);
        } catch (RuntimeException $e) {
            return ApiResponse::error('WEBHOOK_REJECTED', $e->getMessage(), 401);
        }
    }
}
