<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (! Schema::hasColumn('schedules', 'doctor_id')) {
                $table->unsignedBigInteger('doctor_id')->nullable();
            }

            if (! Schema::hasColumn('schedules', 'semester')) {
                $table->string('semester')->nullable();
            }
        });

        if (Schema::hasColumn('schedules', 'user_id') && Schema::hasColumn('schedules', 'doctor_id')) {
            DB::table('schedules')->whereNull('doctor_id')->update(['doctor_id' => DB::raw('user_id')]);
        }
    }

    public function down()
    {
        Schema::table('schedules', function (Blueprint $table) {
            if (Schema::hasColumn('schedules', 'doctor_id')) {
                $table->dropColumn('doctor_id');
            }

            if (Schema::hasColumn('schedules', 'semester')) {
                $table->dropColumn('semester');
            }
        });
    }
};
