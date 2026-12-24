<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Minio\Support\PermissionInstaller;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_folders', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('parent_id')->nullable()->index();
            $table->timestamps();
        });

        Schema::table('media', function (Blueprint $table) {
            $table->json('alt')->nullable();
            $table->string('caption')->nullable();
            $table->unsignedInteger('width')->nullable();
            $table->unsignedInteger('height')->nullable();
            $table->decimal('focal_x', 5, 2)->nullable();
            $table->decimal('focal_y', 5, 2)->nullable();
            $table->foreignId('folder_id')->nullable()->index();
            $table->json('variants')->nullable();
        });

        PermissionInstaller::install([
            'media.update' => [
                'name' => ['it' => 'Modifica media', 'en' => 'Update media', 'ar' => 'تعديل الوسائط'],
                'group' => ['it' => 'Media', 'en' => 'Media', 'ar' => 'الوسائط'],
            ],
        ], ['admin', 'editor']);
    }

    public function down(): void
    {
        Schema::table('media', function (Blueprint $table) {
            $table->dropColumn(['alt', 'caption', 'width', 'height', 'focal_x', 'focal_y', 'folder_id', 'variants']);
        });

        Schema::dropIfExists('media_folders');
    }
};
