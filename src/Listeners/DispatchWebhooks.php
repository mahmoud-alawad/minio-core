<?php

namespace Minio\Listeners;

use Illuminate\Database\Eloquent\Model;
use Minio\Enums\WebhookAction;
use Minio\Events\PagePublished;
use Minio\Events\ResourceDeleted;
use Minio\Events\ResourceSaved;
use Minio\Jobs\DeliverWebhook;
use Minio\Models\ActivityLog;
use Minio\Models\Webhook;
use Minio\Services\Webhooks\WebhookEvent;

/**
 * Sends "{resource}.created|updated|deleted" (and "page.published") to every
 * active webhook that listens for it.
 */
class DispatchWebhooks
{
    public function handle(ResourceSaved|ResourceDeleted|PagePublished $event): void
    {
        $webhookEvent = $this->toWebhookEvent($event);

        if ($webhookEvent === null) {
            return;
        }

        Webhook::where('is_active', true)->get()
            ->filter(fn (Webhook $webhook) => $webhook->listensTo($webhookEvent->name()))
            ->each(fn (Webhook $webhook) => DeliverWebhook::dispatch($webhook, $webhookEvent));
    }

    private function toWebhookEvent(ResourceSaved|ResourceDeleted|PagePublished $event): ?WebhookEvent
    {
        if ($event instanceof PagePublished) {
            $resource = 'page';
            $model = $event->page;
            $action = WebhookAction::Published;
        } else {
            $resource = $event->resource;
            $model = $event->model;
            $action = match (true) {
                $event instanceof ResourceDeleted => WebhookAction::Deleted,
                $event->wasCreated => WebhookAction::Created,
                default => WebhookAction::Updated,
            };
        }

        if ($model instanceof ActivityLog || $model instanceof Webhook) {
            return null;
        }

        $hasPath = method_exists($model, 'fullPath') && $action !== WebhookAction::Deleted;

        return new WebhookEvent(
            resource: $resource,
            action: $action,
            id: $model->getKey(),
            label: $this->label($model),
            path: $hasPath ? '/'.$model->fullPath() : null,
            status: $hasPath ? $model->status : null,
        );
    }

    private function label(Model $model): ?string
    {
        foreach (['title', 'name', 'key', 'slug'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_array($value)) {
                $value = $value[app()->getLocale()] ?? reset($value);
            }

            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 190);
            }
        }

        return null;
    }
}
