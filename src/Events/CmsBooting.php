<?php

namespace Minio\Events;

use Minio\CmsManager;

/**
 * Dispatched once per request, after every service provider has booted and
 * before the admin routes are built. A listener (Laravel discovers the ones
 * in app/Listeners by itself) can register collections and plugins without
 * touching a service provider:
 *
 *   public function handle(CmsBooting $event): void
 *   {
 *       $event->cms->plugin(SeoPlugin::class);
 *       $event->cms->collection(ServiceCollection::class);
 *   }
 *
 * It must not be queued: it carries the live CmsManager.
 */
class CmsBooting extends CmsEvent
{
    public function __construct(public readonly CmsManager $cms) {}
}
