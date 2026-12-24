<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('field_groups', function (Blueprint $table) {
            $table->id();

            // Target model class (e.g. "Minio\Models\Page").
            $table->string('model');

            // Machine key, used as the storage key in custom_fields.group.
            $table->string('key')->unique();

            $table->string('title');
            $table->string('description')->nullable();

            // "all": applies to every record of $model.
            // "record": applies only to the record identified by location_id.
            $table->string('location_type')->default('all');
            $table->unsignedBigInteger('location_id')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('field_groups');
    }
};
