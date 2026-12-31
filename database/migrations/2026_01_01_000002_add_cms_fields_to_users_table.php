<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->enum('role', ['admin', 'editor', 'correspondente'])
                ->default('correspondente')
                ->index()
                ->after('password');
            $table->foreignId('congregation_id')
                ->nullable()
                ->after('role')
                ->constrained('congregations')
                ->nullOnDelete();
            $table->string('phone', 30)->nullable()->after('congregation_id');
            $table->string('avatar_path', 255)->nullable()->after('phone');
            $table->boolean('is_active')->default(true)->index()->after('avatar_path');
            $table->timestamp('last_login_at')->nullable()->after('is_active');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('congregation_id');
            $table->dropIndex(['role']);
            $table->dropIndex(['is_active']);
            $table->dropColumn([
                'role',
                'phone',
                'avatar_path',
                'is_active',
                'last_login_at',
            ]);
        });
    }
};
