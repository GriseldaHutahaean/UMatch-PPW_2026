<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'nama', 'email', 'password', 'google_id', 'foto_profil', 'no_hp', 'status_akun',
        'catatan_status', 'status_updated_at', 'status_updated_by', 'username_admin',
    ];

    protected $hidden = ['password', 'remember_token'];

    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(Role::class, 'user_roles', 'user_id', 'role_id')
            ->withPivot('tanggal_aktif');
    }

    public function customerProfile(): HasOne
    {
        return $this->hasOne(CustomerProfile::class, 'user_id', 'user_id');
    }

    public function umkmProfile(): HasOne
    {
        return $this->hasOne(UmkmProfile::class, 'user_id', 'user_id');
    }

    public function investorProfile(): HasOne
    {
        return $this->hasOne(InvestorProfile::class, 'user_id', 'user_id');
    }

    public function customerNotifications(): HasMany
    {
        return $this->hasMany(UserNotification::class, 'user_id', 'user_id');
    }

    public function sentConversationMessages(): HasMany
    {
        return $this->hasMany(ConversationMessage::class, 'sender_id', 'user_id');
    }

    public function statusUpdatedBy(): BelongsTo
    {
        return $this->belongsTo(self::class, 'status_updated_by', 'user_id');
    }

    public function accountLogs(): HasMany
    {
        return $this->hasMany(VerificationLog::class, 'verifiable_id', 'user_id')
            ->where('verifiable_type', 'user')
            ->latest('decided_at')
            ->latest('id');
    }

    public function hasRole(string $role): bool
    {
        return $this->roles()->where('nama_role', $role)->exists();
    }

    public function getPrimaryRole(): ?string
    {
        return $this->roles()->orderBy('roles.role_id')->value('nama_role');
    }

    /**
     * Return the administrator's display name stored on their profile.
     * Falls back to username_admin if nama is empty.
     */
    public function getAdminDisplayName(): string
    {
        if (filled($this->nama)) {
            return $this->nama;
        }

        if ($this->username_admin !== null) {
            return ucfirst($this->username_admin);
        }

        return 'Administrator';
    }

    /**
     * Return up to two uppercase initials for the administrator's avatar.
     */
    public function getAdminInitials(): string
    {
        $name = trim($this->getAdminDisplayName());
        $words = preg_split('/\s+/', $name, -1, PREG_SPLIT_NO_EMPTY);

        if (is_array($words) && count($words) >= 2) {
            return mb_strtoupper(mb_substr($words[0], 0, 1).mb_substr($words[1], 0, 1));
        }

        return mb_strtoupper(mb_substr($name, 0, 2));
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status_updated_at' => 'datetime',
        ];
    }
}
