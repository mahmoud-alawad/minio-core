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
        Schema::create('pages', function (Blueprint $table) {
            $table->id();
            $table->timestamps();

            // Hierarchy
            $table->foreignId('parent_id')
                ->nullable()
                ->constrained('pages')
                ->nullOnDelete();

            // Page
            $table->json('title');
            $table->json('slug')->unique();
            $table->text('content')->nullable();
            $table->json('thumbnail')->nullable();

            // SEO
            $table->json('meta_title')->nullable();
            $table->json('meta_description')->nullable();
            $table->json('meta_keywords')->nullable();
            $table->json('canonical_url')->nullable();
            $table->string('robots')->default('index,follow');

            // Publication
            $table->timestamp('published_at')->nullable();
            $table->timestamp('published_announced_at')->nullable();
            $table->string('status', 20)->default('draft');
            $table->softDeletes();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
