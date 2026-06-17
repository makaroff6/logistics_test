<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->string('channel')->index()->comment('Канал уведомления');
            $table->string('type')->index()->comment('Тип уведомления');
            $table->longText('body')->comment('Текст сообщения');
            $table->string('hash', 36)->comment('MD5-хэш сообщения для проверки идемпотентности');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
