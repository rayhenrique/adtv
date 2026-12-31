<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('banners', function (Blueprint $table): void {
            $table->id();
            $table->enum('position', ['hero', 'sidebar_campaign'])->index();
            $table->string('title', 200);
            $table->string('subtitle', 300)->nullable();
            $table->string('image_path', 255);
            $table->string('link_url', 500)->nullable();
            $table->string('button_label', 60)->nullable();
            $table->boolean('open_in_new_tab')->default(false);
            $table->dateTime('starts_at')->nullable();
            $table->dateTime('ends_at')->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('banners');
    }
};
