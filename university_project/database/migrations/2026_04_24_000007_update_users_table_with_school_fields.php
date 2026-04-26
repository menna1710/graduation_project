<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (! Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('department_id')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'level_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('level_id')->nullable();
            });
        }

        if (! Schema::hasColumn('users', 'group_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->unsignedBigInteger('group_id')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (! Schema::hasTable('users')) {
            return;
        }

        if (Schema::hasColumn('users', 'department_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('department_id');
            });
        }

        if (Schema::hasColumn('users', 'level_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('level_id');
            });
        }

        if (Schema::hasColumn('users', 'group_id')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('group_id');
            });
        }
    }
};
