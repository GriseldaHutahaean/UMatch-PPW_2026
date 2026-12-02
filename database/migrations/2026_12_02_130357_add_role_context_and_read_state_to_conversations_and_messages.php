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
        if (! Schema::hasColumn('conversations', 'participant_one_role')) {
            Schema::table('conversations', function (Blueprint $table): void {
                $table->string('participant_one_role', 30)->nullable()->after('participant_one_id');
                $table->string('participant_two_role', 30)->nullable()->after('participant_two_id');
            });
        }

        if (! Schema::hasColumn('conversation_messages', 'sender_role')) {
            Schema::table('conversation_messages', function (Blueprint $table): void {
                $table->string('sender_role', 30)->nullable()->after('sender_id');
                $table->dateTime('read_at')->nullable()->after('sent_at');
            });
        }

        DB::table('conversations')->orderBy('conversation_id')->eachById(function (object $conversation): void {
            $roles = DB::table('user_roles')
                ->join('roles', 'roles.role_id', '=', 'user_roles.role_id')
                ->whereIn('user_roles.user_id', [$conversation->participant_one_id, $conversation->participant_two_id])
                ->orderBy('roles.role_id')
                ->get(['user_roles.user_id', 'roles.nama_role'])
                ->groupBy('user_id')
                ->map(fn ($userRoles) => $userRoles->first()->nama_role);

            DB::table('conversations')
                ->where('conversation_id', $conversation->conversation_id)
                ->update([
                    'participant_one_role' => $roles->get($conversation->participant_one_id),
                    'participant_two_role' => $roles->get($conversation->participant_two_id),
                ]);
        }, 1000, 'conversation_id');

        DB::table('conversation_messages')->orderBy('conversation_message_id')->eachById(function (object $message): void {
            $senderRole = DB::table('conversations')
                ->where('conversation_id', $message->conversation_id)
                ->value(DB::raw("CASE WHEN participant_one_id = {$message->sender_id} THEN participant_one_role ELSE participant_two_role END"));

            DB::table('conversation_messages')
                ->where('conversation_message_id', $message->conversation_message_id)
                ->update(['sender_role' => $senderRole]);
        }, 1000, 'conversation_message_id');

        Schema::table('conversations', function (Blueprint $table): void {
            $table->index('participant_one_id', 'conversations_participant_one_id_index');
            $table->index('participant_two_id', 'conversations_participant_two_id_index');
            $table->dropUnique('conversations_participant_one_id_participant_two_id_unique');
            $table->unique(
                ['participant_one_id', 'participant_one_role', 'participant_two_id', 'participant_two_role'],
                'conversations_participants_roles_unique'
            );
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('conversation_messages', function (Blueprint $table): void {
            $table->dropColumn(['sender_role', 'read_at']);
        });

        Schema::table('conversations', function (Blueprint $table): void {
            $table->dropUnique('conversations_participants_roles_unique');
            $table->unique(['participant_one_id', 'participant_two_id']);
            $table->dropColumn(['participant_one_role', 'participant_two_role']);
        });
    }
};
