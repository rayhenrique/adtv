<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('daily_visits', function (Blueprint $table): void {
            $table->id();
            $table->date('visit_date')->index();
            $table->string('path', 255);
            $table->unsignedBigInteger('hits')->default(0);
            $table->timestamps();

            $table->unique(['visit_date', 'path'], 'uniq_daily_visits_date_path');
            $table->index(['path', 'visit_date'], 'idx_daily_visits_path_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('daily_visits');
    }
};
