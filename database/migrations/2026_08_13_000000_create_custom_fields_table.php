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
        Schema::create('custom_fields', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            // Owner record (any model using the HasCustomFields trait).
            $table->morphs('model');

            // Field group the field belongs to.
            $table->string('group', 100)->index();

            // Field name (unique per model record).
            $table->string('name', 191);

            // Field value. Translatable fields store a JSON map per locale,
            // repeaters a JSON array of rows, galleries an array of paths.
            $table->json('value')->nullable();

            $table->unique(['model_type', 'model_id', 'name']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('custom_fields');
    }
};
