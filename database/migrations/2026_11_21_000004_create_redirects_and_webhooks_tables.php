<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Minio\Support\PermissionInstaller;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table) {
            $table->id();
            $table->string('from_path')->unique();
            $table->string('to_path', 2048);
            $table->unsignedSmallInteger('status_code')->default(301);
            $table->unsignedInteger('hits')->default(0);
            $table->boolean('is_active')->default(true);
            $table->boolean('is_automatic')->default(false);
            $table->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('url', 2048);
            $table->text('secret')->nullable();
            $table->json('events')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamp('last_triggered_at')->nullable();
            $table->unsignedSmallInteger('last_status')->nullable();
            $table->string('last_error')->nullable();
            $table->timestamps();
        });

        $group = ['it' => 'Sistema', 'en' => 'System', 'ar' => 'النظام'];
        $permissions = [];

        foreach (['redirects' => ['Reindirizzamenti', 'Redirects', 'إعادة التوجيه'], 'webhooks' => ['Webhook', 'Webhooks', 'الويب هوك']] as $base => [$it, $en, $ar]) {
            foreach (['view' => ['Visualizza', 'View', 'عرض'], 'create' => ['Crea', 'Create', 'إنشاء'], 'update' => ['Modifica', 'Edit', 'تعديل'], 'delete' => ['Elimina', 'Delete', 'حذف']] as $action => [$aIt, $aEn, $aAr]) {
                $permissions["{$base}.{$action}"] = [
                    'name' => ['it' => "{$aIt} {$it}", 'en' => "{$aEn} {$en}", 'ar' => "{$aAr} {$ar}"],
                    'group' => $group,
                ];
            }
        }

        $permissions['pages.import'] = [
            'name' => ['it' => 'Importa pagine', 'en' => 'Import pages', 'ar' => 'استيراد الصفحات'],
            'group' => ['it' => 'Pagine', 'en' => 'Pages', 'ar' => 'الصفحات'],
        ];

        PermissionInstaller::install($permissions);
    }

    public function down(): void
    {
        Schema::dropIfExists('webhooks');
        Schema::dropIfExists('redirects');
    }
};
