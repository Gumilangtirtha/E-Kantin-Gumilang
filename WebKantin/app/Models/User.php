<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Spatie\OneTimePasswords\Models\Concerns\HasOneTimePasswords;

class User extends Authenticatable
{
    use HasFactory, Notifiable, HasApiTokens, HasOneTimePasswords;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'role',
        'is_active',
        'is_verified_human',
        'verified_at',
        'verification_photo',
        'password',
        'avatar',
        'photo_profile',
    ];

    /** Peran yang dikenal sistem (Fase 6.1). */
    public const ROLE_SISWA = 'siswa';
    public const ROLE_KANTIN = 'kantin';
    public const ROLE_ADMIN = 'admin';

    public const ROLES = [self::ROLE_SISWA, self::ROLE_KANTIN, self::ROLE_ADMIN];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
            'is_verified_human' => 'boolean',
            'verified_at' => 'datetime',
        ];
    }

    /** Apakah akun ini admin platform (ditentukan konfigurasi, bukan kolom). */
    public function isPlatformAdmin(): bool
    {
        $adminEmail = strtolower(trim((string) config('finance.admin_email')));

        return $adminEmail !== '' && strtolower(trim((string) $this->email)) === $adminEmail;
    }

    /** Pemilik kantin (punya baris di tabel kantins). */
    public function isKantinOwner(): bool
    {
        return $this->role === self::ROLE_KANTIN
            && $this->kantin()->exists();
    }

    /** Path foto verifikasi wajah yang sudah dinormalisasi. */
    public function verificationPhotoPath(): ?string
    {
        $raw = trim((string) $this->verification_photo);

        if ($raw === '') {
            return null;
        }

        $raw = str_replace('\\', '/', $raw);

        if (preg_match('#^https?://#i', $raw) === 1) {
            $raw = parse_url($raw, PHP_URL_PATH) ?: '';
        }

        $raw = preg_replace('#^/storage/#', '', $raw) ?? $raw;
        $raw = preg_replace('#^public/#', '', $raw) ?? $raw;

        return ltrim($raw, '/') === '' ? null : ltrim($raw, '/');
    }

    /** URL RELATIF foto verifikasi (host-agnostik, seperti bukti refund). */
    public function verificationPhotoUrl(): ?string
    {
        $path = $this->verificationPhotoPath();

        if ($path === null) {
            return null;
        }

        $url = \Illuminate\Support\Facades\Storage::disk('public')->url($path);
        $routePath = parse_url($url, PHP_URL_PATH);

        return $routePath ?: '/storage/'.ltrim($path, '/');
    }

    /** Apakah berkas foto verifikasi benar-benar ada di disk? */
    public function hasVerificationPhoto(): bool
    {
        $path = $this->verificationPhotoPath();

        return $path !== null && \Illuminate\Support\Facades\Storage::disk('public')->exists($path);
    }

    public function addresses()
    {
        return $this->hasMany(Address::class);
    }

    public function bankAccounts()
    {
        return $this->hasMany(BankAccount::class);
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class);
    }

    /** E2EE: public key milik user (private key-nya tetap di Android Keystore). */
    public function userKey(): HasOne
    {
        return $this->hasOne(UserKey::class);
    }

    /** Fase 4: kantin yang dimiliki user ini (bila perannya pemilik kantin). */
    public function kantin(): HasOne
    {
        return $this->hasOne(Kantin::class, 'user_id');
    }
}
