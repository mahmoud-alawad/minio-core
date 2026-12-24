<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('forms', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            $table->string('title');
            $table->string('key')->unique();
            $table->text('description')->nullable();

            // draft = hidden on the frontend, active = accepts submissions.
            $table->string('status')->default('draft');

            // Message shown to the visitor after a successful submission.
            $table->string('success_message')->nullable();

            // Optional notification email + subject for new submissions.
            $table->string('notify_email')->nullable();
            $table->string('subject')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('forms');
    }
};