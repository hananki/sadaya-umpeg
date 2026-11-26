<?php

namespace App\Http\Controllers;

use App\Events\BookingCreated;
use App\Models\Aula;
use App\Models\Booking;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Validator;

class BookingController extends Controller
{
    /**
     * Halaman utama booking (USER & ADMIN)
     */
    public function index()
    {
        Booking::syncExpiredStatuses();

        $aulas = Aula::all();

        $bulanIni = now()->month;
        $tahunIni = now()->year;

        foreach ($aulas as $aula) {
            $activeBookingsBulanIni = Booking::where('aula_id', $aula->id)
                ->whereMonth('tanggal_booking', $bulanIni)
                ->whereYear('tanggal_booking', $tahunIni)
                ->whereIn('status', ['pending', 'approved'])
                ->get(['tanggal_booking', 'nama_penanggung_jawab', 'sesi_waktu', 'keperluan']);

            // ============================================
            // 1. TANGGAL TERPAKAI & STATUS PENUH/SEBAGIAN (mini calendar)
            // ============================================
            $groupedByDate = $activeBookingsBulanIni->groupBy(fn ($b) => Carbon::parse($b->tanggal_booking)->format('Y-m-d'));

            $aula->tanggal_terpakai = $groupedByDate->keys()->values()->toArray();

            $aula->date_statuses = $groupedByDate->map(function ($items) {
                $sesis = $items->pluck('sesi_waktu')->map(fn ($s) => strtolower((string) $s))->all();
                $hasSeharian = in_array('seharian', $sesis, true);
                $hasPagi = in_array('pagi', $sesis, true);
                $hasSiang = in_array('siang', $sesis, true);

                return ($hasSeharian || ($hasPagi && $hasSiang)) ? 'full' : 'partial';
            })->toArray();

            // ============================================
            // 2. DETAIL BOOKING PER TANGGAL (untuk tooltip)
            // ============================================
            $aula->booking_map = $groupedByDate
                ->map(function ($items) {
                    return $items->map(function ($b) {
                        return [
                            'nama' => $b->nama_penanggung_jawab ?? 'Tanpa Nama',
                            'sesi' => ucfirst($b->sesi_waktu ?? '-'),
                            'keperluan' => $b->keperluan ?? '-',
                        ];
                    })->values()->toArray();
                })
                ->toArray();

            // ============================================
            // 3. DAFTAR BOOKING TERBARU (list booking)
            // ============================================
            $aula->booking_list = Booking::where('aula_id', $aula->id)
                ->whereIn('status', ['pending', 'approved'])
                ->where('tanggal_booking', '>=', now()->toDateString())
                ->orderBy('tanggal_booking', 'asc')
                ->take(5)
                ->get()
                ->map(function ($b) {
                    return [
                        'nama' => $b->nama_penanggung_jawab ?? 'Tanpa Nama',
                        'tanggal' => Carbon::parse($b->tanggal_booking)->translatedFormat('d M'),
                        'sesi' => ucfirst($b->sesi_waktu ?? '-'),
                        'keperluan' => $b->keperluan ?? '-',
                    ];
                })
                ->toArray();
        }

        return view('booking.index', compact('aulas'));
    }

    /**
     * Form booking detail aula (USER & ADMIN)
     */
    public function show(int $id)
    {
        Booking::syncExpiredStatuses();

        $aula = Aula::findOrFail($id);

        if (! $aula->status_aktif && ! $this->isUserAdmin()) {
            return redirect()->route('booking.index')->with('error', 'Aula tidak tersedia.');
        }

        return view('booking.show', compact('aula'));
    }

