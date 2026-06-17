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
        Schema::create('message_recipients', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained('messages')->comment('Ссылка на сообщение');
            $table->foreignId('recipient_id')->constrained('recipients')->comment('Ссылка на получателя');
            $table->string('external_id')->nullable()->comment('Внешний идентификатор отправленного сообщения');
            $table->string('status')->index()->comment('Статус доставки уведомления');
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('message_recipients');
    }
};
