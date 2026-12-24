<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_fields', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();

            // Machine name of the field, used as the request key (e.g. "last_name").
            $table->string('name');

            // Plain-string label, consistent with the Minio Field builder.
            $table->string('label');

            $table->string('type')->default('text');
            $table->string('placeholder')->nullable();
            $table->text('description')->nullable();

            // "value|Label" pairs, one per line, for select/radio/checkbox.
            $table->text('options')->nullable();

            $table->boolean('required')->default(false);
            $table->string('class')->nullable()->after('required');
            $table->json('conditions')->nullable()->after('class');
            // Admin builder grid width (percent): 25, 33, 50, 75, 100.
            $table->unsignedTinyInteger('width')->default(100);

            $table->unsignedInteger('sort_order')->default(0);

            $table->unique(['form_id', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_fields');
    }
};
