<?php

namespace App\Models;

use App\Traits\HasNotifications;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $username
 * @property string|null $email
 * @property string|null $nip
 * @property string|null $whatsapp
 * @property string|null $password
 * @property string|null $role
 * @property array<int, string>|null $roles
 * @property string|null $bidang
 * @property string|null $jabatan
 * @property string|null $golongan
 * @property bool $is_admin
 * @property string $status
 * @property Carbon|null $email_verified_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class User extends Authenticatable
{
    use HasFactory, HasNotifications, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'nip',
        'whatsapp',
        'password',
        'role',
        'roles',
        'bidang',
        'jabatan',
        'golongan',
        'is_admin',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_admin' => 'boolean',
        'roles' => 'array',
    ];

    // ============================================================
    // HELPER METHODS (UNTUK ROLE)
    // ============================================================

    /**
     * Daftar semua role yang dimiliki user (mendukung multi-role).
     *
     * @return array<int, string>
     */
    public function getRolesList(): array
    {
        $roles = is_array($this->roles) ? $this->roles : [];

        if (empty($roles) && ! empty($this->role)) {
            $roles[] = $this->role;
        }

        if ($this->is_admin === true && ! in_array('admin', $roles, true)) {
            $roles[] = 'admin';
        }

        $roles = array_values(array_unique(array_filter($roles, fn ($r) => is_string($r) && $r !== '')));

        return ! empty($roles) ? $roles : ['user'];
    }

    /**
     * Cek apakah user memiliki salah satu dari role yang diberikan.
     *
     * @param  string|array<int, string>  $roles
     */
    public function hasRole(string|array $roles): bool
    {
        $targets = is_array($roles) ? $roles : [$roles];
        $userRoles = $this->getRolesList();

        foreach ($targets as $target) {
            if ($target === 'admin' && $this->is_admin === true) {
                return true;
            }
            if (in_array($target, $userRoles, true)) {
                return true;
            }
        }

        return false;
    }

    public function hasAnyPengelolaRole(): bool
    {
        return $this->hasRole([
            'admin',
            'pengelola_surat',
            'pengelola_aula',
            'pengelola_absensi',
            'pengelola_kendaraan',
        ]);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole('admin');
    }

    public function isPengelolaSurat(): bool
    {
        return $this->hasRole('pengelola_surat');
    }

    public function isPengelolaAula(): bool
    {
        return $this->hasRole('pengelola_aula');
    }

    public function isPengelolaAbsensi(): bool
    {
        return $this->hasRole('pengelola_absensi');
    }

    public function isPengelolaKendaraan(): bool
    {
        return $this->hasRole('pengelola_kendaraan');
    }

    public function canManageKendaraan(): bool
    {
        return $this->hasRole(['admin', 'pengelola_kendaraan']);
    }

    public function isPegawai(): bool
    {
        return $this->status === 'aktif';
    }

    public function canLogin(): bool
    {
        return ! empty($this->username)
            && ! empty($this->password)
            && $this->status === 'aktif';
    }

    // ============================================================
    // RELASI
    // ============================================================

    public function bookings()
    {
        return $this->hasMany(Booking::class);
    }

    public function absensiDetails()
    {
        return $this->hasMany(AbsensiDetail::class, 'user_id');
    }

    public function absensiSesiDibuat()
    {
        return $this->hasMany(AbsensiSesi::class, 'created_by');
    }

    public function loginHistories()
    {
        return $this->hasMany(LoginHistory::class);
    }
}