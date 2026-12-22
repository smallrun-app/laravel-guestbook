<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('user_id');
            $table->string('user_name');
            $table->text('body');
            $table->timestamp('created_at');
        });

        // One row for each message written in the last hour, for the limit.
        Schema::create('recent_posts', function (Blueprint $table) {
            $table->id();
            $table->string('user_id')->index();
            $table->timestamp('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('recent_posts');
        Schema::dropIfExists('messages');
    }
};
