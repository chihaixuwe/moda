<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up()
    {
        if (!Schema::hasTable('prompts')) {
            Schema::create('prompts', function (Blueprint $table) {
            $table->id();
            $table->integer('user_id')->nullable()->index();
            $table->text('prompt_text');
            $table->json('meta')->nullable();
            $table->timestamps();
            });
        }
    }

    public function down()
    {
        Schema::dropIfExists('prompts');
    }
};
