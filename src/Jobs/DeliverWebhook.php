<?php

namespace Minio\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Minio\Models\Webhook;
use Minio\Services\Webhooks\WebhookEvent;
use Throwable;

/**
 * Posts one event to one webhook, signed with HMAC-SHA256 of the raw body
 * ("X-Minio-Signature: sha256=..."). The target is resolved first and refused
 * when it points at a private or reserved address.
 */
class DeliverWebhook implements ShouldQueue
{
    use Dispatchable;
    use InteractsWithQueue;
    use Queueable;
    use SerializesModels;

    public int $tries = 3;

    public function __construct(public Webhook $webhook, public WebhookEvent $event) {}

    /**
     * @return array<int, int>
     */
    public function backoff(): array
    {
        return [30, 300];
    }

    public function handle(): void
    {
        $url = $this->webhook->url;

        if (! self::isSafeTarget($url)) {
            $this->webhook->forceFill(['last_triggered_at' => now(), 'last_status' => 0, 'last_error' => 'Blocked target'])->saveQuietly();

            return;
        }

        $body = json_encode(['event' => $this->event->name(), 'occurred_at' => now()->toIso8601String()] + $this->event->payload(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);

        $headers = ['X-Minio-Event' => $this->event->name(), 'Content-Type' => 'application/json', 'User-Agent' => 'Minio-CMS-Webhook'];

        if ($this->webhook->secret) {
            $headers['X-Minio-Signature'] = 'sha256='.hash_hmac('sha256', $body, $this->webhook->secret);
        }

        try {
            $response = Http::withHeaders($headers)->withBody($body, 'application/json')->timeout(10)->withoutRedirecting()->post($url);

            $this->webhook->forceFill([
                'last_triggered_at' => now(),
                'last_status' => $response->status(),
                'last_error' => $response->successful() ? null : mb_substr($response->body(), 0, 190),
            ])->saveQuietly();

            if ($response->serverError()) {
                $response->throw();
            }
        } catch (Throwable $exception) {
            $this->webhook->forceFill(['last_triggered_at' => now(), 'last_status' => 0, 'last_error' => mb_substr($exception->getMessage(), 0, 190)])->saveQuietly();

            throw $exception;
        }
    }

    public static function isSafeTarget(string $url): bool
    {
        $parts = parse_url($url);

        if (! in_array($parts['scheme'] ?? '', ['http', 'https'], true) || empty($parts['host'])) {
            return false;
        }

        if (config('cms.webhooks.allow_private_targets', false)) {
            return true;
        }

        $host = $parts['host'];
        $addresses = filter_var($host, FILTER_VALIDATE_IP) ? [$host] : (gethostbynamel($host) ?: []);

        if ($addresses === []) {
            return false;
        }

        foreach ($addresses as $address) {
            if (! filter_var($address, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                return false;
            }
        }

        return true;
    }
}
