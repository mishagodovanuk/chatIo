<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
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
            $table->foreignId('sender_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->foreignId('recipient_id')
                ->constrained('users')
                ->cascadeOnDelete();
            $table->text('body');
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            // Support conversation queries ordered by creation time
            $table->index(['sender_id', 'recipient_id', 'created_at'], 'messages_sender_recipient_created_at_idx');
            $table->index(['recipient_id', 'sender_id', 'created_at'], 'messages_recipient_sender_created_at_idx');
        });

        // Optimize unread messages lookup for a recipient.
        // PostgreSQL partial index keeps this small and efficient:
        DB::statement('
            CREATE INDEX messages_recipient_unread_created_at_idx
            ON messages (recipient_id, created_at)
            WHERE read_at IS NULL
        ');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::statement('DROP INDEX IF EXISTS messages_recipient_unread_created_at_idx');
        DB::statement('DROP INDEX IF EXISTS messages_sender_recipient_created_at_idx');
        DB::statement('DROP INDEX IF EXISTS messages_recipient_sender_created_at_idx');

        Schema::dropIfExists('messages');
    }
};
