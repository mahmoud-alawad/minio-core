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
        Schema::create('email_templates', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Identification
            |--------------------------------------------------------------------------
            */

            /*
             * Stable technical identifier used by the application to
             * resolve a template (e.g. "welcome", "password_reset").
             */
            $table->string('key')
                ->unique();

            /*
             * Optional internal note describing what the template is used
             * for and where it is sent.
             */
            $table->string('description')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Content (translatable)
            |--------------------------------------------------------------------------
            */

            $table->json('subject');
            $table->json('body');
            $table->json('from_name')
                ->nullable();

            /*
            |--------------------------------------------------------------------------
            | Publication
            |--------------------------------------------------------------------------
            */

            $table->boolean('active')
                ->default(true);

            $table->timestamps();

            $table->softDeletes();

            /*
            |--------------------------------------------------------------------------
            | Indexes
            |--------------------------------------------------------------------------
            */

            $table->index('active');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('email_templates');
    }
};
