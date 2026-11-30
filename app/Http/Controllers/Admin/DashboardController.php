<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\AbsensiDetail;
use App\Models\AbsensiSesi;
use App\Models\Aula;
use App\Models\Booking;
use App\Models\User;
use App\Models\Kendaraan;
use App\Models\PajakKendaraan;
use App\Models\Surat;
use Carbon\Carbon;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    private function getStatusBadgeClasses(string $status): string
    {
        return match ($status) {
            'pending' => 'bg-yellow-100 text-yellow-800',
            'approved' => 'bg-blue-100 text-blue-800',
            'completed' => 'bg-green-100 text-green-800',
            'rejected' => 'bg-red-100 text-red-800',
            'cancelled' => 'bg-gray-100 text-gray-800',
            default => 'bg-gray-100 text-gray-800',
        };
    }

    public function index()
    {
        Booking::syncExpiredStatuses();

        // ==========================================
        // DASHBOARD UTAMA (Bisa dilihat semua role)
        // ==========================================

        // ===== STATISTIK PENGGUNA =====
        $totalUsers = User::count();
        $totalAdmins = User::where('is_admin', true)->orWhere('role', 'admin')->count();
        $activePegawai = User::where('status', 'aktif')->where(function ($q) {
            $q->where('is_admin', false)->where('role', '!=', 'admin');
        })->count();
        $inactiveAccounts = User::where('status', 'nonaktif')->count();

        // ===== STATISTIK BOOKING =====
        $totalBookings = Booking::count();
        $pendingBookings = Booking::where('status', 'pending')->count();
        $approvedBookings = Booking::where('status', 'approved')->count();
        $rejectedBookings = Booking::where('status', 'rejected')->count();
        $completedBookings = Booking::where('status', 'completed')->count();
        $cancelledBookings = Booking::where('status', 'cancelled')->count();

        // ===== STATISTIK AULA =====
        $totalAula = Aula::count();
        $activeAula = Aula::where('status_aktif', true)->count();
        $inactiveAula = Aula::where('status_aktif', false)->count();

        // ===== STATISTIK ABSENSI =====
        $totalAbsensiSesi = AbsensiSesi::count();
        $totalAbsensi = AbsensiDetail::count();
        $hadir = AbsensiDetail::where('status_kehadiran', 'hadir')->count();
        $tidak = AbsensiDetail::where('status_kehadiran', 'tidak')->count();
        $belumAbsen = AbsensiDetail::whereNull('status_kehadiran')->count();

        // ===== DETAIL STATUS ABSENSI PER SESI =====
        $absensiSesiStats = AbsensiSesi::query()
            ->withCount([
                'details as hadir_count' => fn ($q) => $q->where('status_kehadiran', 'hadir'),
                'details as tidak_count' => fn ($q) => $q->where('status_kehadiran', 'tidak'),
                'details as belum_count' => fn ($q) => $q->whereNull('status_kehadiran'),
            ])
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->limit(15)
            ->get(['id', 'nama_sesi', 'tanggal'])
            ->map(fn ($sesi) => [
                'id' => $sesi->id,
                'nama_sesi' => $sesi->nama_sesi,
                'tanggal' => $sesi->tanggal->translatedFormat('d M Y'),
                'hadir' => (int) $sesi->hadir_count,
                'tidak' => (int) $sesi->tidak_count,
                'belum' => (int) $sesi->belum_count,
            ])
            ->values();

        $izin = 0;
        $sakit = 0;
        $alpa = 0;

        // ===== STATISTIK BOOKING BULAN INI =====
        $bookingThisMonth = Booking::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();

        // ===== BOOKING TREND - 12 BULAN TERAKHIR =====
        $bookingTrend = [];
        for ($i = 11; $i >= 0; $i--) {
            $date = now()->subMonths($i);
            $count = Booking::whereMonth('created_at', $date->month)
                ->whereYear('created_at', $date->year)
                ->count();
            $bookingTrend[$date->format('M Y')] = $count;
        }

        // ===== ABSENSI DISTRIBUTION =====
        $absensiDistribution = [
            'Hadir' => $hadir,
            'Tidak Hadir' => $tidak,
            'Belum Diabsen' => $belumAbsen,
        ];

        // ===== USER DISTRIBUTION =====
        $userDistribution = [
            'Admin' => $totalAdmins,
            'Pegawai Aktif' => $activePegawai,
            'Nonaktif' => $inactiveAccounts,
        ];

        // ===== BOOKING TERBARU =====
        $recentBookings = Booking::with(['user', 'aula'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        // ===== TOP 5 USER PALING SERING HADIR & TIDAK HADIR =====
        $topHadirUsers = User::query()
            ->whereHas('absensiDetails', fn ($q) => $q->where('status_kehadiran', 'hadir'))
            ->withCount([
                'absensiDetails as hadir_count' => fn ($q) => $q->where('status_kehadiran', 'hadir'),
            ])
            ->orderByDesc('hadir_count')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'bidang', 'jabatan']);

        $topTidakHadirUsers = User::query()
            ->whereHas('absensiDetails', fn ($q) => $q->where('status_kehadiran', 'tidak'))
            ->withCount([
                'absensiDetails as tidak_hadir_count' => fn ($q) => $q->where('status_kehadiran', 'tidak'),
            ])
            ->orderByDesc('tidak_hadir_count')
            ->orderBy('name')
            ->limit(5)
            ->get(['id', 'name', 'bidang', 'jabatan']);

        // ===== KALENDER BOOKING AULA =====
        $calendarAulas = Aula::where('status_aktif', true)
            ->orderBy('nama')
            ->get(['id', 'nama', 'kapasitas', 'lokasi'])
            ->map(fn ($aula) => [
                'id' => $aula->id,
                'nama' => $aula->nama,
                'kapasitas' => $aula->kapasitas,
                'lokasi' => $aula->lokasi,
                'booking_url' => route('booking.show', $aula->id),
            ])
            ->values();

        $calendarBookings = Booking::with('aula:id,nama')
            ->whereIn('status', ['pending', 'approved'])
            ->whereBetween('tanggal_booking', [
                now()->subMonths(2)->startOfMonth()->toDateString(),
                now()->addMonths(6)->endOfMonth()->toDateString(),
            ])
            ->orderBy('tanggal_booking')
            ->get(['id', 'aula_id', 'tanggal_booking', 'nama_penanggung_jawab', 'keperluan', 'sesi_waktu', 'status'])
            ->map(fn ($booking) => [
                'id' => $booking->id,
                'aula_id' => $booking->aula_id,
                'aula_nama' => $booking->aula->nama ?? 'Aula',
                'tanggal' => Carbon::parse($booking->tanggal_booking)->format('Y-m-d'),
                'penanggung_jawab' => $booking->nama_penanggung_jawab ?? '-',
                'keperluan' => $booking->keperluan ?? '-',
                'sesi' => ucfirst($booking->sesi_waktu ?? '-'),
                'sesi_raw' => strtolower((string) ($booking->sesi_waktu ?? '')),
                'status' => $booking->status,
            ])
            ->values();

        // ===== STATISTIK KENDARAAN =====
        $totalKendaraan = Kendaraan::count();
        $kendaraanAktif = Kendaraan::where('status', 'aktif')->count();

        // Hitung jumlah pajak mendesak (sudah telat atau jatuh tempo <= 30 hari)
        $pajakMendesak = PajakKendaraan::where('status', 'belum_bayar')
            ->whereHas('kendaraan')
            ->whereDate('tanggal_jatuh_tempo', '<=', now()->addDays(30))
            ->count();

        // Ambil 10 pajak belum bayar, urut dari paling telat / paling mendekati habis
        $kendaraanMendesakList = PajakKendaraan::with(['kendaraan:id,plat_nomor,merk,pemakai,user_id,foto,status', 'kendaraan.user:id,name'])
            ->where('status', 'belum_bayar')
            ->whereHas('kendaraan')
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->take(10)
            ->get();

        $kendaraanDistribution = [
            'Aktif' => $kendaraanAktif,
            'Tidak Dipakai' => Kendaraan::where('status', 'tidak dipakai')->count(),
            'Rusak' => Kendaraan::where('status', 'rusak')->count(),
        ];

        // Add badge class helper to view
        $statusBadgeClasses = function (string $status): string {
            return match ($status) {
                'pending' => 'bg-yellow-100 text-yellow-800',
                'approved' => 'bg-blue-100 text-blue-800',
                'completed' => 'bg-green-100 text-green-800',
                'rejected' => 'bg-red-100 text-red-800',
                'cancelled' => 'bg-gray-100 text-gray-800',
                default => 'bg-gray-100 text-gray-800',
            };
        };

        return view('admin.dashboard.index', compact(
            'totalUsers',
            'totalAdmins',
            'activePegawai',
            'inactiveAccounts',
            'totalBookings',
            'pendingBookings',
            'approvedBookings',
            'rejectedBookings',
            'completedBookings',
            'cancelledBookings',
            'totalAula',
            'activeAula',
            'inactiveAula',
            'totalAbsensiSesi',
            'totalAbsensi',
            'hadir',
            'tidak',
            'belumAbsen',
            'absensiSesiStats',
            'izin',
            'sakit',
            'alpa',
            'bookingThisMonth',
            'bookingTrend',
            'absensiDistribution',
            'userDistribution',
            'recentBookings',
            'topHadirUsers',
            'topTidakHadirUsers',
            'calendarAulas',
            'calendarBookings',
            'totalKendaraan',
            'kendaraanAktif',
            'pajakMendesak',
            'kendaraanMendesakList',
            'kendaraanDistribution',
            'statusBadgeClasses'
        ));
    }

    /**
     * Dashboard khusus Pengelola Surat.
     */
    public function surat()
    {
        $suratHariIni = Surat::whereDate('created_at', now()->toDateString())->count();
        $suratMingguIni = Surat::whereBetween('created_at', [now()->startOfWeek(), now()->endOfWeek()])->count();
        $suratBulanIni = Surat::whereMonth('created_at', now()->month)
            ->whereYear('created_at', now()->year)
            ->count();
        $suratTahunIni = Surat::whereYear('created_at', now()->year)->count();

        $suratTerakhir = Surat::with('user')
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard.surat', compact(
            'suratHariIni',
            'suratMingguIni',
            'suratBulanIni',
            'suratTahunIni',
            'suratTerakhir'
        ));
    }

    /**
     * Dashboard khusus Pengelola Aula.
     */
    public function aula()
    {
        Booking::syncExpiredStatuses();

        $totalBookings = Booking::count();
        $pendingBookings = Booking::where('status', 'pending')->count();
        $approvedBookings = Booking::where('status', 'approved')->count();
        $completedBookings = Booking::where('status', 'completed')->count();

        $topAula = Aula::withCount('bookings')
            ->orderBy('bookings_count', 'desc')
            ->limit(5)
            ->get();

        $recentBookings = Booking::with(['user', 'aula'])
            ->orderBy('created_at', 'desc')
            ->limit(5)
            ->get();

        return view('admin.dashboard.aula', compact(
            'totalBookings',
            'pendingBookings',
            'approvedBookings',
            'completedBookings',
            'topAula',
            'recentBookings'
        ));
    }

    /**
     * Dashboard khusus Pengelola Absensi.
     */
    public function absensi()
    {
        $totalAbsensiSesi = AbsensiSesi::count();
        $hadir = AbsensiDetail::where('status_kehadiran', 'hadir')->count();
        $tidak = AbsensiDetail::where('status_kehadiran', 'tidak')->count();
        $belumAbsen = AbsensiDetail::whereNull('status_kehadiran')->count();

        $trenKehadiran = [];
        $trenTidakHadir = [];
        $labelTanggal = [];

        for ($i = 6; $i >= 0; $i--) {
            $date = now()->subDays($i);
            $labelTanggal[] = $date->format('d M');

            $trenKehadiran[] = AbsensiDetail::whereDate('created_at', $date->format('Y-m-d'))
                ->where('status_kehadiran', 'hadir')
                ->count();

            $trenTidakHadir[] = AbsensiDetail::whereDate('created_at', $date->format('Y-m-d'))
                ->where('status_kehadiran', 'tidak')
                ->count();
        }

        $pegawaiBelumAbsen = User::where('status', 'aktif')
            ->where(function ($q) {
                $q->where('is_admin', false)->where('role', '!=', 'admin');
            })
            ->whereDoesntHave('absensiDetails', function ($q) {
                $q->whereDate('created_at', now()->toDateString())
                    ->where('status_kehadiran', 'hadir');
            })
            ->limit(5)
            ->get();

        return view('admin.dashboard.absensi', compact(
            'totalAbsensiSesi',
            'hadir',
            'tidak',
            'belumAbsen',
            'trenKehadiran',
            'trenTidakHadir',
            'labelTanggal',
            'pegawaiBelumAbsen'
        ));
    }

    /**
     * Dashboard khusus Pengelola Kendaraan (Pajak Kendaraan).
     */
    public function kendaraan()
    {
        $totalKendaraan = Kendaraan::count();
        $kendaraanAktif = Kendaraan::where('status', 'aktif')->count();
        $kendaraanNonaktif = Kendaraan::whereIn('status', ['tidak dipakai', 'dijual', 'rusak'])->count();

        $pajakTerlambat = PajakKendaraan::where('status', 'belum_bayar')
            ->whereHas('kendaraan')
            ->whereDate('tanggal_jatuh_tempo', '<', now()->toDateString())
            ->count();

        $pajakSegera = PajakKendaraan::where('status', 'belum_bayar')
            ->whereHas('kendaraan')
            ->whereDate('tanggal_jatuh_tempo', '>=', now()->toDateString())
            ->whereDate('tanggal_jatuh_tempo', '<=', now()->addDays(30)->toDateString())
            ->count();

        $pajakSudahBayarBulanIni = PajakKendaraan::where('status', 'sudah_bayar')
            ->whereMonth('tanggal_bayar', now()->month)
            ->whereYear('tanggal_bayar', now()->year)
            ->count();

        $pajakMendesakList = PajakKendaraan::with(['kendaraan:id,plat_nomor,merk,pemakai,unit_kerja,user_id,foto,status', 'kendaraan.user:id,name'])
            ->where('status', 'belum_bayar')
            ->whereHas('kendaraan')
            ->whereDate('tanggal_jatuh_tempo', '<=', now()->addDays(30)->toDateString())
            ->orderBy('tanggal_jatuh_tempo', 'asc')
            ->limit(10)
            ->get();

        $kendaraanTerbaru = Kendaraan::with(['pajakTahunanAktif', 'pajakLimaTahunanAktif', 'user'])
            ->orderByDesc('created_at')
            ->limit(5)
            ->get();

        return view('admin.dashboard.kendaraan', compact(
            'totalKendaraan',
            'kendaraanAktif',
            'kendaraanNonaktif',
            'pajakTerlambat',
            'pajakSegera',
            'pajakSudahBayarBulanIni',
            'pajakMendesakList',
            'kendaraanTerbaru'
        ));
    }
}