<?php

namespace Minio\Plugins;

use Minio\CmsManager;

/**
 * A reusable extension of the CMS: it can add collections, add fields to
 * existing resources, register filters and listen to events.
 *
 * Enable one with Cms::plugin(MyPlugin::class) from a service provider (a
 * package's auto-discovered provider does this for its users) or by listing
 * the class in config/cms.php "plugins".
 */
interface Plugin
{
    /**
     * Unique name, used to disable the plugin through "disabled_plugins".
     */
    public function name(): string;

    public function register(CmsManager $cms): void;
}
