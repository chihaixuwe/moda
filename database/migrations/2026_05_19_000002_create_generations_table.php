<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('generations')) {
            Schema::create('generations', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable()->index();
            $table->text('prompt')->nullable();
            $table->string('engine')->nullable();
            $table->string('status')->default('pending');
            $table->string('output_url')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('generations');
    }
};
