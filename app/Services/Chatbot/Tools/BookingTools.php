<?php

namespace App\Services\Chatbot\Tools;

use App\Http\Controllers\BookingController;
use App\Models\Aula;
use App\Models\Booking;
use App\Services\Chatbot\Support\DateParser;
use Carbon\CarbonInterface;
use DateTimeInterface;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * Tool AI untuk BOOKING AULA.
 */
class BookingTools implements ToolGroup
{
    private const TOOLS = [
        'check_booking_availability',
        'list_available_aulas',
        'create_booking',
        'get_riwayat_booking',
    ];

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
            [
                'type' => 'function',
                'function' => [
                    'name' => 'check_booking_availability',
                    'description' => 'Cek ketersediaan SATU aula spesifik pada tanggal dan sesi tertentu. JANGAN panggil tool ini jika user belum menyebut nama aula spesifik (gunakan list_available_aulas) atau belum menyebut tanggal. JANGAN panggil lagi jika user baru saja menjawab "ya"/"oke" untuk konfirmasi booking.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'aula_id' => ['type' => 'integer', 'description' => 'ID Aula (lihat DATA AULA di knowledge base)'],
                            'tanggal_booking' => ['type' => 'string', 'description' => 'Format YYYY-MM-DD (wajib dari input user atau history booking aktif)'],
                            'sesi_waktu' => ['type' => 'string', 'enum' => ['pagi', 'siang', 'seharian']],
                        ],
                        'required' => ['aula_id', 'tanggal_booking', 'sesi_waktu'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'create_booking',
                    'description' => 'Buat booking aula baru. WAJIB langsung dipanggil saat user menjawab "ya"/"oke"/"lanjut" setelah melihat format Konfirmasi booking. Jangan cek ketersediaan lagi.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'aula_id' => ['type' => 'integer'],
                            'tanggal_booking' => ['type' => 'string', 'description' => 'Format YYYY-MM-DD'],
                            'nama_penanggung_jawab' => ['type' => 'string'],
                            'keperluan' => ['type' => 'string'],
                            'jumlah_peserta' => ['type' => 'integer'],
                            'sesi_waktu' => ['type' => 'string', 'enum' => ['pagi', 'siang', 'seharian']],
                            'catatan' => ['type' => 'string'],
                        ],
                        'required' => ['aula_id', 'tanggal_booking', 'nama_penanggung_jawab', 'keperluan', 'jumlah_peserta', 'sesi_waktu'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'list_available_aulas',
                    'description' => 'Lihat status ketersediaan SEMUA aula (pagi, siang, seharian) pada tanggal tertentu. Gunakan ini jika user menanyakan aula yang kosong/ready tanpa menyebut nama aula spesifik.',
                    'parameters' => [
                        'type' => 'object',
                        'properties' => [
                            'tanggal_booking' => ['type' => 'string', 'description' => 'Format YYYY-MM-DD'],
                            'sesi_waktu' => ['type' => 'string', 'enum' => ['pagi', 'siang', 'seharian']],
                        ],
                        'required' => ['tanggal_booking'],
                    ],
                ],
            ],
            [
                'type' => 'function',
                'function' => [
                    'name' => 'get_riwayat_booking',
                    'description' => 'Lihat 5 riwayat booking terakhir milik user.',
                    'parameters' => ['type' => 'object', 'properties' => (object) []],
                ],
            ],
        ];
    }

    public function run(string $name, array &$arguments, Authenticatable $user): string
    {
        $arguments = $this->sanitizeArguments($arguments);

        try {
            return match ($name) {
                'check_booking_availability' => $this->checkAvailability($arguments, $user),
                'list_available_aulas' => $this->listAvailable($arguments, $user),
                'create_booking' => $this->createBooking($arguments, $user),
                'get_riwayat_booking' => $this->history($user),
                default => $this->fail("Fungsi tidak dikenal: {$name}"),
            };
        } catch (Throwable $e) {
            Log::error('[BookingTools] Exception', [
                'tool' => $name,
                'message' => $e->getMessage(),
                'arguments' => $this->safeLogArgs($arguments),
            ]);
            return $this->fail('Terjadi kesalahan sistem: '.$e->getMessage());
        }
    }

    public function describe(string $name, array $arguments, string $result): string
    {
        return $result;
    }

    // ── Implementasi tiap tool ───────────────────────────────────────

    private function checkAvailability(array &$arguments, Authenticatable $user): string
    {
        if ($dateError = $this->dates->resolveBookingDate($arguments)) {
            return $this->fail($dateError);
        }

        try {
            $request = $this->support->makeRequest($arguments, $user);
            $request->validate([
                'aula_id' => 'required|exists:aulas,id',
                'tanggal_booking' => 'required|date',
                'sesi_waktu' => 'required|in:pagi,siang,seharian',
            ]);
        } catch (ValidationException $e) {
            return $this->fail('Data tidak valid: '.implode(', ', $e->validator->errors()->all()));
        }

        [$controller, $method] = $this->availabilityMethod();
        $available = $method->invoke($controller, $request);

        $aula = Aula::find($arguments['aula_id']);
        $aulaName = $aula ? "{$aula->nama} (ID {$aula->id})" : "ID {$arguments['aula_id']}";
        $date = $this->dates->parse($arguments['tanggal_booking']);
        $dateLabel = $date ? $this->dates->formatIndo($date) : $arguments['tanggal_booking'];

        if ($available) {
            return json_encode([
                'success' => true,
                'available' => true,
                'aula' => $aula?->nama ?? "Aula ID {$arguments['aula_id']}",
                'aula_id' => (int) $arguments['aula_id'],
                'tanggal' => $arguments['tanggal_booking'],
                'tanggal_label' => $dateLabel,
                'sesi' => $arguments['sesi_waktu'],
                'message' => "TERSEDIA: {$aulaName} pada {$dateLabel} ({$arguments['tanggal_booking']}) sesi {$arguments['sesi_waktu']}.",
            ], JSON_UNESCAPED_UNICODE);
        }

        // Cek sesi lain yang masih kosong pada aula & tanggal yang sama sebagai saran alternatif
        $freeOtherSessions = [];
        foreach (['pagi', 'siang', 'seharian'] as $s) {
            if ($s === $arguments['sesi_waktu']) {
                continue;
            }
            $altReq = $this->support->makeRequest([
                'aula_id' => $arguments['aula_id'],
                'tanggal_booking' => $arguments['tanggal_booking'],
                'sesi_waktu' => $s,
            ], $user);

            if ($method->invoke($controller, $altReq)) {
                $freeOtherSessions[] = $s;
            }
        }

        $altNote = $freeOtherSessions !== []
            ? ' Sesi yang masih tersedia di aula ini pada tanggal tersebut: '.implode(', ', $freeOtherSessions).'.'
            : ' Semua sesi di aula ini pada tanggal tersebut sudah penuh.';

        return $this->fail("{$aulaName} sudah dibooking pada {$dateLabel} sesi {$arguments['sesi_waktu']}.{$altNote}");
    }

    private function listAvailable(array &$arguments, Authenticatable $user): string
    {
        if ($dateError = $this->dates->resolveBookingDate($arguments)) {
            return $this->fail($dateError);
        }

        try {
            return $this->listAvailableAulas($user, $arguments['tanggal_booking'], $arguments['sesi_waktu'] ?? null);
        } catch (Throwable $e) {
            Log::error('[BookingTools] list_available_aulas error', ['message' => $e->getMessage()]);
            return $this->fail('Gagal mengambil daftar aula: '.$e->getMessage());
        }
    }

    /**
     * Membuat booking dengan verifikasi database langsung.
     * Tidak mengandalkan session flash yang tidak tersedia saat dipanggil via AI.
     */
    private function createBooking(array &$arguments, Authenticatable $user): string
    {
        if ($dateError = $this->dates->resolveBookingDate($arguments)) {
            return $this->fail($dateError);
        }

        $requiredFields = ['aula_id', 'tanggal_booking', 'nama_penanggung_jawab', 'keperluan', 'jumlah_peserta', 'sesi_waktu'];
        foreach ($requiredFields as $field) {
            if (! isset($arguments[$field]) || $arguments[$field] === '' || $arguments[$field] === null) {
                return $this->fail("Data {$field} belum lengkap. Mohon lengkapi dulu.");
            }
        }

        $arguments['aula_id'] = (int) $arguments['aula_id'];
        $arguments['jumlah_peserta'] = (int) $arguments['jumlah_peserta'];

        // Cek ketersediaan dulu sebelum create
        try {
            [$controller, $method] = $this->availabilityMethod();
            $availReq = $this->support->makeRequest([
                'aula_id' => $arguments['aula_id'],
                'tanggal_booking' => $arguments['tanggal_booking'],
                'sesi_waktu' => $arguments['sesi_waktu'],
            ], $user);

            if (! $method->invoke($controller, $availReq)) {
                return $this->fail('Aula sudah dibooking pada sesi tersebut. Silakan pilih waktu lain.');
            }
        } catch (Throwable $e) {
            Log::warning('[BookingTools] Pre-check availability gagal', ['message' => $e->getMessage()]);
        }

        try {
            $startedAt = now();

            $request = $this->support->makeRequest($arguments, $user);
            $request->merge(['user_id' => $user->getAuthIdentifier()]);

            $response = (new BookingController())->store($request);

            // Handle RedirectResponse -> verifikasi langsung ke database
            if ($response instanceof \Illuminate\Http\RedirectResponse) {
                $booking = $this->findRecentBooking($user, $arguments, $startedAt);

                if ($booking) {
                    return $this->ok('Booking berhasil dibuat! Status saat ini Pending, menunggu persetujuan admin.');
                }

                $errors = session()->get('errors');
                if ($errors && method_exists($errors, 'any') && $errors->any()) {
                    return $this->fail('Booking gagal: '.implode(', ', $errors->all()));
                }

                return $this->fail('Booking gagal diproses. Pastikan semua data sudah benar.');
            }

            // Handle JsonResponse
            if ($response instanceof \Illuminate\Http\JsonResponse) {
                $data = $response->getData(true);
                if ($response->getStatusCode() >= 400 || (isset($data['success']) && $data['success'] === false)) {
                    return $this->fail($data['message'] ?? 'Booking gagal diproses.');
                }
                return $this->ok($data['message'] ?? 'Booking berhasil dibuat. Status saat ini Pending, menunggu persetujuan admin.');
            }

            // Fallback: cek DB dulu sebelum menyimpulkan
            if ($this->findRecentBooking($user, $arguments, $startedAt)) {
                return $this->ok('Booking berhasil dibuat! Status saat ini Pending, menunggu persetujuan admin.');
            }

            return $this->ok('Booking berhasil diproses. Silakan cek riwayat booking Anda.');

        } catch (ValidationException $e) {
            return $this->fail('Data booking tidak valid: '.implode(', ', $e->validator->errors()->all()));
        } catch (Throwable $e) {
            Log::error('[BookingTools] create_booking exception', [
                'message' => $e->getMessage(),
                'arguments' => $this->safeLogArgs($arguments),
            ]);
            return $this->fail('Booking gagal: '.$e->getMessage());
        }
    }

    private function history(Authenticatable $user): string
    {
        $bookings = Booking::where('user_id', $user->getAuthIdentifier())
            ->with('aula')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        if ($bookings->isEmpty()) {
            return $this->ok('Belum ada riwayat booking.');
        }

        $lines = $bookings->map(fn ($b) => '- '.($b->aula?->nama ?? 'Aula tidak ditemukan')." pada {$b->tanggal_booking} ({$b->status})")->implode("\n");

        return $this->ok("Berikut 5 riwayat booking terakhir Anda:\n".$lines);
    }

    // ── Helper ──────────────────────────────────────────────────────

    private function findRecentBooking(Authenticatable $user, array $arguments, CarbonInterface $startedAt): ?Booking
    {
        try {
            return Booking::where('user_id', $user->getAuthIdentifier())
                ->where('aula_id', $arguments['aula_id'])
                ->whereDate('tanggal_booking', $arguments['tanggal_booking'])
                ->where('sesi_waktu', $arguments['sesi_waktu'])
                ->where('created_at', '>=', $startedAt->copy()->subSeconds(60))
                ->orderBy('created_at', 'desc')
                ->first();
        } catch (Throwable $e) {
            Log::warning('[BookingTools] Verifikasi booking gagal', ['message' => $e->getMessage()]);
            return null;
        }
    }

    private function sanitizeArguments(array $arguments): array
    {
        $clean = [];

        foreach ($arguments as $key => $value) {
            if (is_object($value)) {
                if ($value instanceof \__PHP_Incomplete_Class) {
                    Log::warning('[BookingTools] Argumen objek rusak diabaikan', ['field' => $key]);
                    continue;
                }

                if ($value instanceof DateTimeInterface) {
                    $clean[$key] = $value->format('Y-m-d');
                    continue;
                }

                if (method_exists($value, '__toString')) {
                    try {
                        $clean[$key] = (string) $value;
                    } catch (Throwable $e) {
                        continue;
                    }
                    continue;
                }

                continue;
            }

            if (is_array($value)) {
                $clean[$key] = $this->sanitizeArguments($value);
                continue;
            }

            if (is_string($value) && (str_contains($value, '__PHP_Incomplete_Class') || preg_match('/O:\d+:"/', $value) === 1)) {
                Log::warning('[BookingTools] Argumen string korup diabaikan', ['field' => $key]);
                continue;
            }

            $clean[$key] = $value;
        }

        return $clean;
    }

    private function safeLogArgs(array $arguments): array
    {
        try {
            $safe = $this->sanitizeArguments($arguments);
            json_encode($safe);
            return $safe;
        } catch (Throwable $e) {
            return ['unserializable' => true];
        }
    }

    private function availabilityMethod(): array
    {
        $controller = new BookingController();
        $method = (new \ReflectionClass($controller))->getMethod('isAvailable');
        $method->setAccessible(true);

        return [$controller, $method];
    }

    private function listAvailableAulas(Authenticatable $user, string $tanggal, ?string $sesi): string
    {
        $aulas = Aula::orderBy('id')->get(['id', 'nama', 'lokasi']);

        if ($aulas->isEmpty()) {
            return $this->fail('Belum ada data aula di database.');
        }

        [$bookingController, $method] = $this->availabilityMethod();

        $sesiList = in_array($sesi, ['pagi', 'siang', 'seharian'], true)
            ? [$sesi]
            : ['pagi', 'siang', 'seharian'];

        $lines = [];
        $anyFree = false;

        foreach ($aulas as $aula) {
            $free = [];
            $booked = [];

            foreach ($sesiList as $s) {
                $request = $this->support->makeRequest([
                    'aula_id' => $aula->id,
                    'tanggal_booking' => $tanggal,
                    'sesi_waktu' => $s,
                ], $user);

                if ($method->invoke($bookingController, $request)) {
                    $free[] = $s;
                } else {
                    $booked[] = $s;
                }
            }

            if ($free !== []) {
                $anyFree = true;
                $bookedDisplay = array_filter($booked, fn ($b) => $b !== 'seharian');
                $noteBooked = (! empty($bookedDisplay) && count($sesiList) > 1)
                    ? ' (sudah terisi: '.implode(', ', $bookedDisplay).')'
                    : '';

                $lines[] = "- {$aula->nama} (ID {$aula->id}): ready sesi ".implode(', ', $free).$noteBooked;
            } else {
                $lines[] = "- {$aula->nama} (ID {$aula->id}): penuh";
            }
        }

        $date = $this->dates->parse($tanggal);
        $label = $date ? $this->dates->formatIndo($date) : $tanggal;
        $sesiLabel = count($sesiList) === 1 ? " sesi {$sesiList[0]}" : '';

        if (! $anyFree) {
            return $this->fail("Semua aula sudah dibooking pada {$label}{$sesiLabel}.");
        }

        return $this->ok("Status ketersediaan aula pada {$label}{$sesiLabel}:\n".implode("\n", $lines));
    }

    private function ok(string $message): string
    {
        return json_encode([
            'success' => true,
            'message' => $message,
        ], JSON_UNESCAPED_UNICODE);
    }

    private function fail(string $error): string
    {
        return json_encode([
            'success' => false,
            'error' => $error,
        ], JSON_UNESCAPED_UNICODE);
    }
}