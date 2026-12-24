<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('permissions', function (Blueprint $table) {
            $table->id();

            /*
             * Translatable fields.
             */
            $table->json('name');
            $table->json('group')->nullable();
            $table->json('description')->nullable();

            /*
             * Stable system identifier.
             *
             * Example:
             * users.view
             * users.create
             * users.update
             * users.delete
             */
            $table->string('slug')->unique();

            /*
             * System permissions cannot normally
             * be deleted/modified by regular admins.
             */
            $table->boolean('is_system')->default(false);

            $table->timestamps();
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('permissions');
    }
};
