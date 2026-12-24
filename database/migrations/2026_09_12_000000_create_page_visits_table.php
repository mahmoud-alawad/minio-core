<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    /**
     * One row per page visit on the public site, recorded by the
     * "site.track" middleware. Storing the raw path (not just a FK to
     * pages) keeps the analytics meaningful even if a page is later
     * deleted or unpublished, and lets us aggregate without joins.
     */
    public function up(): void
    {
        Schema::create('page_visits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('page_id')->nullable()->constrained('pages')->nullOnDelete();
            $table->string('path', 500)->index();
            $table->string('locale', 10)->nullable()->index();
            $table->string('referrer', 500)->nullable();
            $table->string('user_agent', 500)->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamp('visited_at')->index();
            $table->timestamps();

            $table->index(['visited_at', 'path']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('page_visits');
    }
};