<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'no_telepon',
        'alamat',
        'nama_bank',
        'no_rekening',
        'atas_nama_rekening',
        'no_dana',
        'foto_profil',

        // --- PENAMBAHAN UNTUK LARAVEL SOCIALITE ---
        'provider',
        'provider_id',

        // --- PENAMBAHAN UNTUK STATUS ONLINE ---
        'last_seen', // <--- WAJIB ADA AGAR BISA DI-UPDATE

        'otp',             // <-- Tambahan baru
        'otp_expires_at',  // <-- Tambahan baru
        'saldo',

        // --- MIDTRANS CREDENTIALS PER PEKEBUN ---
        'midtrans_server_key',
        'midtrans_client_key',
        'midtrans_merchant_id',
        'midtrans_is_production',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'otp',
        'otp_expires_at',
        'midtrans_server_key',
        'provider_id',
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

            // --- WAJIB ADA AGAR BISA DIHITUNG WAKTU ---
            'last_seen' => 'datetime',
            'midtrans_is_production' => 'boolean',
            'is_akun_uji_chatbot' => 'boolean',
        ];
    }

    // --- RELASI ---

    /**
     * Relasi One-to-Many: Satu User (Admin) bisa punya banyak Konten Edukasi
     */
    public function kontenEdukasi(): HasMany
    {
        return $this->hasMany(KontenEdukasi::class);
    }

    /**
     * Relasi One-to-Many: Satu User (Petani) bisa punya banyak Produk
     */
    public function produk(): HasMany
    {
        return $this->hasMany(Produk::class);
    }

    /**
     * Relasi One-to-Many: Satu User (Konsumen) bisa punya banyak Pesanan
     */
    public function pesanan(): HasMany
    {
        return $this->hasMany(Pesanan::class);
    }

    public function devices()
    {
        return $this->hasMany(Device::class);
    }

    public function lahan(): HasMany
    {
        return $this->hasMany(Lahan::class, 'user_id');
    }

    public function informasiCuaca(): HasMany
    {
        return $this->hasMany(InformasiCuaca::class, 'user_id');
    }

    public function auditTrails(): HasMany
    {
        return $this->hasMany(AuditTrail::class, 'user_id');
    }

    public function auditLogs(): HasMany
    {
        return $this->hasMany(AuditLog::class, 'user_id');
    }

    /**
     * Accessor untuk URL foto profil (Support lokal storage & OAuth URL)
     */
    public function getFotoProfilUrlAttribute()
    {
        if (!$this->foto_profil) {
            return null;
        }

        if (preg_match('#^https?://#i', $this->foto_profil)) {
            $cleanUrl = preg_replace('/\?sz=\d+$/', '', $this->foto_profil);
            return preg_replace('/=s\d+-c$/', '=s0-c', $cleanUrl);
        }

        return asset('storage/' . $this->foto_profil);
    }

    /**
     * Otomatis normalisasi role ke: admin, admin_mnj, pekebun, user
     */
    public function setRoleAttribute($value)
    {
        if ($value === 'petani' || $value === 'pekebun durian') {
            $value = 'pekebun';
        } elseif ($value === 'konsumen') {
            $value = 'user';
        } elseif ($value === 'admin manajemen' || $value === 'admin-mnj') {
            $value = 'admin_mnj';
        }
        $this->attributes['role'] = $value;
    }

    public function getRoleAttribute($value)
    {
        if ($value === 'petani' || $value === 'pekebun durian') {
            return 'pekebun';
        } elseif ($value === 'konsumen') {
            return 'user';
        } elseif ($value === 'admin manajemen' || $value === 'admin-mnj') {
            return 'admin_mnj';
        }
        return $value;
    }

    /**
     * Kecualikan akun pekebun khusus pengujian chatbot dari daftar,
     * dashboard, dan statistik pengguna. Sengaja BUKAN global scope:
     * autentikasi token Sanctum akun uji harus tetap dapat memuat
     * pemilik tokennya untuk endpoint /api/chatbot/* baca-saja.
     */
    public function scopeBukanAkunUjiChatbot($query)
    {
        // Migration penanda berjalan sebelum kode ini (lihat trait
        // SembunyikanDataUji); tanpa cek skema per query.
        return $query->where('is_akun_uji_chatbot', false);
    }

    /** Akun khusus pengujian chatbot tidak untuk login manusia jalur apa pun. */
    public function adalahAkunUjiChatbot(): bool
    {
        return (bool) ($this->is_akun_uji_chatbot ?? false);
    }

    public function hasCustomMidtrans(): bool
    {
        return !empty($this->midtrans_server_key);
    }

    public function getMidtransServerKey(): ?string
    {
        return $this->midtrans_server_key ?: config('services.midtrans.server_key');
    }

    public function getMidtransClientKey(): ?string
    {
        return $this->midtrans_client_key ?: config('services.midtrans.client_key');
    }

    public function isMidtransProduction(): bool
    {
        if ($this->midtrans_server_key) {
            return (bool) $this->midtrans_is_production;
        }
        return (bool) config('services.midtrans.is_production', false);
    }
}