<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

class CreateLevelsTable extends Migration
{
    public function up()
    {
        Schema::create('levels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('department_id')->nullable()->constrained('departments')->nullOnDelete();
            $table->string('name');
            $table->tinyInteger('order')->nullable();
            $table->timestamps();

            $table->unique(['department_id', 'name'], 'levels_department_name_unique');
        });
    }

    public function down()
    {
        Schema::dropIfExists('levels');
    }
}
