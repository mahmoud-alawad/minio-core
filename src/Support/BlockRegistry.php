<?php

namespace Minio\Support;

use Minio\Facades\Cms;
use Minio\Models\BlockType;
use UnexpectedValueException;

/**
 * Every block type the page builder knows: the ones editors define in the
 * admin (stored in the database) plus the ones registered in code.
 *
 * Extension points (see docs/EXTENDING.md):
 *
 *   Method   BlockRegistry::register() (from a service provider)
 *   Filter   blocks.types
 *
 * A block registered in code appears in the page builder like any other, but
 * cannot be edited or deleted from the admin. If its key matches a database
 * block type, the registered one wins.
 */
class BlockRegistry
{
    /**
     * @var array<string, array{key: string, label: string, fields: array<string, array>}>
     */
    private array $registered = [];

    /**
     * @param  array<string, array>  $fields  Field configs keyed by field name, same format as BlockType::fields().
     */
    public function register(string $key, string $label, array $fields = []): void
    {
        $this->registered[$key] = ['key' => $key, 'label' => $label, 'fields' => $fields];
    }

    public function unregister(string $key): void
    {
        unset($this->registered[$key]);
    }

    /**
     * @return array<string, array{key: string, label: string, fields: array<string, array>}>
     */
    public function definitions(): array
    {
        $definitions = [];

        foreach (BlockType::with('fieldRows')->get() as $blockType) {
            $definitions[$blockType->key] = [
                'key' => $blockType->key,
                'label' => $blockType->name,
                'fields' => $blockType->fields(),
            ];
        }

        $definitions = array_merge($definitions, $this->registered);

        $definitions = Cms::applyFilters('blocks.types', $definitions);

        if (! is_array($definitions)) {
            throw new UnexpectedValueException('The [blocks.types] filter must return an array of block definitions.');
        }

        return $definitions;
    }

    /**
     * The field configs of a block type; empty for an unknown key.
     *
     * @return array<string, array>
     */
    public function fields(?string $key): array
    {
        return $this->definitions()[$key]['fields'] ?? [];
    }
}
