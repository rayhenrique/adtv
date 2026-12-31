<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pages', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 180);
            $table->string('slug', 190)->unique();
            $table->string('subtitle', 300)->nullable();
            $table->longText('content');
            $table->string('cover_image_path', 255)->nullable();
            $table->enum('menu_group', ['institutional_dropdown', 'footer', 'standalone'])
                ->default('institutional_dropdown')
                ->index();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_published')->default(true)->index();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pages');
    }
};
