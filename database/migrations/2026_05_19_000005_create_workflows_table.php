<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('workflows')) {
            Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable()->index();
            $table->string('name');
            $table->json('definition')->nullable();
            $table->string('status')->default('inactive');
            $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('workflows');
    }
};
