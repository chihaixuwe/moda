<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('agents')) {
            Schema::create('agents', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable()->index();
            $table->string('name');
            $table->string('type')->nullable();
            $table->json('config')->nullable();
            $table->string('status')->default('idle');
            $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('agents');
    }
};
