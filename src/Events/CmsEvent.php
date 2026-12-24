<?php

namespace Minio\Events;

use Illuminate\Foundation\Events\Dispatchable;

/**
 * Base class for every event the CMS dispatches.
 *
 * Extending it gives all CMS events the same dispatch helpers
 * (`SomeEvent::dispatch(...)`, `dispatchIf`, `dispatchUnless`) and the
 * CmsEventInterface marker, so a host application can listen to the whole
 * CMS at once:
 *
 *   Event::listen(CmsEventInterface::class, fn (CmsEventInterface $event) => logger()->info(...));
 *
 * Events are notifications ("this happened"): listeners cannot change the
 * outcome. To alter data before it is saved, use a filter through the
 * `Minio\Facades\Cms` facade instead.
 *
 * Naming: past tense for things that already happened (`PageSaved`),
 * present continuous for the moment just before (`PageSaving`).
 *
 * Keep payloads as plain, serializable values and Eloquent models, so
 * listeners can implement ShouldQueue without surprises.
 */
abstract class CmsEvent implements CmsEventInterface
{
    use Dispatchable;
}
