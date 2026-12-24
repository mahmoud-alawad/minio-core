<?php

namespace Minio\Http\Controllers\Admin\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\JsonResponse;
use Minio\Services\Admin\AdminApiPresenter;

/**
 * JSON answers shared by the controllers that manage the field rows nested
 * under a form, a block type or a field group.
 */
trait NestedFieldResponses
{
    /**
     * @param  array<string, array<string, mixed>>  $fields
     * @param  array<string, mixed>  $values
     */
    protected function nestedForm(string $title, array $fields, array $values = []): JsonResponse
    {
        return response()->json(app(AdminApiPresenter::class)->singleton($title, $fields, $values));
    }

    protected function nestedSaved(string $message, Model $field, int $status = 200): JsonResponse
    {
        return response()->json(['message' => $message, 'id' => $field->getKey()], $status);
    }

    protected function nestedDeleted(string $message): JsonResponse
    {
        return response()->json(['message' => $message]);
    }

    /**
     * @return array<string, mixed>
     */
    protected function nestedValues(Model $field, array $fields): array
    {
        return collect($fields)
            ->keys()
            ->mapWithKeys(fn (string $name) => [$name => $field->getAttribute($name)])
            ->all();
    }
}
