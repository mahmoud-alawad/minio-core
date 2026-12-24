<?php

namespace Minio\Collections;

/**
 * Implemented by a class that describes one collection, so it can be
 * registered by class name (see `php artisan minio:make-collection`).
 */
interface CollectionDefinition
{
    public static function definition(): Collection;
}
