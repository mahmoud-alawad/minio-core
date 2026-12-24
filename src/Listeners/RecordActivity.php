<?php

namespace Minio\Listeners;

use Illuminate\Database\Eloquent\Model;
use Minio\Events\ResourceDeleted;
use Minio\Events\ResourceSaved;
use Minio\Models\ActivityLog;

/**
 * Writes the audit trail: one ActivityLog row for every create, update and
 * delete made through the admin panel.
 */
class RecordActivity
{
    public function handle(ResourceSaved|ResourceDeleted $event): void
    {
        if ($event->model instanceof ActivityLog) {
            return;
        }

        $changes = null;

        if ($event instanceof ResourceSaved) {
            $action = $event->wasCreated ? 'created' : 'updated';

            if (! $event->wasCreated) {
                $changes = ['fields' => array_values(array_diff(
                    array_keys($event->model->getChanges()),
                    ['updated_at', 'draft', 'draft_saved_at', 'draft_by', 'published_announced_at'],
                ))];
            }
        } else {
            $action = 'deleted';
        }

        ActivityLog::create([
            'user_id' => auth()->id(),
            'action' => $action,
            'subject_type' => $event->resource,
            'subject_id' => (string) $event->model->getKey(),
            'subject_label' => $this->labelFor($event->model),
            'changes' => $changes,
            'ip_address' => request()?->ip(),
        ]);
    }

    private function labelFor(Model $model): string
    {
        foreach (['title', 'name', 'key', 'slug', 'email'] as $attribute) {
            $value = $model->getAttribute($attribute);

            if (is_array($value)) {
                $value = $value[app()->getLocale()] ?? reset($value);
            }

            if (is_string($value) && $value !== '') {
                return mb_substr($value, 0, 190);
            }
        }

        return '#'.$model->getKey();
    }
}
