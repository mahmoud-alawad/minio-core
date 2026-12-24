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
                'description' => [
                    'it' => 'Consente di visualizzare gli utenti.',
                    'en' => 'Allows viewing users.',
                    'ar' => 'يسمح بعرض المستخدمين.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Crea utenti',
                    'en' => 'Create users',
                    'ar' => 'إنشاء المستخدمين',
                ],
                'slug' => 'users.create',
                'group' => [
                    'it' => 'Utenti',
                    'en' => 'Users',
                    'ar' => 'المستخدمون',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi utenti.',
                    'en' => 'Allows creating new users.',
                    'ar' => 'يسمح بإنشاء مستخدمين جدد.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Modifica utenti',
                    'en' => 'Update users',
                    'ar' => 'تعديل المستخدمين',
                ],
                'slug' => 'users.update',
                'group' => [
                    'it' => 'Utenti',
                    'en' => 'Users',
                    'ar' => 'المستخدمون',
                ],
                'description' => [
                    'it' => 'Consente di modificare gli utenti.',
                    'en' => 'Allows updating users.',
                    'ar' => 'يسمح بتعديل المستخدمين.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Elimina utenti',
                    'en' => 'Delete users',
                    'ar' => 'حذف المستخدمين',
                ],
                'slug' => 'users.delete',
                'group' => [
                    'it' => 'Utenti',
                    'en' => 'Users',
                    'ar' => 'المستخدمون',
                ],
                'description' => [
                    'it' => 'Consente di eliminare gli utenti.',
                    'en' => 'Allows deleting users.',
                    'ar' => 'يسمح بحذف المستخدمين.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Visualizza pagine',
                    'en' => 'View pages',
                    'ar' => 'عرض الصفحات',
                ],
                'slug' => 'pages.view',
                'group' => [
                    'it' => 'Pagine',
                    'en' => 'Pages',
                    'ar' => 'الصفحات',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare le pagine.',
                    'en' => 'Allows viewing pages.',
                    'ar' => 'يسمح بعرض الصفحات.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Crea pagine',
                    'en' => 'Create pages',
                    'ar' => 'إنشاء الصفحات',
                ],
                'slug' => 'pages.create',
                'group' => [
                    'it' => 'Pagine',
                    'en' => 'Pages',
                    'ar' => 'الصفحات',
                ],
                'description' => [
                    'it' => 'Consente di creare nuove pagine.',
                    'en' => 'Allows creating new pages.',
                    'ar' => 'يسمح بإنشاء صفحات جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica pagine',
                    'en' => 'Update pages',
                    'ar' => 'تعديل الصفحات',
                ],
                'slug' => 'pages.update',
                'group' => [
                    'it' => 'Pagine',
                    'en' => 'Pages',
                    'ar' => 'الصفحات',
                ],
                'description' => [
                    'it' => 'Consente di modificare le pagine.',
                    'en' => 'Allows updating pages.',
                    'ar' => 'يسمح بتعديل الصفحات.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina pagine',
                    'en' => 'Delete pages',
                    'ar' => 'حذف الصفحات',
                ],
                'slug' => 'pages.delete',
                'group' => [
                    'it' => 'Pagine',
                    'en' => 'Pages',
                    'ar' => 'الصفحات',
                ],
                'description' => [
                    'it' => 'Consente di eliminare le pagine.',
                    'en' => 'Allows deleting pages.',
                    'ar' => 'يسمح بحذف الصفحات.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Visualizza template email',
                    'en' => 'View email templates',
                    'ar' => 'عرض قوالب البريد',
                ],
                'slug' => 'email_templates.view',
                'group' => [
                    'it' => 'Template email',
                    'en' => 'Email templates',
                    'ar' => 'قوالب البريد',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i template email.',
                    'en' => 'Allows viewing email templates.',
                    'ar' => 'يسمح بعرض قوالب البريد.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Crea template email',
                    'en' => 'Create email templates',
                    'ar' => 'إنشاء قوالب البريد',
                ],
                'slug' => 'email_templates.create',
                'group' => [
                    'it' => 'Template email',
                    'en' => 'Email templates',
                    'ar' => 'قوالب البريد',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi template email.',
                    'en' => 'Allows creating new email templates.',
                    'ar' => 'يسمح بإنشاء قوالب بريد جديدة.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Modifica template email',
                    'en' => 'Update email templates',
                    'ar' => 'تعديل قوالب البريد',
                ],
                'slug' => 'email_templates.update',
                'group' => [
                    'it' => 'Template email',
                    'en' => 'Email templates',
                    'ar' => 'قوالب البريد',
                ],
                'description' => [
                    'it' => 'Consente di modificare i template email.',
                    'en' => 'Allows updating email templates.',
                    'ar' => 'يسمح بتعديل قوالب البريد.',
                ],
            ],
            [
                'name' => [
                    'it' => 'Elimina template email',
                    'en' => 'Delete email templates',
                    'ar' => 'حذف قوالب البريد',
                ],
                'slug' => 'email_templates.delete',
                'group' => [
                    'it' => 'Template email',
                    'en' => 'Email templates',
                    'ar' => 'قوالب البريد',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i template email.',
                    'en' => 'Allows deleting email templates.',
                    'ar' => 'يسمح بحذف قوالب البريد.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Accesso al pannello',
                    'en' => 'Admin panel access',
                    'ar' => 'الوصول إلى لوحة الإدارة',
                ],
                'slug' => 'admin.access',
                'group' => [
                    'it' => 'Pannello',
                    'en' => 'Panel',
                    'ar' => 'لوحة الإدارة',
                ],
                'description' => [
                    'it' => 'Consente l\'accesso al pannello amministrativo.',
                    'en' => 'Allows accessing the administration panel.',
                    'ar' => 'يسمح بالوصول إلى لوحة الإدارة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza ruoli',
                    'en' => 'View roles',
                    'ar' => 'عرض الأدوار',
                ],
                'slug' => 'roles.view',
                'group' => [
                    'it' => 'Ruoli',
                    'en' => 'Roles',
                    'ar' => 'الأدوار',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i ruoli.',
                    'en' => 'Allows viewing roles.',
                    'ar' => 'يسمح بعرض الأدوار.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Crea ruoli',
                    'en' => 'Create roles',
                    'ar' => 'إنشاء الأدوار',
                ],
                'slug' => 'roles.create',
                'group' => [
                    'it' => 'Ruoli',
                    'en' => 'Roles',
                    'ar' => 'الأدوار',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi ruoli.',
                    'en' => 'Allows creating new roles.',
                    'ar' => 'يسمح بإنشاء أدوار جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica ruoli',
                    'en' => 'Update roles',
                    'ar' => 'تعديل الأدوار',
                ],
                'slug' => 'roles.update',
                'group' => [
                    'it' => 'Ruoli',
                    'en' => 'Roles',
                    'ar' => 'الأدوار',
                ],
                'description' => [
                    'it' => 'Consente di modificare i ruoli.',
                    'en' => 'Allows updating roles.',
                    'ar' => 'يسمح بتعديل الأدوار.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina ruoli',
                    'en' => 'Delete roles',
                    'ar' => 'حذف الأدوار',
                ],
                'slug' => 'roles.delete',
                'group' => [
                    'it' => 'Ruoli',
                    'en' => 'Roles',
                    'ar' => 'الأدوار',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i ruoli.',
                    'en' => 'Allows deleting roles.',
                    'ar' => 'يسمح بحذف الأدوار.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza permessi',
                    'en' => 'View permissions',
                    'ar' => 'عرض الصلاحيات',
                ],
                'slug' => 'permissions.view',
                'group' => [
                    'it' => 'Permessi',
                    'en' => 'Permissions',
                    'ar' => 'الصلاحيات',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i permessi.',
                    'en' => 'Allows viewing permissions.',
                    'ar' => 'يسمح بعرض الصلاحيات.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Crea permessi',
                    'en' => 'Create permissions',
                    'ar' => 'إنشاء الصلاحيات',
                ],
                'slug' => 'permissions.create',
                'group' => [
                    'it' => 'Permessi',
                    'en' => 'Permissions',
                    'ar' => 'الصلاحيات',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi permessi.',
                    'en' => 'Allows creating new permissions.',
                    'ar' => 'يسمح بإنشاء صلاحيات جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica permessi',
                    'en' => 'Update permissions',
                    'ar' => 'تعديل الصلاحيات',
                ],
                'slug' => 'permissions.update',
                'group' => [
                    'it' => 'Permessi',
                    'en' => 'Permissions',
                    'ar' => 'الصلاحيات',
                ],
                'description' => [
                    'it' => 'Consente di modificare i permessi.',
                    'en' => 'Allows updating permissions.',
                    'ar' => 'يسمح بتعديل الصلاحيات.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina permessi',
                    'en' => 'Delete permissions',
                    'ar' => 'حذف الصلاحيات',
                ],
                'slug' => 'permissions.delete',
                'group' => [
                    'it' => 'Permessi',
                    'en' => 'Permissions',
                    'ar' => 'الصلاحيات',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i permessi.',
                    'en' => 'Allows deleting permissions.',
                    'ar' => 'يسمح بحذف الصلاحيات.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza campi personalizzati',
                    'en' => 'View custom fields',
                    'ar' => 'عرض الحقول المخصصة',
                ],
                'slug' => 'field_groups.view',
                'group' => [
                    'it' => 'Campi personalizzati',
                    'en' => 'Custom fields',
                    'ar' => 'الحقول المخصصة',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i gruppi di campi personalizzati.',
                    'en' => 'Allows viewing custom field groups.',
                    'ar' => 'يسمح بعرض مجموعات الحقول المخصصة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Crea campi personalizzati',
                    'en' => 'Create custom fields',
                    'ar' => 'إنشاء الحقول المخصصة',
                ],
                'slug' => 'field_groups.create',
                'group' => [
                    'it' => 'Campi personalizzati',
                    'en' => 'Custom fields',
                    'ar' => 'الحقول المخصصة',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi gruppi di campi personalizzati.',
                    'en' => 'Allows creating new custom field groups.',
                    'ar' => 'يسمح بإنشاء مجموعات حقول مخصصة جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica campi personalizzati',
                    'en' => 'Update custom fields',
                    'ar' => 'تعديل الحقول المخصصة',
                ],
                'slug' => 'field_groups.update',
                'group' => [
                    'it' => 'Campi personalizzati',
                    'en' => 'Custom fields',
                    'ar' => 'الحقول المخصصة',
                ],
                'description' => [
                    'it' => 'Consente di modificare i gruppi di campi personalizzati e i loro campi.',
                    'en' => 'Allows updating custom field groups and their fields.',
                    'ar' => 'يسمح بتعديل مجموعات الحقول المخصصة وحقولها.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina campi personalizzati',
                    'en' => 'Delete custom fields',
                    'ar' => 'حذف الحقول المخصصة',
                ],
                'slug' => 'field_groups.delete',
                'group' => [
                    'it' => 'Campi personalizzati',
                    'en' => 'Custom fields',
                    'ar' => 'الحقول المخصصة',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i gruppi di campi personalizzati.',
                    'en' => 'Allows deleting custom field groups.',
                    'ar' => 'يسمح بحذف مجموعات الحقول المخصصة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza tipi di blocco',
                    'en' => 'View block types',
                    'ar' => 'عرض أنواع الكتل',
                ],
                'slug' => 'block_types.view',
                'group' => [
                    'it' => 'Tipi di blocco',
                    'en' => 'Block types',
                    'ar' => 'أنواع الكتل',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i tipi di blocco.',
                    'en' => 'Allows viewing block types.',
                    'ar' => 'يسمح بعرض أنواع الكتل.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Crea tipi di blocco',
                    'en' => 'Create block types',
                    'ar' => 'إنشاء أنواع الكتل',
                ],
                'slug' => 'block_types.create',
                'group' => [
                    'it' => 'Tipi di blocco',
                    'en' => 'Block types',
                    'ar' => 'أنواع الكتل',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi tipi di blocco.',
                    'en' => 'Allows creating new block types.',
                    'ar' => 'يسمح بإنشاء أنواع كتل جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica tipi di blocco',
                    'en' => 'Update block types',
                    'ar' => 'تعديل أنواع الكتل',
                ],
                'slug' => 'block_types.update',
                'group' => [
                    'it' => 'Tipi di blocco',
                    'en' => 'Block types',
                    'ar' => 'أنواع الكتل',
                ],
                'description' => [
                    'it' => 'Consente di modificare i tipi di blocco e i loro campi.',
                    'en' => 'Allows updating block types and their fields.',
                    'ar' => 'يسمح بتعديل أنواع الكتل وحقولها.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina tipi di blocco',
                    'en' => 'Delete block types',
                    'ar' => 'حذف أنواع الكتل',
                ],
                'slug' => 'block_types.delete',
                'group' => [
                    'it' => 'Tipi di blocco',
                    'en' => 'Block types',
                    'ar' => 'أنواع الكتل',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i tipi di blocco.',
                    'en' => 'Allows deleting block types.',
                    'ar' => 'يسمح بحذف أنواع الكتل.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza media',
                    'en' => 'View media',
                    'ar' => 'عرض الوسائط',
                ],
                'slug' => 'media.view',
                'group' => [
                    'it' => 'Media',
                    'en' => 'Media',
                    'ar' => 'الوسائط',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare la libreria media.',
                    'en' => 'Allows viewing the media library.',
                    'ar' => 'يسمح بعرض مكتبة الوسائط.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Carica media',
                    'en' => 'Upload media',
                    'ar' => 'رفع الوسائط',
                ],
                'slug' => 'media.create',
                'group' => [
                    'it' => 'Media',
                    'en' => 'Media',
                    'ar' => 'الوسائط',
                ],
                'description' => [
                    'it' => 'Consente di caricare nuovi file nella libreria media.',
                    'en' => 'Allows uploading new files to the media library.',
                    'ar' => 'يسمح برفع ملفات جديدة إلى مكتبة الوسائط.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina media',
                    'en' => 'Delete media',
                    'ar' => 'حذف الوسائط',
                ],
                'slug' => 'media.delete',
                'group' => [
                    'it' => 'Media',
                    'en' => 'Media',
                    'ar' => 'الوسائط',
                ],
                'description' => [
                    'it' => 'Consente di eliminare i file dalla libreria media.',
                    'en' => 'Allows deleting files from the media library.',
                    'ar' => 'يسمح بحذف الملفات من مكتبة الوسائط.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Visualizza moduli',
                    'en' => 'View forms',
                    'ar' => 'عرض النماذج',
                ],
                'slug' => 'forms.view',
                'group' => [
                    'it' => 'Moduli',
                    'en' => 'Forms',
                    'ar' => 'النماذج',
                ],
                'description' => [
                    'it' => 'Consente di visualizzare i moduli e i loro invii.',
                    'en' => 'Allows viewing forms and their submissions.',
                    'ar' => 'يسمح بعرض النماذج وإرسالاتها.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Crea moduli',
                    'en' => 'Create forms',
                    'ar' => 'إنشاء النماذج',
                ],
                'slug' => 'forms.create',
                'group' => [
                    'it' => 'Moduli',
                    'en' => 'Forms',
                    'ar' => 'النماذج',
                ],
                'description' => [
                    'it' => 'Consente di creare nuovi moduli.',
                    'en' => 'Allows creating new forms.',
                    'ar' => 'يسمح بإنشاء نماذج جديدة.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Modifica moduli',
                    'en' => 'Update forms',
                    'ar' => 'تعديل النماذج',
                ],
                'slug' => 'forms.update',
                'group' => [
                    'it' => 'Moduli',
                    'en' => 'Forms',
                    'ar' => 'النماذج',
                ],
                'description' => [
                    'it' => 'Consente di modificare i moduli e i loro campi.',
                    'en' => 'Allows updating forms and their fields.',
                    'ar' => 'يسمح بتعديل النماذج وحقولها.',
                ],
            ],

            [
                'name' => [
                    'it' => 'Elimina moduli',
                    'en' => 'Delete forms',
                    'ar' => 'حذف النماذج',
                ],
                'slug' => 'forms.delete',
                'group' => [
                    'it' => 'Moduli',
                    'en' => 'Forms',
                    'ar' => 'النماذج',
                ],
                'description' => [
                    'it' => 'Consente di eliminare moduli e i relativi invii.',
                    'en' => 'Allows deleting forms and their submissions.',
                    'ar' => 'يسمح بحذف النماذج وإرسالاتها.',
                ],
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

                    'forms.view',
                    'forms.create',
                    'forms.update',
                    'forms.delete',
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
