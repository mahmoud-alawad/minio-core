<?php

namespace Minio\Collections;

use InvalidArgumentException;

/**
 * Collections registered from code (a host service provider or a plugin),
 * as opposed to the array declarations in config/admin.php.
 */
class CollectionRegistry
{
    /** @var array<string, array<string, mixed>> */
    protected array $definitions = [];

    /**
     * @param  Collection|class-string<CollectionDefinition>  $collection
     */
    public function register(Collection|string $collection): void
    {
        if (is_string($collection)) {
            if (! is_subclass_of($collection, CollectionDefinition::class)) {
                throw new InvalidArgumentException("[{$collection}] must implement ".CollectionDefinition::class.'.');
            }

            $collection = $collection::definition();
        }

        $this->definitions[$collection->key()] = $collection->toArray();
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    public function all(): array
    {
        return $this->definitions;
    }

    public function has(string $key): bool
    {
        return isset($this->definitions[$key]);
    }
}
