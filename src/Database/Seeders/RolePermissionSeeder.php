<?php

namespace Minio\Database\Seeders;

use Minio\Models\Permission;
use Minio\Models\Role;
use Illuminate\Database\Seeder;

class RolePermissionSeeder extends Seeder
{
    public function run(): void
    {
        /*
        |--------------------------------------------------------------------------
        | Supported locales
        |--------------------------------------------------------------------------
        */
        $locales = \array_keys(config(
            'localization.supportedLocales'
        ));

        /*
        |--------------------------------------------------------------------------
        | Permissions
        |--------------------------------------------------------------------------
        */
        $permissions = [
            [
                'name' => [
                    'it' => 'Visualizza utenti',
                    'en' => 'View users',
                    'ar' => 'عرض المستخدمين',
                ],
                'slug' => 'users.view',
                'group' => [
                    'it' => 'Utenti',
                    'en' => 'Users',
                    'ar' => 'المستخدمون',
                ],
 
        ];

        foreach ($permissions as $permission) {
            Permission::updateOrCreate(
                [
                    'slug' => $permission['slug'],
                ],
                [
                    'name' => $this->onlySupportedLocales(
                        $permission['name'],
                        $locales
                    ),

                    'group' => $this->onlySupportedLocales(
                        $permission['group'],
                        $locales
                    ),

                    'description' => $this->onlySupportedLocales(
                        $permission['description'],
                        $locales
                    ),

                    'is_system' => true,
                ]
            );
        }

        /*
        |--------------------------------------------------------------------------
        | Super Admin
        |--------------------------------------------------------------------------
        */
        $superAdmin = Role::updateOrCreate(
            [
                'slug' => 'super-admin',
            ],
            [
                'name' => $this->onlySupportedLocales(
                    [
                        'it' => 'Super Amministratore',
                        'en' => 'Super Administrator',
                        'ar' => 'المسؤول الرئيسي',
                    ],
                    $locales
                ),

                'description' => $this->onlySupportedLocales(
                    [
                        'it' => 'Accesso completo al pannello amministrativo.',
                        'en' => 'Full access to the administration panel.',
                        'ar' => 'وصول كامل إلى لوحة الإدارة.',
                    ],
                    $locales
                ),

                'is_system' => true,
            ]
        );

        /*
        |--------------------------------------------------------------------------
        | Super Admin permissions
        |--------------------------------------------------------------------------
        */
        $superAdmin->permissions()->sync(
            Permission::query()->pluck('id')
        );

        /*
        |--------------------------------------------------------------------------
        | Admin
        |--------------------------------------------------------------------------
        */

        $admin = Role::updateOrCreate(
            [
                'slug' => 'admin',
            ],
            [
                'name' => $this->onlySupportedLocales(
                    [
                        'it' => 'Amministratore',
                        'en' => 'Administrator',
                        'ar' => 'مسؤول',
                    ],
                    $locales
                ),

                'description' => $this->onlySupportedLocales(
                    [
                        'it' => 'Accesso amministrativo standard.',
                        'en' => 'Standard administrative access.',
                        'ar' => 'وصول إداري قياسي.',
                    ],
                    $locales
                ),

                'is_system' => true,
            ]
        );

        $admin->permissions()->sync(
            Permission::query()
                ->whereIn('slug', [
                    'admin.access',

                    'users.view',
                    'users.create',
                    'users.update',
                    'users.delete',

                    'pages.view',
                    'pages.create',
                    'pages.update',
                    'pages.delete',

                    'email_templates.view',
                    'email_templates.create',
                    'email_templates.update',
                    'email_templates.delete',

                    'roles.view',
                    'roles.create',
                    'roles.update',
                    'roles.delete',

                    'permissions.view',
                    'permissions.create',
                    'permissions.update',
                    'permissions.delete',

                    'field_groups.view',
                    'field_groups.create',
                    'field_groups.update',
                    'field_groups.delete',

                    'block_types.view',
                    'block_types.create',
                    'block_types.update',
                    'block_types.delete',

                    'media.view',
                    'media.create',
                    'media.delete',

                ])
                ->pluck('id')
        );

        /*
        |--------------------------------------------------------------------------
        | Editor
        |--------------------------------------------------------------------------
        */

        $editor = Role::updateOrCreate(
            [
                'slug' => 'editor',
            ],
            [
                'name' => $this->onlySupportedLocales(
                    [
                        'it' => 'Editor',
                        'en' => 'Editor',
                        'ar' => 'محرر',
                    ],
                    $locales
                ),

                'description' => $this->onlySupportedLocales(
                    [
                        'it' => 'Può gestire i contenuti.',
                        'en' => 'Can manage content.',
                        'ar' => 'يمكنه إدارة المحتوى.',
                    ],
                    $locales
                ),

                'is_system' => true,
            ]
        );

        $editor->permissions()->sync(
            Permission::query()
                ->whereIn('slug', [
                    'admin.access',

                    'pages.view',
                    'pages.create',
                    'pages.update',

                    'email_templates.view',
                    'email_templates.create',
                    'email_templates.update',

                    'media.view',
                    'media.create',
                ])
                ->pluck('id')
        );
    }

    /**
     * Keep only the locales configured by the application.
     */
    protected function onlySupportedLocales(
        array $translations,
        array $locales
    ): array {
        return collect($locales)
            ->mapWithKeys(function (string $locale) use ($translations) {
                return [
                    $locale => $translations[$locale]
                        ?? $translations['en']
                        ?? $translations[\array_key_first($translations)]
                        ?? null,
                ];
            })
            ->all();
    }
}
