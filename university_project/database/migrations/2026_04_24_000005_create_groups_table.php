<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateGroupsTable extends Migration
{
    public function up()
    {
        Schema::create('groups', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->foreignId('level_id')->nullable()->constrained('levels')->nullOnDelete();
            $table->string('section')->nullable();
            $table->timestamps();

            $table->unique(['name', 'department_id', 'level_id'], 'groups_name_department_level_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('groups');
    }
}
