<?php

namespace Minio\Console;

use Illuminate\Console\Command;
use Minio\Support\Collections;
use Minio\Support\PermissionInstaller;

class SyncCollections extends Command
{
    protected $signature = 'minio:sync-collections';

    protected $description = 'Create the permissions for the collections declared in config/admin.php';

    public function handle(): int
    {
        $permissions = [];

        foreach (Collections::definitions() as $key => $definition) {
            $base = Collections::permissionBase($key, $definition);
            $label = (string) ($definition['label'] ?? ucfirst($key));

            foreach (['view' => 'View', 'create' => 'Create', 'update' => 'Edit', 'delete' => 'Delete'] as $action => $verb) {
                $permissions["{$base}.{$action}"] = [
                    'name' => ['en' => "{$verb} {$label}", 'it' => "{$verb} {$label}", 'ar' => "{$verb} {$label}"],
                    'group' => ['en' => $label, 'it' => $label, 'ar' => $label],
                ];
            }
        }

        PermissionInstaller::install($permissions);
        $this->info(count($permissions).' permission(s) synced.');

        return self::SUCCESS;
    }
}
