<?php

namespace Minio\Http\Controllers\Admin;

use Minio\Models\CollectionItem;
use Minio\Support\Collections;

/**
 * Generic admin CRUD for a collection declared in config or code (no
 * controller needed; records go to collection_items unless the definition
 * names its own Eloquent "model"). Which collection is read from the route name.
 */
class CollectionController extends AdminController
{
    protected string $model = CollectionItem::class;

    protected string $routeName = 'admin.collections';

    /**
     * @param  array<string, mixed>  $parameters
     */
    public function callAction($method, $parameters)
    {
        $segments = explode('.', (string) request()->route()?->getName());
        $definition = Collections::forUri($segments[1] ?? '') ?? abort(404);

        $ownModel = isset($definition['model']);

        if ($ownModel) {
            $this->model = $definition['model'];
        } else {
            CollectionItem::scopeTo($definition['key']);
        }

        $this->routeName = 'admin.'.($definition['uri'] ?? $definition['key']);
        $this->title = (string) ($definition['label'] ?? ucfirst($definition['key']));
        $this->permissionBase = Collections::permissionBase($definition['key'], $definition);
        $this->resourceKey = $definition['key'];

        $this->fields = array_map(function (array $field) {
            unset($field['translatable']);

            return $field;
        }, (array) ($definition['fields'] ?? []));

        $this->columns = (array) ($definition['columns'] ?? collect($this->fields)
            ->take(4)
            ->map(fn (array $field) => ['label' => $field['label'] ?? '', 'searchable' => true, 'sortable' => true])
            ->all());

        try {
            return $this->{$method}(...array_values($parameters));
        } finally {
            if (! $ownModel) {
                CollectionItem::scopeTo(null);
            }
        }
    }
}
