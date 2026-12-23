<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Conversation extends Model
{
    protected $primaryKey = 'conversation_id';

    protected $fillable = [
        'participant_one_id',
        'participant_one_role',
        'participant_two_id',
        'participant_two_role',
        'last_message_at',
    ];

    protected function casts(): array
    {
        return ['last_message_at' => 'datetime'];
    }

    public function participantOne(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_one_id', 'user_id');
    }

    public function participantTwo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'participant_two_id', 'user_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(ConversationMessage::class, 'conversation_id', 'conversation_id')->latestOfMany('sent_at');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'conversation_id', 'conversation_id')->orderBy('sent_at');
    }

    public function otherParticipant(User $user): User
    {
        return $this->participant_one_id === $user->getKey()
            ? $this->participantTwo
            : $this->participantOne;
    }

    public function otherParticipantRole(User $user): ?string
    {
        return $this->participant_one_id === $user->getKey()
            ? $this->participant_two_role
            : $this->participant_one_role;
    }
}
