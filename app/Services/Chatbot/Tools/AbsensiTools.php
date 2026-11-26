<?php

namespace App\Services\Chatbot\Tools;

use App\Services\Chatbot\Support\DateParser;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Cache;

class AbsensiTools implements ToolGroup
{
    private const TOOLS = ['create_absensi', 'draft_absensi_batch', 'create_absensi_batch'];

    public function __construct(
        private DateParser $dates,
        private ToolSupport $support,
    ) {
    }

    public function handles(string $name): bool
    {
        return in_array($name, self::TOOLS, true);
    }

    public function definitions(): array
    {
        return [
            // ── SINGLE ─────────────────────────────────────────────
            [
                'type' => 'function',
                'function' => [
                    'name' => 'create_absensi',
                    'description' => "Buat SATU sesi absensi baru (Ice Breaking). HANYA panggil fungsi ini jika user memberikan PERINTAH JELAS untuk membuat 1 sesi (contoh: 'tolong buat sesi', 'bikin sesi baru'). "
                        . "JANGAN panggil fungsi ini jika user hanya BERTANYA 'ada sesi apa?', 'lihat sesi', atau 'riwayat sesi'. "
                        . "Kalau user minta LEBIH DARI 1 sesi sekaligus, pakai draft_absensi_batch.",
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'nama_sesi' => ['type' => 'string', 'description' => 'Nama sesi absensi (misal: Rapat Koordinasi, Ice Breaking)'],
                            'tanggal' => ['type' => 'string', 'description' => 'Format YYYY-MM-DD'],
                            'lokasi' => ['type' => 'string', 'description' => 'Lokasi pelaksanaan sesi'],
                            'catatan' => ['type' => 'string', 'description' => 'Keterangan tambahan (opsional)'],
                            'pilih_bidang' => [
                                'type' => 'array',
                                'items' => ['type' => 'string'],
                                'description' => 'Opsional. Array nama bidang (HURUF BESAR). Contoh: ["SEKRETARIAT", "KEPALA BADAN"]. Jika user memilih semua, kosongkan.',
                            ],
                            'pilih_jabatan' => [
                                'type' => 'array',
                                'items' => ['type' => 'string'],
                                'description' => 'Opsional. Array nama jabatan (HURUF BESAR).',
                            ],
                            'pilih_user_ids' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                                'description' => 'Opsional. Array ID user spesifik.',
                            ],
                        ],
                        'required' => ['nama_sesi', 'tanggal', 'lokasi'],
                    ],
                ],
            ],

            // ── DRAFT BATCH ────────────────────────────────────────
            [
                'type' => 'function',
                'function' => [
                    'name' => 'draft_absensi_batch',
                    'description' => 'Menyiapkan DRAFT (belum disimpan) untuk beberapa sesi absensi sekaligus. '
                        . 'Panggil ini saat user minta buat banyak sesi (misal "buatkan 10 sesi ice breaking 10 hari kedepan"). '
                        . 'Tool ini akan mengembalikan preview tanggal dan data yang akan dibuat. '
                        . 'JANGAN langsung panggil create_absensi_batch. Tampilkan hasil draft ini ke user, lalu tanya "Apakah data ini sudah benar? (ya/tidak)".',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'nama_sesi' => [
                                'type' => 'string',
                                'description' => 'Nama sesi (kalau user cuma sebut 1 nama, otomatis dipakai untuk semua sesi).',
                            ],
                            'tanggal_mulai' => [
                                'type' => 'string',
                                'description' => 'Tanggal sesi pertama, format YYYY-MM-DD.',
                            ],
                            'jumlah_sesi' => [
                                'type' => 'integer',
                                'description' => 'Berapa banyak sesi yang mau dibuat (misal 10).',
                            ],
                            'lokasi' => ['type' => 'string', 'description' => 'Lokasi pelaksanaan (otomatis dipakai untuk semua sesi).'],
                            'catatan' => ['type' => 'string', 'description' => 'Keterangan tambahan (opsional).'],
                            'skip_hari' => [
                                'type' => 'array',
                                'items' => ['type' => 'string', 'enum' => ['senin', 'selasa', 'rabu', 'kamis', 'jumat', 'sabtu', 'minggu']],
                                'description' => 'Opsional. Array nama hari yang TIDAK BOLEH dipakai. Contoh: ["sabtu", "minggu"] jika user minta "jangan buat di hari sabtu minggu". Atau ["senin", "rabu"] jika user minta "jangan hari senin dan rabu".',
                            ],
                            'pilih_bidang' => [
                                'type' => 'array',
                                'items' => ['type' => 'string'],
                                'description' => 'Opsional. Kosongkan jika semua pegawai.',
                            ],
                            'pilih_jabatan' => [
                                'type' => 'array',
                                'items' => ['type' => 'string'],
                                'description' => 'Opsional. Kosongkan jika semua pegawai.',
                            ],
                            'pilih_user_ids' => [
                                'type' => 'array',
                                'items' => ['type' => 'integer'],
                                'description' => 'Opsional. Kosongkan jika semua pegawai.',
                            ],
                        ],
                        'required' => ['nama_sesi', 'tanggal_mulai', 'jumlah_sesi', 'lokasi'],
                    ],
                ],
            ],

            // ── CREATE BATCH ───────────────────────────────────────
            [
                'type' => 'function',
                'function' => [
                    'name' => 'create_absensi_batch',
                    'description' => 'Eksekusi pembuatan sesi absensi dari DRAFT yang sudah dibuat. '
                        . 'HANYA panggil ini setelah user membalas "ya" / "setuju" pada preview draft sebelumnya. '
                        . 'Jangan panggil tool ini jika belum ada draft atau user belum setuju.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => (object) [],
                    ],
                ],
            ],
        ];
    }

    public function run(string $name, array &$arguments, Authenticatable $user): string
    {
        return match ($name) {
            'create_absensi' => $this->createSingle($arguments, $user),
            'draft_absensi_batch' => $this->draftBatch($arguments, $user),
            'create_absensi_batch' => $this->createBatchFromDraft($user),
            default => $this->fail("Fungsi tidak dikenal: {$name}"),
        };
    }

    public function describe(string $name, array $arguments, string $result): string
    {
        return $result;
    }

    // ── SINGLE ─────────────────────────────────────────────────────

    private function createSingle(array &$arguments, Authenticatable $user): string
    {
        if (! $this->isAuthorized($user)) {
            return $this->fail($this->roleDeniedMessage($user));
        }

        $arguments = $this->dates->normalizeOptionalDate($arguments, 'tanggal');

        try {
            $request = $this->support->makeRequest($arguments, $user);
            $response = (new \App\Http\Controllers\Admin\AbsensiController())->storeViaChatbot($request);

            $summary = $this->support->summarize($response, 'Sesi absensi berhasil dibuat.');

            if (str_starts_with($summary, 'Gagal:')) {
                return $this->fail(substr($summary, 6));
            }

            return $this->ok($summary);
        } catch (\Throwable $e) {
            return $this->fail('Gagal membuat sesi absensi: '.$e->getMessage());
        }
    }

    // ── DRAFT BATCH ────────────────────────────────────────────────

    private function draftBatch(array $arguments, Authenticatable $user): string
    {
        if (! $this->isAuthorized($user)) {
            return $this->fail($this->roleDeniedMessage($user));
        }

        $namaSesi = trim((string) ($arguments['nama_sesi'] ?? ''));
        $lokasi = trim((string) ($arguments['lokasi'] ?? ''));
        $catatan = trim((string) ($arguments['catatan'] ?? ''));
        $jumlahSesi = (int) ($arguments['jumlah_sesi'] ?? 0);
        $tanggalMulaiRaw = trim((string) ($arguments['tanggal_mulai'] ?? ''));

        if ($namaSesi === '') return $this->fail('Nama sesi belum diisi.');
        if ($lokasi === '') return $this->fail('Lokasi belum diisi.');
        if ($jumlahSesi <= 0) return $this->fail('Jumlah sesi tidak valid.');
        if ($tanggalMulaiRaw === '') return $this->fail('Tanggal mulai belum diisi.');

        $start = $this->dates->parse($tanggalMulaiRaw);
        if ($start === null) {
            return $this->fail("Tanggal '{$tanggalMulaiRaw}' tidak dikenali.");
        }

        $today = now('Asia/Jakarta')->startOfDay();
        if ($start->lt($today)) {
            return $this->fail('Tanggal mulai '.$this->dates->formatIndo($start).' sudah lewat.');
        }

        // Parsing skip_hari
        $skipHariRaw = $arguments['skip_hari'] ?? [];
        $skipHariRaw = is_array($skipHariRaw) ? $skipHariRaw : [];
        $mapHari = ['senin' => 1, 'selasa' => 2, 'rabu' => 3, 'kamis' => 4, 'jumat' => 5, 'sabtu' => 6, 'minggu' => 7];
        
        $skipDaysOfWeek = [];
        foreach ($skipHariRaw as $h) {
            $h = strtolower(trim((string) $h));
            if (isset($mapHari[$h])) $skipDaysOfWeek[] = $mapHari[$h];
        }

        // Generate tanggal (skip hari tertentu)
        $tanggalList = [];
        $currentDate = $start->copy();
        
        while (count($tanggalList) < $jumlahSesi) {
            if (in_array($currentDate->dayOfWeekIso, $skipDaysOfWeek)) {
                $currentDate->addDay();
                continue;
            }
            $tanggalList[] = $currentDate->format('Y-m-d');
            $currentDate->addDay(); // default interval 1 hari
        }

        // Simpan draft ke Cache (15 menit)
        $draftKey = 'chatbot:absensi_draft:' . $user->getAuthIdentifier();
        $draftData = [
            'nama_sesi' => $namaSesi,
            'lokasi' => $lokasi,
            'catatan' => $catatan,
            'tanggal_list' => $tanggalList,
            'pilih_bidang' => is_array($arguments['pilih_bidang'] ?? null) ? $arguments['pilih_bidang'] : [],
            'pilih_jabatan' => is_array($arguments['pilih_jabatan'] ?? null) ? $arguments['pilih_jabatan'] : [],
            'pilih_user_ids' => is_array($arguments['pilih_user_ids'] ?? null) ? $arguments['pilih_user_ids'] : [],
        ];
        Cache::put($draftKey, $draftData, now()->addMinutes(15));

        // Format preview
        $lines = [];
        foreach ($tanggalList as $i => $tgl) {
            $lines[] = ($i + 1) . ". {$tgl}";
        }
        $preview = implode("\n", $lines);

        $peserta = "Semua pegawai";
        if (!empty($draftData['pilih_bidang'])) $peserta = "Bidang: " . implode(', ', $draftData['pilih_bidang']);
        if (!empty($draftData['pilih_jabatan'])) $peserta .= " | Jabatan: " . implode(', ', $draftData['pilih_jabatan']);
        if (!empty($draftData['pilih_user_ids'])) $peserta .= " | ID Spesifik: " . implode(', ', $draftData['pilih_user_ids']);

        return $this->ok("Draft Rencana Pembuatan Sesi Absensi:\n" .
            "- Nama: {$namaSesi}\n" .
            "- Lokasi: {$lokasi}\n" .
            "- Peserta: {$peserta}\n" .
            "- Jumlah: {$jumlahSesi} sesi\n" .
            "- Tanggal:\n{$preview}\n\n" .
            "Tampilkan ringkasan ini ke user dengan rapi. Lalu tanya: \"Apakah data ini sudah benar? (ya/tidak)\". Tunggu jawaban user. " .
            "Jika user minta revisi (misal ganti tanggal/lokasi), panggil draft_absensi_batch lagi dengan data baru.");
    }

    // ── CREATE BATCH (EKSEKUSI DRAFT) ──────────────────────────────

    private function createBatchFromDraft(Authenticatable $user): string
    {
        if (! $this->isAuthorized($user)) {
            return $this->fail($this->roleDeniedMessage($user));
        }

        $draftKey = 'chatbot:absensi_draft:' . $user->getAuthIdentifier();
        $draft = Cache::get($draftKey);

        if (! $draft) {
            return $this->fail('Tidak ada draft absensi yang menunggu konfirmasi (mungkin sudah kedaluwarsa). Silakan minta user untuk membuat draft baru.');
        }

        $namaSesi = $draft['nama_sesi'];
        $lokasi = $draft['lokasi'];
        $catatan = $draft['catatan'];
        $tanggalList = $draft['tanggal_list'];
        $filter = [
            'pilih_bidang' => $draft['pilih_bidang'],
            'pilih_jabatan' => $draft['pilih_jabatan'],
            'pilih_user_ids' => $draft['pilih_user_ids'],
        ];

        $berhasil = [];
        $gagal = [];

        foreach ($tanggalList as $tgl) {
            $payload = array_merge($filter, [
                'nama_sesi' => $namaSesi,
                'tanggal' => $tgl,
                'lokasi' => $lokasi,
                'catatan' => $catatan,
            ]);

            try {
                $request = $this->support->makeRequest($payload, $user);
                $response = (new \App\Http\Controllers\Admin\AbsensiController())->storeViaChatbot($request);

                $summary = $this->support->summarize($response, 'Sesi berhasil dibuat.');

                if (str_starts_with($summary, 'Gagal:')) {
                    $gagal[] = "{$tgl}: " . substr($summary, 6);
                } else {
                    $berhasil[] = "{$tgl}";
                }
            } catch (\Throwable $e) {
                $gagal[] = "{$tgl}: {$e->getMessage()}";
            }
            $this->clearFlash();
        }

        Cache::forget($draftKey);

        $total = count($tanggalList);

        if ($berhasil === []) {
            return $this->fail("Semua ({$total}) sesi gagal dibuat:\n- " . implode("\n- ", $gagal));
        }

        $msg = count($berhasil) . " dari {$total} sesi absensi berhasil dibuat:\n- " . implode("\n- ", $berhasil);

        if ($gagal !== []) {
            $msg .= "\n\nGagal (" . count($gagal) . "):\n- " . implode("\n- ", $gagal);
        }

        return $this->ok($msg);
    }

    // ── HELPER ─────────────────────────────────────────────────────

    private function isAuthorized(Authenticatable $user): bool
    {
        return in_array($user->role ?? 'user', ['admin', 'pengelola_absensi'], true);
    }

    private function roleDeniedMessage(Authenticatable $user): string
    {
        $role = $user->role ?? 'user';
        $roleLabel = match ($role) {
            'pengelola_surat' => 'Pengelola Surat',
            'pengelola_aula' => 'Pengelola Aula',
            'user' => 'User Biasa / Pegawai',
            default => ucfirst(str_replace('_', ' ', $role)),
        };

        return "Maaf, akun Anda saat ini memiliki role {$roleLabel}, sehingga tidak memiliki akses untuk membuat sesi absensi. "
            . 'Fitur ini hanya tersedia untuk Admin dan Pengelola Absensi. Silakan hubungi Admin atau Pengelola Absensi jika Anda memerlukan bantuan.';
    }

    private function clearFlash(): void
    {
        try {
            $current = request();
            if ($current->hasSession()) {
                $current->session()->forget(['success', 'error', '_old_input']);
            }
        } catch (\Throwable $e) {
            // diamkan
        }
    }

    private function ok(string $message): string
    {
        return json_encode(['success' => true, 'message' => $message], JSON_UNESCAPED_UNICODE);
    }

    private function fail(string $error): string
    {
        return json_encode(['success' => false, 'error' => $error], JSON_UNESCAPED_UNICODE);
    }
}