<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('congregations', function (Blueprint $table): void {
            $table->id();
            $table->string('name', 150);
            $table->string('slug', 160)->unique();
            $table->string('neighborhood', 120)->index();
            $table->string('address', 255);
            $table->string('pastor_name', 150)->nullable();
            $table->string('phone', 30)->nullable();
            $table->text('service_schedule')->nullable();
            $table->string('maps_url', 500)->nullable();
            $table->string('photo_path', 255)->nullable();
            $table->text('description')->nullable();
            $table->boolean('is_headquarters')->default(false);
            $table->boolean('is_active')->default(true)->index();
            $table->unsignedInteger('display_order')->default(0);
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('congregations');
    }
};
