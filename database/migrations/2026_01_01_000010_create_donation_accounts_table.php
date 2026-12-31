<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('donation_accounts', function (Blueprint $table): void {
            $table->id();
            $table->enum('type', ['bank', 'pix'])->index();
            $table->string('institution_name', 100);
            $table->string('bank_code', 20)->nullable();
            $table->string('agency', 30)->nullable();
            $table->string('account_number', 40)->nullable();
            $table->string('operation', 20)->nullable();
            $table->string('pix_key', 190)->nullable();
            $table->string('pix_key_type', 40)->nullable();
            $table->string('holder_name', 150)->nullable();
            $table->unsignedInteger('display_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('donation_accounts');
    }
};
