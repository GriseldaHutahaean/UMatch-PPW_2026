<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Facades\Storage;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $primaryKey = 'user_id';

    protected $fillable = [
        'nama', 'email', 'password', 'google_id', 'foto_profil', 'google_avatar',
        'foto_profil_source', 'no_hp', 'status_akun', 'catatan_status',
        'status_updated_at', 'status_updated_by', 'username_admin',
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
     * URL foto profil akun untuk halaman Investor. Foto Google dipakai langsung;
     * foto unggahan dilayani lewat rute investor.profile.photo sehingga tidak
     * bergantung pada symlink public/storage. Null berarti tampilkan inisial.
     */
    public function investorPhotoUrl(): ?string
    {
        $path = (string) $this->foto_profil;

        if ($path === '' || in_array($this->foto_profil_source, ['default', 'none'], true)) {
            return null;
        }

        if (str_starts_with($path, 'https://') || str_starts_with($path, 'http://')) {
            return $path;
        }

        if ($this->foto_profil_source === 'uploaded' && str_starts_with($path, 'investor-avatars/')) {
            return route('investor.profile.photo', ['v' => substr(md5($path), 0, 8)]);
        }

        return null;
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

    /**
     * Resolve the effective profile photo URL for the admin following priority:
     * 1. Uploaded custom photo or selected built-in avatar
     * 2. Connected Google profile photo
     * 3. Null (triggers default initials avatar)
     */
    public function getAdminProfilePhotoUrl(): ?string
    {
        $source = $this->foto_profil_source;

        if (in_array($source, ['default', 'none'], true)) {
            return null;
        }

        if (filled($this->foto_profil)) {
            $path = (string) $this->foto_profil;

            if ($source === 'avatar' || str_starts_with($path, 'images/avatars/')) {
                return asset($path);
            }

            if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return $path;
            }

            $disk = (string) config('umatch.admin_avatar_disk', 'public');
            if (Storage::disk($disk)->exists($path)) {
                return route('admin.profile.photo.show', [
                    'user' => $this->getKey(),
                    'v' => $this->updated_at?->timestamp ?? 1,
                ]);
            }
        }

        if (filled($this->google_avatar)) {
            return (string) $this->google_avatar;
        }

        return null;
    }

    /**
     * Return the effective source key for UI state ('uploaded', 'avatar', 'google', or 'default').
     */
    public function getAdminProfilePhotoSource(): string
    {
        $source = $this->foto_profil_source;

        if (in_array($source, ['default', 'none'], true)) {
            return 'default';
        }

        if (filled($this->foto_profil)) {
            $path = (string) $this->foto_profil;

            if ($source === 'avatar' || str_starts_with($path, 'images/avatars/')) {
                return 'avatar';
            }

            if ($source === 'google' || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
                return 'google';
            }

            $disk = (string) config('umatch.admin_avatar_disk', 'public');
            if (Storage::disk($disk)->exists($path)) {
                return 'uploaded';
            }
        }

        if (filled($this->google_avatar)) {
            return 'google';
        }

        return 'default';
    }

    /**
     * Return a human-readable label for the active profile photo source.
     */
    public function getAdminProfilePhotoSourceLabel(): string
    {
        return match ($this->getAdminProfilePhotoSource()) {
            'uploaded' => 'Foto Kustom',
            'avatar' => 'Avatar Bawaan',
            'google' => 'Foto Google',
            default => 'Default Inisial',
        };
    }

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'status_updated_at' => 'datetime',
        ];
    }
}
