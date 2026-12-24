<?php

namespace Minio\Events;

/**
 * Marker implemented by every event the CMS dispatches.
 *
 * Laravel only delivers an event to listeners registered on its own class,
 * on an interface it implements, or on a wildcard — never on a parent
 * class. This interface is therefore what a host application listens to in
 * order to observe the whole CMS at once:
 *
 *   Event::listen(CmsEventInterface::class, fn (CmsEventInterface $event) => ...);
 *
 * Extension packages that dispatch their own events can implement it too
 * (or extend CmsEvent) to show up in the same stream.
 */
interface CmsEventInterface {}
