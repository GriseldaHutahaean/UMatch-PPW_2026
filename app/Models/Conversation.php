<?php

namespace App\Models;

<<<<<<< Updated upstream
=======
use Database\Factories\ConversationFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
>>>>>>> Stashed changes
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

<<<<<<< Updated upstream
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
=======
/**
 * Percakapan antara satu investor dan satu UMKM. Dipakai bersama oleh sisi
 * Investor dan sisi UMKM: peserta ditentukan oleh pemilik kedua profil.
 */
class Conversation extends Model
{
    /** @use HasFactory<ConversationFactory> */
    use HasFactory;

    protected $primaryKey = 'conversation_id';

    public $timestamps = false;

    protected $fillable = [
        'investor_profile_id',
        'umkm_profile_id',
    ];

    public function investorProfile(): BelongsTo
    {
        return $this->belongsTo(InvestorProfile::class, 'investor_profile_id', 'investor_profile_id');
    }

    public function umkmProfile(): BelongsTo
    {
        return $this->belongsTo(UmkmProfile::class, 'umkm_profile_id', 'umkm_profile_id');
>>>>>>> Stashed changes
    }

    public function messages(): HasMany
    {
<<<<<<< Updated upstream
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
=======
        return $this->hasMany(Message::class, 'conversation_id', 'conversation_id');
    }

    public function latestMessage(): HasOne
    {
        return $this->hasOne(Message::class, 'conversation_id', 'conversation_id')->latestOfMany('message_id');
>>>>>>> Stashed changes
    }
}