    /**
     * Simpan booking (USER & ADMIN)
     */
    public function store(Request $request)
    {
        Booking::syncExpiredStatuses();

        $rules = [
            'aula_id' => 'required|exists:aulas,id',
            'tanggal_booking' => 'required|date|after_or_equal:today',
            'nama_penanggung_jawab' => 'required|string|max:255',
            'keperluan' => 'required|string|max:500',
            'jumlah_peserta' => 'required|integer|min:1|max:1000',
            'sesi_waktu' => 'required|in:pagi,siang,seharian',
            'catatan' => 'nullable|string|max:500',
        ];

        $messages = [
            'tanggal_booking.after_or_equal' => 'Tanggal booking tidak boleh kurang dari hari ini.',
            'nama_penanggung_jawab.required' => 'Nama penanggung jawab wajib diisi.',
            'keperluan.required' => 'Keperluan acara wajib diisi.',
            'jumlah_peserta.min' => 'Jumlah peserta minimal 1 orang.',
            'jumlah_peserta.max' => 'Jumlah peserta melebihi kapasitas aula.',
            'sesi_waktu.required' => 'Silakan pilih sesi waktu.',
            'sesi_waktu.in' => 'Sesi waktu yang dipilih tidak valid.',
        ];

        $validator = Validator::make($request->all(), $rules, $messages);

        if ($validator->fails()) {
            return back()->withErrors($validator)->withInput();
        }

        // Cek ketersediaan
        if (! $this->isAvailable($request)) {
            return back()->with('error', 'Aula sudah dibooking pada tanggal dan sesi tersebut.')->withInput();
        }

        try {
            $booking = Booking::create([
                'user_id' => Auth::id(),
                'aula_id' => $request->aula_id,
                'tanggal_booking' => $request->tanggal_booking,
                'nama_penanggung_jawab' => $request->nama_penanggung_jawab,
                'keperluan' => $request->keperluan,
                'jumlah_peserta' => $request->jumlah_peserta,
                'sesi_waktu' => $request->sesi_waktu,
                'catatan' => $request->catatan,
                'status' => 'pending',
            ]);

            // Broadcast event untuk notifikasi
            BookingCreated::dispatch($booking);

            return redirect()->route('riwayat.index')
                ->with('success', 'Booking berhasil! Menunggu persetujuan admin.');
        } catch (\Exception $e) {
            return back()->with('error', 'Gagal booking: '.$e->getMessage())->withInput();
        }
    }

    /**
     * Cek ketersediaan (AJAX)
     */
    public function checkAvailability(Request $request)
    {
        Booking::syncExpiredStatuses();

        $validator = Validator::make($request->all(), [
            'aula_id' => 'required|exists:aulas,id',
            'tanggal_booking' => 'required|date',
            'sesi_waktu' => 'required|in:pagi,siang,seharian',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'errors' => $validator->errors(),
            ], 422);
        }

        $available = $this->isAvailable($request);

        return response()->json([
            'success' => true,
            'available' => $available,
            'message' => $available ? 'Aula tersedia' : 'Aula sudah dibooking',
        ]);
    }

    /**
     * Detail booking (USER & ADMIN)
     */
    public function detail(int $id)
    {
        $query = Booking::with(['user:id,name,email', 'aula:id,nama']);
        $query = $this->authorizeUserQuery($query);

        $booking = $query->findOrFail($id);

        return view('booking.show', compact('booking'));
    }

    /**
     * Cancel booking
     */
    public function cancel(int $id)
    {
        try {
            $query = Booking::where('status', 'pending');
            $query = $this->authorizeUserQuery($query);

            $booking = $query->findOrFail($id);
            $booking->status = 'canceled';
            $booking->save();

            return redirect()->back()
                ->with('success', 'Booking berhasil dibatalkan!');
        } catch (\Exception $e) {
            return redirect()->back()
                ->with('error', 'Gagal membatalkan booking: '.$e->getMessage());
        }
    }

    // ============ PRIVATE HELPER ============

    /**
     * Cek ketersediaan booking (helper)
     */
    private function isAvailable(Request $request): bool
    {
        if (Booking::isSessionTimePassed((string) $request->tanggal_booking, (string) $request->sesi_waktu)) {
            return false;
        }

        $query = Booking::where('aula_id', $request->aula_id)
            ->where('tanggal_booking', $request->tanggal_booking)
            ->whereIn('status', ['pending', 'approved']);

        if ($request->sesi_waktu === 'seharian') {
            return ! $query->exists();
        }

        return ! $query->where(function ($q) use ($request) {
            $q->where('sesi_waktu', $request->sesi_waktu)
                ->orWhere('sesi_waktu', 'seharian');
        })->exists();
    }
}