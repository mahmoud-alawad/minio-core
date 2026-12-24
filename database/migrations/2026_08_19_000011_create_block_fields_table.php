<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('block_fields', function (Blueprint $table) {
            $table->id();

            $table->foreignId('block_type_id')
                ->constrained('block_types')
                ->cascadeOnDelete();

            // Machine key, e.g. "title" (stored in pages.content.blocks[].data).
            $table->string('name');

            $table->string('label');
            $table->string('type');
            $table->string('placeholder')->nullable();
            $table->string('description')->nullable();

            // For "select" options: one per line, "value|Label"
            // (or just "value" when value and label match).
            $table->text('options')->nullable();

            $table->boolean('required')->default(false);
            $table->boolean('translatable')->default(false);
            $table->unsignedTinyInteger('width')->nullable();

            $table->timestamps();

            $table->unique(['block_type_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('block_fields');
    }
};
