<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('revisions', function (Blueprint $table) {
            $table->id();
            $table->morphs('revisionable');
            $table->foreignId('user_id')->nullable()->index();
            $table->json('snapshot');
            $table->string('checksum', 40)->index();
            $table->string('summary')->nullable();
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('activity_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('action', 32)->index();
            $table->string('subject_type')->nullable();
            $table->string('subject_id')->nullable();
            $table->string('subject_label')->nullable();
            $table->json('changes')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->nullable()->index();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::table('pages', function (Blueprint $table) {
            $table->timestamp('unpublish_at')->nullable();
            $table->json('draft')->nullable();
            $table->timestamp('draft_saved_at')->nullable();
            $table->foreignId('draft_by')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table) {
            $table->dropColumn(['unpublish_at', 'draft', 'draft_saved_at', 'draft_by']);
        });

        Schema::dropIfExists('activity_logs');
        Schema::dropIfExists('revisions');
    }
};
