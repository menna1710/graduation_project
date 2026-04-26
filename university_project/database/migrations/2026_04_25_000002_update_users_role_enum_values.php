<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=off');
            DB::statement('ALTER TABLE users RENAME TO users_old');
            DB::statement('DROP INDEX IF EXISTS users_email_unique');

            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
                $table->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
                $table->enum('role', ['admin', 'doctor', 'student'])->default('student');
            });

            DB::statement(
                'INSERT INTO users (id, name, email, email_verified_at, password, remember_token, created_at, updated_at, department_id, level_id, group_id, role) SELECT id, name, email, email_verified_at, password, remember_token, created_at, updated_at, department_id, level_id, group_id, role FROM users_old'
            );

            Schema::dropIfExists('users_old');
            DB::statement('PRAGMA foreign_keys=on');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'doctor', 'student'])->default('student')->change();
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        if (Schema::getConnection()->getDriverName() === 'sqlite') {
            DB::statement('PRAGMA foreign_keys=off');
            DB::statement('ALTER TABLE users RENAME TO users_old');

            Schema::create('users', function (Blueprint $table) {
                $table->id();
                $table->string('name');
                $table->string('email')->unique();
                $table->timestamp('email_verified_at')->nullable();
                $table->string('password');
                $table->rememberToken();
                $table->timestamps();
                $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
                $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
                $table->foreignId('group_id')->nullable()->constrained('groups')->nullOnDelete();
                $table->enum('role', ['admin', 'staff', 'lecturer', 'student'])->default('student');
            });

            DB::statement(
                'INSERT INTO users (id, name, email, email_verified_at, password, remember_token, created_at, updated_at, department_id, level_id, group_id, role) SELECT id, name, email, email_verified_at, password, remember_token, created_at, updated_at, department_id, level_id, group_id, role FROM users_old'
            );

            Schema::dropIfExists('users_old');
            DB::statement('PRAGMA foreign_keys=on');
        } else {
            Schema::table('users', function (Blueprint $table) {
                $table->enum('role', ['admin', 'staff', 'lecturer', 'student'])->default('student')->change();
            });
        }
    }
};
