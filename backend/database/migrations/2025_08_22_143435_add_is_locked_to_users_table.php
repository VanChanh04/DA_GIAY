<?php

// Tạo migration này bằng lệnh:
// php artisan make:migration add_is_locked_to_users_table --table=users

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
        Schema::table('users', function (Blueprint $table) {
            $table->enum('is_locked', ['0', '1'])
                  ->nullable()
                  ->default(null)
                  ->after('roles')
                  ->comment('NULL=chưa set, 0=không khóa, 1=khóa');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('is_locked');
        });
    }
};