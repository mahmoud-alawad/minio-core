<?php

use Illuminate\Database\Migrations\Migration;
use Minio\Support\PermissionInstaller;

return new class extends Migration
{
    public function up(): void
    {
        PermissionInstaller::install([
            'activity.view' => [
                'name' => ['it' => 'Visualizza registro attività', 'en' => 'View activity log', 'ar' => 'عرض سجل النشاط'],
                'group' => ['it' => 'Sistema', 'en' => 'System', 'ar' => 'النظام'],
            ],
        ]);

        PermissionInstaller::install([
            'pages.publish' => [
                'name' => ['it' => 'Pubblica pagine', 'en' => 'Publish pages', 'ar' => 'نشر الصفحات'],
                'group' => ['it' => 'Pagine', 'en' => 'Pages', 'ar' => 'الصفحات'],
            ],
        ], ['admin', 'editor']);
    }

    public function down(): void
    {
        // Permissions are left in place: removing them would detach them from roles silently.
    }
};
