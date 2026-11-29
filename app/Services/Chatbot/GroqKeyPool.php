<?php

namespace App\Services\Chatbot;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

/**
 * Mengelola status tiap API key Groq (sehat / cooldown / dead).
 *
 * Tugas:
 *  - Memberi tahu GroqChat key mana yang boleh dipakai sekarang (pick).
 *  - Menandai key yang kena 429 sementara (markCooldown).
 *  - Menandai key yang mati permanen / kuota habis (markDead).
 *  - Menandai key yang sukses (markHealthy).
 *
 * Status disimpan di cache PER KEY (pakai hash SHA1),
 * sehingga user lain tidak ikut kena cooldown.
 */
class GroqKeyPool
{
    private const PREFIX = 'chatbot:groq:key:';

    /** Cooldown maksimal yang boleh diset (detik) — jaga-jaga kalau retry-after aneh. */
    private const MAX_COOLDOWN = 120;

    /** Lama key dianggap "dead" secara default (detik) = 24 jam. */
    private const DEFAULT_DEAD_TTL = 86400;

    // ─────────────────────────────────────────────────────────────
    // Helper
    // ─────────────────────────────────────────────────────────────

    /** @return string[] */
    private function keys(): array
    {
        $raw = config('services.groq.keys', []);

        if (is_string($raw)) {
            $raw = explode(',', $raw);
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_filter(
            array_map(fn ($k) => is_string($k) ? trim($k) : '', $raw),
            fn (string $k) => $k !== ''
        ));
    }

    /** Hash pendek untuk menyembunyikan key asli di cache/log. */
    private function hash(string $key): string
    {
        return substr(sha1($key), 0, 12);
    }

    /** Nama cache key: chatbot:groq:key:<hash>:<suffix> */
    private function ck(string $key, string $suffix): string
    {
        return self::PREFIX . $this->hash($key) . ':' . $suffix;
    }

    // ─────────────────────────────────────────────────────────────
    // Inti
    // ─────────────────────────────────────────────────────────────

    /**
     * Pilih key yang sehat.
     *
     * Return:
     *  [
     *    'key'    => string|null,
     *    'wait'   => int,             // detik sampai key tercepat pulih
     *    'reason' => 'ok'|'cooldown'|'all_dead',
     *  ]
     */
    public function pick(): array
    {
        $keys = $this->keys();
        if (empty($keys)) {
            return ['key' => null, 'wait' => 0, 'reason' => 'all_dead'];
        }

        $now = time();
        $healthy = [];
        $soonestWait = PHP_INT_MAX;
        $allDead = true;

        foreach ($keys as $k) {
            $deadUntil = (int) Cache::get($this->ck($k, 'dead_until'), 0);
            if ($deadUntil > $now) {
                continue;
            }
            $allDead = false;

            $cooldownUntil = (int) Cache::get($this->ck($k, 'cooldown_until'), 0);
            if ($cooldownUntil > $now) {
                $soonestWait = min($soonestWait, $cooldownUntil - $now);
                continue;
            }

            $healthy[] = $k;
        }

        if (! empty($healthy)) {
            return [
                'key' => $healthy[array_rand($healthy)],
                'wait' => 0,
                'reason' => 'ok',
            ];
        }

        if ($allDead) {
            return ['key' => null, 'wait' => 0, 'reason' => 'all_dead'];
        }

        return [
            'key' => null,
            'wait' => (int) $soonestWait,
            'reason' => 'cooldown',
        ];
    }

    /** Tandai key istirahat sementara (429 RPM/TPM). */
    public function markCooldown(string $key, int $seconds): void
    {
        $seconds = max(1, min($seconds, self::MAX_COOLDOWN));
        Cache::put($this->ck($key, 'cooldown_until'), time() + $seconds, $seconds + 5);
        Log::info('[GroqKeyPool] key cooldown', [
            'hash' => $this->hash($key),
            'seconds' => $seconds,
        ]);
    }

    /** Tandai key mati permanen / kuota harian habis (401/402/403/RPD). */
    public function markDead(string $key, int $seconds = self::DEFAULT_DEAD_TTL): void
    {
        $seconds = max(1, $seconds);
        Cache::put($this->ck($key, 'dead_until'), time() + $seconds, $seconds + 60);
        Log::warning('[GroqKeyPool] key marked dead', [
            'hash' => $this->hash($key),
            'seconds' => $seconds,
        ]);
    }

    /** Tandai key sehat (200 OK) — bersihkan cooldown. */
    public function markHealthy(string $key): void
    {
        Cache::forget($this->ck($key, 'cooldown_until'));
    }

    // ─────────────────────────────────────────────────────────────
    // Admin / ops
    // ─────────────────────────────────────────────────────────────

    /**
     * Status semua key untuk ditampilkan admin.
     *
     * @return array<int, array{hash: string, cooldown_in: int, dead_in: int}>
     */
    public function status(): array
    {
        $now = time();
        $out = [];

        foreach ($this->keys() as $k) {
            $out[] = [
                'hash' => $this->hash($k),
                'cooldown_in' => max(0, (int) Cache::get($this->ck($k, 'cooldown_until'), 0) - $now),
                'dead_in' => max(0, (int) Cache::get($this->ck($k, 'dead_until'), 0) - $now),
            ];
        }

        return $out;
    }

    /** Reset paksa semua status key (cooldown & dead). */
    public function resetAll(): void
    {
        foreach ($this->keys() as $k) {
            Cache::forget($this->ck($k, 'cooldown_until'));
            Cache::forget($this->ck($k, 'dead_until'));
        }
        Log::info('[GroqKeyPool] resetAll dipanggil');
    }
}