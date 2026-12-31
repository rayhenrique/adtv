<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posts', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['news', 'article', 'mission', 'bible_lesson'])
                ->default('news')
                ->index();
            $table->string('title', 220);
            $table->string('slug', 240)->unique();
            $table->string('excerpt', 500)->nullable();
            $table->longText('content');
            $table->string('cover_image_path', 255)->nullable();
            $table->string('cover_caption', 255)->nullable();
            $table->foreignId('category_id')->nullable()->constrained('categories')->nullOnDelete();
            $table->foreignId('congregation_id')->nullable()->constrained('congregations')->nullOnDelete();
            $table->foreignId('author_id')->nullable()->constrained('authors')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->restrictOnDelete();
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->enum('status', ['draft', 'pending_review', 'published', 'rejected', 'archived'])
                ->default('draft')
                ->index();
            $table->text('review_notes')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('published_at')->nullable()->index();
            $table->boolean('is_hero')->default(false)->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->unsignedBigInteger('views_count')->default(0);
            $table->string('external_source_id', 120)->nullable()->unique();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['type', 'status', 'published_at'], 'idx_posts_public_feed');
            $table->index(['status', 'is_hero', 'published_at'], 'idx_posts_hero');
            $table->index(['congregation_id', 'status', 'published_at'], 'idx_posts_congregation');

            if (in_array(Schema::getConnection()->getDriverName(), ['mysql', 'mariadb'], true)) {
                $table->fullText(['title', 'excerpt'], 'idx_posts_search');
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('posts');
    }
};
