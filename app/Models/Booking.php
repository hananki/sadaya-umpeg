<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

class Booking extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'aula_id',
        'tanggal_booking',
        'nama_penanggung_jawab',
        'keperluan',
        'jumlah_peserta',
        'sesi_waktu',
        'status',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function aula()
    {
        return $this->belongsTo(Aula::class);
    }

    /**
     * Selesaikan otomatis booking yang sudah disetujui namun tanggal atau jam sesinya telah lewat.
     */
    public static function syncExpiredStatuses(): int
    {
        $now = now();
        $today = $now->toDateString();
        $currentTime = $now->format('H:i:s');

        $updated = static::query()
            ->where('status', 'approved')
            ->where(function ($query) use ($today, $currentTime) {
                $query->whereDate('tanggal_booking', '<', $today);

                if ($currentTime >= '12:00:00') {
                    $query->orWhere(function ($q) use ($today, $currentTime) {
                        $q->whereDate('tanggal_booking', '=', $today)
                            ->where(function ($sesiQuery) use ($currentTime) {
                                $sesiQuery->where('sesi_waktu', 'pagi');

                                if ($currentTime >= '17:00:00') {
                                    $sesiQuery->orWhereIn('sesi_waktu', ['siang', 'seharian']);
                                }
                            });
                    });
                }
            })
            ->update(['status' => 'completed']);

        if ($updated > 0) {
            Cache::forget('booking_statistics_'.today()->format('Y-m-d'));
        }

        return $updated;
    }

    /**
     * Cek apakah sesi waktu pada tanggal tertentu sudah melewati jadwal berakhirnya.
     */
    public static function isSessionTimePassed(string $tanggal, string $sesiWaktu): bool
    {
        $now = now();
        $today = $now->toDateString();

        if ($tanggal < $today) {
            return true;
        }

        if ($tanggal > $today) {
            return false;
        }

        $currentTime = $now->format('H:i:s');

        if ($sesiWaktu === 'pagi') {
            return $currentTime >= '12:00:00';
        }

        return $currentTime >= '17:00:00';
    }
}
