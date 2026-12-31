<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasFactory, Notifiable;

    protected $fillable = [
        'username', 'nik', 'no_hp', 'email', 'email_verified_at',
        'is_active', 'activation_token', 'activated_at',
        'name', 'role', 'kelas_id', 'password',
    ];

    protected $attributes = [
        'is_active' => true,
    ];

    protected $hidden = ['password', 'remember_token', 'activation_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'email_verified_at' => 'datetime',
            'is_active' => 'boolean',
            'activated_at' => 'datetime',
        ];
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin';
    }

    public function isMahasiswa(): bool
    {
        return $this->role === 'mahasiswa';
    }

    public function isEmailVerified(): bool
    {
        return $this->email === null || $this->email_verified_at !== null;
    }

    /** Masih memakai password yang mudah ditebak (nomor HP atau username)? */
    public function passwordMudahDitebak(string $password): bool
    {
        return in_array($password, array_filter([$this->username, $this->nik, $this->no_hp, '123456', 'password', 'password123']), true);
    }

    /** Nomor peserta untuk pendaftar umum, mis. P2701-48213. */
    public static function nomorPesertaBaru(): string
    {
        do {
            $no = 'P' . now()->format('ym') . '-' . random_int(10000, 99999);
        } while (static::where('username', $no)->exists());

        return $no;
    }

    public function kelas(): BelongsTo
    {
        return $this->belongsTo(Kelas::class);
    }

    public function pesertaUjian(): HasMany
    {
        return $this->hasMany(UjianPeserta::class);
    }

    public function scopeMahasiswa($query)
    {
        return $query->where('role', 'mahasiswa');
    }
}
