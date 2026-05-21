<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('credits')) {
            Schema::create('credits', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->index();
            $table->decimal('amount', 12, 4)->default(0);
            $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('credits');
    }
};
