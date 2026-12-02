<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Pesan di dalam percakapan. `dibaca_pada` terisi saat penerima membukanya.
     */
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id('message_id');
            $table->foreignId('conversation_id')->constrained('conversations', 'conversation_id')->restrictOnDelete();
            $table->foreignId('sender_user_id')->constrained('users', 'user_id')->restrictOnDelete();
            $table->text('isi');
            $table->dateTime('waktu');
            $table->dateTime('dibaca_pada')->nullable();
            $table->index(['conversation_id', 'waktu']);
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
