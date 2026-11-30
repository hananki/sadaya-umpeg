<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ChatHistory extends Model
{
    use MassPrunable;

    /** Batas maksimal pesan tersimpan per akun agar database tetap ringan. */
    private const MAX_MESSAGES_PER_USER = 100;

    /** Umur maksimal riwayat chat sebelum dihapus otomatis (hari). */
    private const RETENTION_DAYS = 30;

    protected $fillable = [
        'session_id',
        'user_id',
        'role',
        'message',
    ];

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * Query global untuk Laravel model:prune (semua akun > 30 hari).
     */
    public function prunable(): Builder
    {
        return static::where('created_at', '<=', now()->subDays(self::RETENTION_DAYS));
    }

    /**
     * Ambil history terakhir untuk session tertentu.
     * Default 5 pasang (user + assistant) = 10 baris.
     */
    public static function recentForSession(string $sessionId, int $limit = 10): array
    {
        return static::where('session_id', $sessionId)
            ->orderBy('created_at', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn ($row) => [
                'role' => $row->role,
                'content' => $row->message,
            ])
            ->values()
            ->toArray();
    }

    /**
     * Ambil history terakhir per akun (dengan fallback session_id jika guest).
     */
    public static function recentForAccount(?int $userId, string $sessionId, int $limit = 10): array
    {
        $query = $userId !== null
            ? static::where('user_id', $userId)
            : static::where('session_id', $sessionId);

        return $query
            ->orderBy('id', 'desc')
            ->limit($limit)
            ->get()
            ->reverse()
            ->map(fn ($row) => [
                'role' => $row->role,
                'content' => $row->message,
            ])
            ->values()
            ->toArray();
    }

    /**
     * Simpan 1 baris history + jalankan pembersihan otomatis per akun & global.
     */
    public static function log(string $sessionId, string $role, string $message, ?int $userId = null): void
    {
        static::create([
            'session_id' => $sessionId,
            'user_id' => $userId,
            'role' => $role,
            'message' => $message,
        ]);

        // 1. Pembersihan otomatis PER AKUN setiap pesan user masuk
        if ($role === 'user') {
            static::pruneAccountHistory($sessionId, $userId);
        }

        // 2. Pembersihan otomatis GLOBAL semua akun (peluang 1:30 tanpa butuh cron job)
        if (random_int(1, 30) === 1) {
            static::where('created_at', '<=', now()->subDays(self::RETENTION_DAYS))->delete();
        }
    }

    /**
     * Hapus riwayat lama milik akun tertentu (> 30 hari atau melebihi 100 pesan terakhir).
     */
    public static function pruneAccountHistory(string $sessionId, ?int $userId = null): void
    {
        $baseQuery = $userId !== null
            ? static::where('user_id', $userId)
            : static::where('session_id', $sessionId);

        // Hapus yang sudah lewat 30 hari milik akun ini
        (clone $baseQuery)
            ->where('created_at', '<=', now()->subDays(self::RETENTION_DAYS))
            ->delete();

        // Sisakan maksimal 100 pesan terbaru milik akun ini
        $keepIds = (clone $baseQuery)
            ->orderByDesc('id')
            ->limit(self::MAX_MESSAGES_PER_USER)
            ->pluck('id');

        if ($keepIds->count() >= self::MAX_MESSAGES_PER_USER) {
            (clone $baseQuery)
                ->whereNotIn('id', $keepIds)
                ->delete();
        }
    }
}