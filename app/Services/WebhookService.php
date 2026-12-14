<?php

namespace App\Services;

use App\Models\Webhook;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class WebhookService
{
    public function dispatch(string $event, array $payload): void
    {
        $webhooks = Webhook::where('enabled', true)->get();

        foreach ($webhooks as $webhook) {
            $events = $webhook->events ?? [];
            if (!in_array($event, $events, true)) {
                continue;
            }

            try {
                Http::timeout(2)
                    ->withHeaders($webhook->headers ?? [])
                    ->post($webhook->url, [
                        'event' => $event,
                        'timestamp' => now()->toIso8601String(),
                        'data' => $payload,
                    ]);
            } catch (\Throwable $e) {
                Log::warning("Webhook {$webhook->id} ({$event}) failed: {$e->getMessage()}");
            }
        }
    }
}
