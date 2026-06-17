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
        Schema::create('message_recipient_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_recipient_id')->constrained('message_recipients')->comment('Ссылка на запись MessageRecipient');
            $table->string('status')->comment('Статус доставки уведомления');
            $table->string('error')->nullable()->comment('Сообщение об ошибке при отправке уведомления');
            $table->timestamp('created_at')->useCurrent()->comment('Дата и время создания записи лога');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_recipient_logs');
    }
};
