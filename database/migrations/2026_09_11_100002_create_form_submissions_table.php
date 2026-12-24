<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->foreignId('form_id')->constrained('forms')->cascadeOnDelete();

            // The submitted field values, keyed by the field machine name.
            $table->json('data');

            $table->string('ip', 45)->nullable();
            $table->string('user_agent')->nullable();
            $table->string('referer')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};