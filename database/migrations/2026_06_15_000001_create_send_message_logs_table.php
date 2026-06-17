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
        Schema::create('send_message_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->comment('Ссылка на сообщение');
            $table->integer('attempts')->default(1)->comment('Количество попыток');
            $table->text('last_error')->nullable()->comment('Последняя ошибка');
            $table->timestamp('created_at')->useCurrent()->comment('Дата и время создания записи лога');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('send_message_logs');
    }
};
