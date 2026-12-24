<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Minio\Support\PermissionInstaller;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->unsignedBigInteger('created_by')->nullable()->index();
        });

        PermissionInstaller::install([
            'pages.only_own' => [
                'name' => ['it' => 'Solo le proprie pagine', 'en' => 'Only own pages', 'ar' => 'صفحاتي فقط'],
                'group' => ['it' => 'Pagine', 'en' => 'Pages', 'ar' => 'الصفحات'],
                'description' => ['it' => 'Limita l\'accesso alle pagine create dall\'utente.', 'en' => 'Restricts access to pages the user created.', 'ar' => 'يقيّد الوصول إلى الصفحات التي أنشأها المستخدم.'],
            ],
        ], []);
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn('created_by');
        });
    }
};
