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
        Schema::create('roles', function (Blueprint $table) {
            $table->id();

            /*
             * Translatable fields.
             */
            $table->json('name');

            $table->json('description')
                ->nullable();

            /*
             * Stable technical identifier.
             */
            $table->string('slug')
                ->unique();

            /*
             * System roles cannot normally be removed
             * or modified by regular administrators.
             */
            $table->boolean('is_system')
                ->default(false);

            $table->timestamps();

            $table->softDeletes();

            /*
             * Useful for filtering system roles.
             */
            $table->index('is_system');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};
