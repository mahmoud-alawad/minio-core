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
        Schema::create('settings', function (Blueprint $table) {
            $table->id();

            /*
            |--------------------------------------------------------------------------
            | Key / value
            |--------------------------------------------------------------------------
            */

            /*
             * Stable technical identifier (e.g. "mail", "site", ...). The
             * value column stores an arbitrary JSON-serialisable payload so
             * a single row can hold a whole config array (SMTP settings,
             * site defaults, ...).
             */
            $table->string('key')
                ->unique();

            $table->json('value')
                ->nullable();

            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
