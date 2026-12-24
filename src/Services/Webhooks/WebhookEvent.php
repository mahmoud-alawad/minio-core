<?php

namespace Minio\Services\Webhooks;

use Minio\Enums\WebhookAction;

/**
 * What happened, as sent to webhook targets ("page.created" and its payload).
 */
final readonly class WebhookEvent
{
    public function __construct(
        public string $resource,
        public WebhookAction $action,
        public int|string $id,
        public ?string $label = null,
        public ?string $path = null,
        public ?string $status = null,
    ) {}

    /** The name webhooks subscribe to, e.g. "page.published". */
    public function name(): string
    {
        return "{$this->resource}.{$this->action->value}";
    }

    /**
     * @return array<string, mixed>
     */
    public function payload(): array
    {
        return array_filter([
            'resource' => $this->resource,
            'action' => $this->action->value,
            'id' => $this->id,
            'label' => $this->label,
            'path' => $this->path,
            'status' => $this->status,
        ], fn (mixed $value) => $value !== null);
    }

    /**
     * Every event name a webhook can subscribe to, for the admin form.
     *
     * @param  array<int, string>  $resources
     * @return array<string, string>
     */
    public static function options(array $resources): array
    {
        $options = [];

        foreach ($resources as $resource) {
            foreach (WebhookAction::forResource($resource) as $action) {
                $name = "{$resource}.{$action->value}";
                $options[$name] = $name;
            }
        }

        return $options;
    }
}
