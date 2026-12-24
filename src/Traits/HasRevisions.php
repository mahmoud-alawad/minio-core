<?php

namespace Minio\Traits;

use Illuminate\Database\Eloquent\Relations\MorphMany;
use Minio\Models\Revision;

/**
 * Keeps a version history for a model: every save that changed something
 * stores a snapshot that can be restored later.
 *
 * Attributes listed in revisionExcluded() are bookkeeping and never part of
 * a snapshot.
 */
trait HasRevisions
{
    public static function bootHasRevisions(): void
    {
        static::saved(function ($model) {
            $model->recordRevision();
        });
    }

    public function revisions(): MorphMany
    {
        return $this->morphMany(Revision::class, 'revisionable')->latest('id');
    }

    /**
     * @return array<int, string>
     */
    protected function revisionExcluded(): array
    {
        return ['id', 'created_at', 'updated_at', 'deleted_at'];
    }

    /**
     * @return array<string, mixed>
     */
    public function revisionSnapshot(): array
    {
        return collect($this->attributesToArray())
            ->except($this->revisionExcluded())
            ->all();
    }

    public function recordRevision(?string $summary = null): ?Revision
    {
        $snapshot = $this->revisionSnapshot();
        $checksum = sha1(json_encode($snapshot));

        $latest = $this->revisions()->first();

        if ($latest && $latest->checksum === $checksum) {
            return null;
        }

        $revision = $this->revisions()->create([
            'user_id' => auth()->id(),
            'snapshot' => $snapshot,
            'checksum' => $checksum,
            'summary' => $summary,
        ]);

        $keep = (int) config('cms.revisions.keep', 50);

        if ($keep > 0) {
            $stale = $this->revisions()->skip($keep)->take(PHP_INT_MAX)->pluck('id');

            if ($stale->isNotEmpty()) {
                Revision::whereIn('id', $stale)->delete();
            }
        }

        return $revision;
    }

    /**
     * Writes a stored snapshot back onto the record.
     */
    public function restoreRevision(Revision $revision): void
    {
        $this->forceFill(collect($revision->snapshot)->only($this->getFillable())->all())->save();
    }
}
