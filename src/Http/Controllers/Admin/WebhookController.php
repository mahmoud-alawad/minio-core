<?php

namespace Minio\Http\Controllers\Admin;

use Illuminate\Database\Eloquent\Model;
use Minio\Models\Webhook;
use Minio\Services\Webhooks\WebhookEvent;

class WebhookController extends AdminController
{
    protected string $model = Webhook::class;

    protected string $title = 'webhooks.title';

    protected string $routeName = 'admin.webhooks';

    protected ?string $permissionBase = 'webhooks';

    protected array $columns = [
        'name' => ['label' => 'webhooks.fields.name', 'searchable' => true, 'sortable' => true],
        'url' => ['label' => 'webhooks.fields.url', 'searchable' => true],
        'last_triggered_at' => ['label' => 'webhooks.fields.last_triggered_at', 'type' => 'datetime', 'sortable' => true],
        'last_status' => ['label' => 'webhooks.fields.last_status'],
        'is_active' => ['label' => 'webhooks.fields.is_active', 'type' => 'boolean', 'sortable' => true, 'filterable' => true, 'filter' => ['type' => 'boolean']],
    ];

    /**
     * @return array<string, mixed>
     */
    protected function fieldsDefinition(): array
    {
        $events = WebhookEvent::options(['page', 'menu', 'form', 'user']);

        return [
            'name' => ['type' => 'text', 'label' => 'webhooks.fields.name', 'rules' => ['required', 'string', 'max:255'], 'width' => 50],
            'url' => ['type' => 'url', 'label' => 'webhooks.fields.url', 'placeholder' => 'https://example.com/hook', 'rules' => ['required', 'url', 'max:2048'], 'width' => 50],
            'secret' => ['type' => 'text', 'label' => 'webhooks.fields.secret', 'description' => 'webhooks.secret_help', 'rules' => ['nullable', 'string', 'max:255']],
            'events' => ['type' => 'checkboxes', 'label' => 'webhooks.fields.events', 'description' => 'webhooks.events_help', 'options' => $events, 'rules' => ['nullable', 'array'], 'columns' => 4],
            'is_active' => ['type' => 'toggle', 'label' => 'webhooks.fields.is_active', 'default' => true, 'rules' => ['boolean']],
        ];
    }

    protected array $fields = [];

    /**
     * @return array<string, array<string, mixed>>
     */
    protected function resolvedFields(?Model $item = null): array
    {
        $this->fields = $this->fieldsDefinition();

        return parent::resolvedFields($item);
    }
}
