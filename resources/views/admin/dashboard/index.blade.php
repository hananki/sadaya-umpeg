@php
    $user = Auth::user();
    $isAdmin = $user?->isAdmin() ?? false;
    $currentRole = $user?->role ?? 'user';
    $canManageBooking = $isAdmin || $currentRole === 'pengelola_aula';
    $layout = $isAdmin ? 'layouts.admin' : 'layouts.user';

    // ==========================================================
    // PAJAK KENDARAAN: gabungkan per kendaraan
    // (1 kendaraan bisa punya pajak Tahunan + 5 Tahunan -> tampil 1 item)
    // ==========================================================
    $hariIni = \Carbon\Carbon::today();

    $jatuhTempoOf = fn($p) => \Carbon\Carbon::parse($p->tanggal_jatuh_tempo)->startOfDay();

    // Label jenis pajak. Sesuaikan nama kolomnya kalau di tabel pajak_kendaraan berbeda.
    $jenisLabel = function ($p) {
        $raw = strtolower((string) ($p->jenis_pajak ?? $p->jenis ?? $p->tipe_pajak ?? $p->tipe ?? ''));
        if ($raw === '') return 'Pajak';
        if (str_contains($raw, '5') || str_contains($raw, 'lima')) return 'Pajak 5 Tahunan';
        if (str_contains($raw, 'tahun')) return 'Pajak Tahunan';
        return ucfirst(str_replace('_', ' ', $raw));
    };

    // Teks + warna badge sesuai sisa hari
    $pajakInfo = function ($p) use ($hariIni, $jatuhTempoOf) {
        $due = $jatuhTempoOf($p);
        $sisa = (int) round(($due->getTimestamp() - $hariIni->getTimestamp()) / 86400);

        if ($due->lt($hariIni)) {
            return ['teks' => 'Terlambat ' . abs($sisa) . ' hari', 'badge' => 'bg-red-100 text-red-700', 'border' => 'border-l-red-500', 'due' => $due, 'sisa' => $sisa];
        }
        if ($sisa === 0) {
            return ['teks' => 'Hari ini', 'badge' => 'bg-orange-100 text-orange-700', 'border' => 'border-l-orange-500', 'due' => $due, 'sisa' => $sisa];
        }
        if ($sisa <= 7) {
            return ['teks' => $sisa . ' hr lagi', 'badge' => 'bg-amber-100 text-amber-700', 'border' => 'border-l-amber-500', 'due' => $due, 'sisa' => $sisa];
        }
        return ['teks' => $sisa . ' hr lagi', 'badge' => 'bg-blue-100 text-blue-700', 'border' => 'border-l-blue-500', 'due' => $due, 'sisa' => $sisa];
    };

    $kendaraanGroups = collect($kendaraanMendesakList ?? [])
        ->filter(fn($p) => $p->kendaraan)
        ->groupBy('kendaraan_id')
        ->map(function ($items) use ($jatuhTempoOf) {
            $items = $items->sortBy(fn($p) => $jatuhTempoOf($p)->timestamp)->values();
            return [
                'kendaraan' => $items->first()->kendaraan,
                'pajaks'    => $items,
                'terdekat'  => $items->first(),
            ];
        })
        ->sortBy(fn($g) => $jatuhTempoOf($g['terdekat'])->timestamp)
        ->take(10)
        ->values();

    $jumlahTerlambat = $kendaraanGroups->filter(fn($g) => $jatuhTempoOf($g['terdekat'])->lt($hariIni))->count();

    // Jumlah KENDARAAN (bukan jumlah record pajak) yang perlu bayar pajak.
    // Isi dari controller kalau ada ($jumlahKendaraanMendesak), kalau tidak pakai $pajakMendesak.
    $jumlahKendaraanPerluPajak = $jumlahKendaraanMendesak ?? $pajakMendesak ?? 0;
@endphp

@extends($layout)

@section('title', 'Dashboard - Sadaya Umpeg')

@section('content')
<div class="space-y-4 sm:space-y-6 bg-slate-50 min-h-screen pb-10 overflow-x-hidden">

    <!-- Header Card (Warna Navbar) -->
    <div class="bg-gradient-to-r from-green-500 via-teal-600 to-blue-600 rounded-2xl shadow-lg p-5 sm:p-8 overflow-hidden relative">
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white/10 pointer-events-none rotate-anim"></div>
        <div class="absolute bottom-0 left-0 -ml-16 -mb-16 w-48 h-48 rounded-full bg-black/10 pointer-events-none rotate-anim-reverse"></div>

        <div class="relative z-10">
            <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/20 text-white backdrop-blur-sm border border-white/25 mb-3">
                <span class="w-2 h-2 rounded-full bg-emerald-300"></span>
                Dashboard Utama
            </span>
            <h1 class="text-xl sm:text-3xl font-extrabold text-white tracking-tight drop-shadow-sm">Dashboard Sadaya Umpeg</h1>
            <p class="text-sm sm:text-base text-teal-50 mt-1.5 leading-relaxed">
                Selamat datang kembali, <strong>{{ Auth::user()->name }}</strong>! Berikut adalah ringkasan aktivitas sistem hari ini.
            </p>
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 1: Kartu Statistik                              -->
    <!-- ===================================================== -->
    <div class="grid grid-cols-2 lg:grid-cols-5 gap-3 sm:gap-5">
        <!-- Users Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Pengguna</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalUsers }}</p>
                    <p class="text-xs text-slate-400 mt-2 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-green-500"></span>
                        <span class="text-green-600 font-bold">{{ $activePegawai }}</span> aktif
                    </p>
                </div>
                <div class="bg-blue-50 p-2.5 sm:p-3 rounded-xl text-blue-600 group-hover:scale-110 transition-transform duration-300 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4.354a4 4 0 110 5.292M15 21H3v-2a6 6 0 0112 0v2zm0 0h6v-2a6 6 0 00-9-5.197M13 7a4 4 0 11-8 0 4 4 0 018 0z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Bookings Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Booking</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalBookings }}</p>
                    <p class="text-xs text-slate-400 mt-2 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-amber-500"></span>
                        <span class="text-amber-600 font-bold">{{ $pendingBookings }}</span> menunggu
                    </p>
                </div>
                <div class="bg-amber-50 p-2.5 sm:p-3 rounded-xl text-amber-600 group-hover:scale-110 transition-transform duration-300 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Kendaraan Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Kendaraan</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalKendaraan }}</p>
                    <p class="text-xs text-slate-400 mt-2 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-red-500"></span>
                        <span class="text-red-600 font-bold">{{ $jumlahKendaraanPerluPajak }}</span> perlu pajak
                    </p>
                </div>
                <div class="bg-indigo-50 p-2.5 sm:p-3 rounded-xl text-indigo-600 group-hover:scale-110 transition-transform duration-300 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 17a2 2 0 104 0m-4 0a2 2 0 104 0m0 0h2a2 2 0 002-2v-4a2 2 0 00-2-2H9m2 0V6a2 2 0 00-2-2H7a2 2 0 00-2 2v11a2 2 0 002 2h2m0 0H7m2 0h2"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Aula Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md hover:-translate-y-1 transition-all duration-300 group">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Aula</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalAula }}</p>
                    <p class="text-xs text-slate-400 mt-2 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-emerald-500"></span>
                        <span class="text-emerald-600 font-bold">{{ $activeAula }}</span> aktif
                    </p>
                </div>
                <div class="bg-purple-50 p-2.5 sm:p-3 rounded-xl text-purple-600 group-hover:scale-110 transition-transform duration-300 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"></path>
                    </svg>
                </div>
            </div>
        </div>

        <!-- Absensi Card -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 hover:shadow-md hover:-translate-y-1 transition-all duration-300 group col-span-2 lg:col-span-1">
            <div class="flex items-start justify-between gap-3">
                <div class="min-w-0">
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Absensi</p>
                    <p class="text-2xl sm:text-3xl font-extrabold text-slate-900">{{ $totalAbsensi }}</p>
                    <p class="text-xs text-slate-400 mt-2 flex items-center gap-1.5">
                        <span class="w-2 h-2 rounded-full bg-teal-500"></span>
                        <span class="text-teal-600 font-bold">{{ $hadir }}</span> hadir
                    </p>
                </div>
                <div class="bg-teal-50 p-2.5 sm:p-3 rounded-xl text-teal-600 group-hover:scale-110 transition-transform duration-300 shrink-0">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 2: Status (kiri, ditumpuk) + Pajak Kendaraan    -->
    <!-- ===================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">

        <!-- Kolom kiri: Status Booking + Status Absensi -->
        <div class="flex flex-col gap-5 lg:col-span-1">

            <!-- Booking Status Summary -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col flex-1">
                <h3 class="text-sm font-bold text-slate-800 mb-4 flex items-center gap-2">
                    <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2"></path></svg>
                    Status Booking
                </h3>
                <div class="space-y-3 flex-1">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Pending</span>
                        <span class="px-2.5 py-1 bg-amber-50 text-amber-700 border border-amber-200 rounded-lg text-xs font-bold">{{ $pendingBookings }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Approved</span>
                        <span class="px-2.5 py-1 bg-blue-50 text-blue-700 border border-blue-200 rounded-lg text-xs font-bold">{{ $approvedBookings }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Completed</span>
                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold">{{ $completedBookings }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Rejected</span>
                        <span class="px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg text-xs font-bold">{{ $rejectedBookings }}</span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Cancelled</span>
                        <span class="px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-xs font-bold">{{ $cancelledBookings }}</span>
                    </div>
                </div>
            </div>

            <!-- Absensi Status Summary (Per Sesi / Semua Sesi) -->
            <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col flex-1" x-data="absensiStatusCard()">
                <div class="flex items-center justify-between gap-2 mb-3">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-teal-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path></svg>
                        Status Absensi
                    </h3>
                    <span class="text-[11px] font-bold text-teal-700 bg-teal-50 px-2 py-0.5 rounded-md border border-teal-200 truncate"
                          x-text="selectedSesi ? selectedSesi.tanggal : 'Semua Sesi'"></span>
                </div>

                <div class="mb-4">
                    <select x-model="selectedSesiId"
                            class="w-full text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-2.5 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500">
                        <option value="">Semua Sesi (Total Keseluruhan)</option>
                        <template x-for="sesi in sessions" :key="sesi.id">
                            <option :value="sesi.id" x-text="sesi.nama_sesi + ' (' + sesi.tanggal + ')'"></option>
                        </template>
                    </select>
                </div>

                <div class="space-y-3 flex-1">
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Sudah Absen (Hadir)</span>
                        <span class="px-2.5 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold"
                              x-text="currentStats.hadir"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Sudah Absen (Tidak Hadir)</span>
                        <span class="px-2.5 py-1 bg-red-50 text-red-700 border border-red-200 rounded-lg text-xs font-bold"
                              x-text="currentStats.tidak"></span>
                    </div>
                    <div class="flex items-center justify-between">
                        <span class="text-sm text-slate-600 font-medium">Belum Diabsen</span>
                        <span class="px-2.5 py-1 bg-slate-100 text-slate-700 border border-slate-200 rounded-lg text-xs font-bold"
                              x-text="currentStats.belum"></span>
                    </div>
                </div>
            </div>
        </div>

        <!-- Kolom kanan: Pajak Kendaraan (1 kendaraan = 1 kartu, semua pajaknya di dalamnya) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col lg:col-span-2">
            <div class="flex flex-wrap items-center justify-between gap-2 mb-4">
                <div class="flex flex-wrap items-center gap-2">
                    <h3 class="text-sm font-bold text-slate-800 flex items-center gap-2">
                        <svg class="w-4 h-4 text-red-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"></path></svg>
                        Pajak Kendaraan
                    </h3>
                    @if($kendaraanGroups->count() > 0)
                        <span class="text-[11px] font-bold text-slate-600 bg-slate-100 px-2 py-0.5 rounded-md border border-slate-200">
                            {{ $kendaraanGroups->count() }} kendaraan
                        </span>
                    @endif
                    @if($jumlahTerlambat > 0)
                        <span class="text-[11px] font-bold text-red-700 bg-red-50 px-2 py-0.5 rounded-md border border-red-200">
                            {{ $jumlahTerlambat }} terlambat
                        </span>
                    @endif
                </div>
                <a href="{{ $isAdmin ? route('admin.kendaraan.index') : route('kendaraan.index') }}" class="text-teal-600 hover:text-teal-700 text-xs font-bold transition-colors">
                    Lihat Semua →
                </a>
            </div>

            @if($kendaraanGroups->count() > 0)
                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3 overflow-y-auto pr-1 flex-1 content-start max-h-96 sm:max-h-[34rem]">
                    @foreach($kendaraanGroups as $grup)
                        @php
                            $k = $grup['kendaraan'];
                            $info = $pajakInfo($grup['terdekat']);
                            $namaPemakai = $k->pemakai ?: ($k->user?->name ?: '-');
                            $fotoUrl = $k->foto_url ?? null;

                            if ($isAdmin) {
                                $detailUrl = route('admin.kendaraan.show', $k->id);
                            } else {
                                $detailUrl = \Illuminate\Support\Facades\Route::has('kendaraan.show')
                                    ? route('kendaraan.show', $k->id)
                                    : route('kendaraan.index');
                            }
                        @endphp

                        <a href="{{ $detailUrl }}"
                           class="group block rounded-xl border border-slate-200 border-l-4 {{ $info['border'] }} bg-slate-50/70 p-3 hover:bg-white hover:shadow-md transition-all">
                            <div class="flex items-start gap-3">
                                {{-- Foto kendaraan (fallback ikon jika kosong / gagal dimuat) --}}
                                <div class="relative h-14 w-14 sm:h-16 sm:w-16 shrink-0 overflow-hidden rounded-xl bg-gradient-to-br from-slate-100 to-slate-200 ring-1 ring-slate-200">
                                    @if($fotoUrl)
                                        <img src="{{ $fotoUrl }}" alt="{{ $k->merk ?: 'Kendaraan' }}" loading="lazy"
                                             class="h-full w-full object-cover"
                                             onerror="this.classList.add('hidden'); this.nextElementSibling.classList.remove('hidden');">
                                    @endif
                                    <div class="{{ $fotoUrl ? 'hidden' : '' }} absolute inset-0 flex items-center justify-center text-slate-400">
                                        <svg class="h-7 w-7" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.6" d="M9 17a2 2 0 104 0m-4 0a2 2 0 104 0m0 0h2a2 2 0 002-2v-4a2 2 0 00-2-2H9m2 0V6a2 2 0 00-2-2H7a2 2 0 00-2 2v11a2 2 0 002 2h2m0 0H7m2 0h2"></path>
                                        </svg>
                                    </div>
                                </div>

                                <div class="min-w-0 flex-1">
                                    <p class="truncate text-sm font-bold text-slate-900 group-hover:text-teal-700 transition-colors" title="{{ $k->merk }}">
                                        {{ $k->merk ?: 'Kendaraan' }}
                                    </p>
                                    <span class="mt-1 inline-block rounded-md bg-slate-800 px-2 py-0.5 text-[11px] font-bold tracking-wider text-white">
                                        {{ $k->plat_nomor ?: 'N/A' }}
                                    </span>
                                    <p class="mt-1.5 flex items-center gap-1 truncate text-xs text-slate-600" title="{{ $namaPemakai }}">
                                        <svg class="h-3.5 w-3.5 shrink-0 text-slate-400" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"></path></svg>
                                        <span class="truncate">{{ $namaPemakai }}</span>
                                    </p>
                                </div>
                            </div>

                            {{-- Semua pajak kendaraan ini (Tahunan, 5 Tahunan, dst) --}}
                            <div class="mt-3 space-y-1.5">
                                @foreach($grup['pajaks'] as $pj)
                                    @php $pi = $pajakInfo($pj); @endphp
                                    <div class="flex items-center justify-between gap-2 rounded-lg border border-slate-100 bg-white px-2.5 py-1.5">
                                        <div class="min-w-0">
                                            <p class="truncate text-[11px] font-semibold text-slate-700">{{ $jenisLabel($pj) }}</p>
                                            <p class="text-[10px] text-slate-400">Jatuh tempo {{ $pi['due']->format('d/m/Y') }}</p>
                                        </div>
                                        <span class="shrink-0 whitespace-nowrap rounded-md px-2 py-0.5 text-[10px] font-bold {{ $pi['badge'] }}">
                                            {{ $pi['teks'] }}
                                        </span>
                                    </div>
                                @endforeach
                            </div>
                        </a>
                    @endforeach
                </div>
            @else
                <div class="flex flex-1 flex-col items-center justify-center py-10 text-slate-400 bg-slate-50 rounded-xl border border-dashed border-slate-200">
                    <svg class="w-10 h-10 mb-2 text-emerald-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    <span class="text-xs font-medium">Semua pajak aman</span>
                </div>
            @endif
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 3: Kalender Booking Aula                        -->
    <!-- ===================================================== -->
    <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5" x-data="aulaBookingCalendar()">
        <div class="flex flex-col lg:flex-row lg:items-center lg:justify-between gap-4 mb-5">
            <div>
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-teal-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                    </svg>
                    Kalender Booking Aula
                </h3>
                <p class="text-xs text-slate-500 mt-0.5">Pilih tanggal untuk melihat aula yang kosong dan sudah dibooking.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                <select x-model="selectedAulaId" class="w-full sm:w-auto text-xs font-semibold text-slate-700 bg-slate-50 border border-slate-200 rounded-lg px-3 py-2 focus:outline-none focus:ring-2 focus:ring-teal-500">
                    <option value="">Semua Aula ({{ $calendarAulas->count() }})</option>
                    @foreach($calendarAulas as $aulaItem)
                        <option value="{{ $aulaItem['id'] }}">{{ $aulaItem['nama'] }}</option>
                    @endforeach
                </select>

                <div class="inline-flex items-center bg-slate-100 rounded-lg p-1 gap-1">
                    <button type="button" @click="prevMonth()" class="px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-white rounded-md transition">&lt;</button>
                    <span class="px-3 py-1 text-xs font-bold text-slate-800 min-w-[125px] text-center" x-text="monthLabel"></span>
                    <button type="button" @click="nextMonth()" class="px-2.5 py-1 text-xs font-bold text-slate-700 hover:bg-white rounded-md transition">&gt;</button>
                </div>

                <button type="button" @click="goToday()" class="px-3 py-2 text-xs font-bold text-teal-700 bg-teal-50 hover:bg-teal-100 border border-teal-200 rounded-lg transition">
                    Hari Ini
                </button>
            </div>
        </div>

        <div class="grid grid-cols-1 xl:grid-cols-3 gap-6">
            <!-- Grid Kalender -->
            <div class="xl:col-span-2">
                <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center mb-2">
                    <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 py-1">SEN</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 py-1">SEL</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 py-1">RAB</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 py-1">KAM</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-slate-500 py-1">JUM</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-rose-500 py-1">SAB</div>
                    <div class="text-[10px] sm:text-[11px] font-bold text-rose-500 py-1">MIN</div>
                </div>

                <div class="grid grid-cols-7 gap-1 sm:gap-1.5">
                    <template x-for="blank in leadingBlanks" :key="'blank-' + blank">
                        <div class="h-14 sm:h-20 rounded-xl bg-slate-50/60 border border-slate-100"></div>
                    </template>

                    <template x-for="day in daysInMonth" :key="day.dateStr">
                        <button type="button"
                                @click="selectedDate = day.dateStr"
                                :class="[
                                    'h-14 sm:h-20 p-1 sm:p-2 rounded-xl border text-left flex flex-col justify-between transition-all',
                                    selectedDate === day.dateStr ? 'ring-2 ring-teal-500 border-teal-500 shadow-sm' : 'border-slate-200 hover:border-teal-300',
                                    day.status === 'full' ? 'bg-rose-50/80' : (day.status === 'partial' ? 'bg-amber-50/80' : 'bg-emerald-50/60')
                                ]">
                            <div class="flex items-center justify-between w-full">
                                <span class="text-xs sm:text-sm font-bold"
                                      :class="day.isToday ? 'bg-teal-600 text-white px-1.5 py-0.5 rounded-md' : 'text-slate-800'"
                                      x-text="day.day"></span>
                                <span class="w-2 h-2 rounded-full"
                                      :class="day.status === 'full' ? 'bg-rose-500' : (day.status === 'partial' ? 'bg-amber-500' : 'bg-emerald-500')"></span>
                            </div>

                            <div class="hidden sm:block text-[10px] font-semibold leading-tight truncate w-full">
                                <template x-if="day.bookedCount === 0">
                                    <span class="text-emerald-700" x-text="day.availableCount + ' kosong'"></span>
                                </template>
                                <template x-if="day.bookedCount > 0">
                                    <span :class="day.availableCount === 0 ? 'text-rose-700' : 'text-amber-700'"
                                          x-text="day.bookedCount + ' book · ' + day.availableCount + ' kosong'"></span>
                                </template>
                            </div>
                        </button>
                    </template>
                </div>

                <!-- Legend -->
                <div class="flex flex-wrap items-center gap-4 mt-4 pt-3 border-t border-slate-100 text-xs text-slate-600">
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-emerald-500"></span> Semua Aula Kosong
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-amber-500"></span> Sebagian Dibooking
                    </span>
                    <span class="inline-flex items-center gap-1.5">
                        <span class="w-2.5 h-2.5 rounded-full bg-rose-500"></span> Semua Aula Dibooking
                    </span>
                </div>
            </div>

            <!-- Detail Tanggal Terpilih -->
            <div class="bg-slate-50 rounded-2xl border border-slate-200 p-4 flex flex-col gap-4">
                <div class="flex items-center justify-between border-b border-slate-200 pb-3">
                    <div>
                        <p class="text-[11px] font-bold uppercase tracking-wider text-slate-400">Detail Tanggal</p>
                        <h4 class="text-sm font-extrabold text-slate-800 mt-0.5" x-text="selectedDateFormatted"></h4>
                    </div>
                    <a href="{{ route('booking.index') }}" class="text-xs font-bold text-teal-600 hover:text-teal-700">
                        Booking Aula →
                    </a>
                </div>

                <!-- Aula Sudah Dibooking -->
                <div>
                    <p class="text-xs font-bold text-rose-700 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span>Aula Dibooking</span>
                        <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700" x-text="selectedDayDetails.bookings.length"></span>
                    </p>
                    <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                        <template x-if="selectedDayDetails.bookings.length === 0">
                            <p class="text-xs text-slate-500 bg-white rounded-xl border border-dashed border-slate-200 p-3 text-center">
                                Belum ada booking pada tanggal ini.
                            </p>
                        </template>
                        <template x-for="b in selectedDayDetails.bookings" :key="b.id">
                            <div class="bg-white rounded-xl border border-rose-200 p-3 shadow-xs">
                                <div class="flex items-center justify-between gap-2">
                                    <p class="text-xs font-bold text-slate-900" x-text="b.aula_nama"></p>
                                    <span class="px-2 py-0.5 text-[10px] font-bold rounded-md uppercase"
                                          :class="b.status === 'approved' ? 'bg-blue-100 text-blue-700' : 'bg-amber-100 text-amber-700'"
                                          x-text="b.status"></span>
                                </div>
                                <p class="text-[11px] text-slate-600 mt-1">
                                    <span class="font-semibold" x-text="b.sesi"></span> · <span x-text="b.penanggung_jawab"></span>
                                </p>
                                <p class="text-[11px] text-slate-500 truncate mt-0.5" x-text="b.keperluan"></p>
                            </div>
                        </template>
                    </div>
                </div>

                <!-- Aula Kosong -->
                <div>
                    <p class="text-xs font-bold text-emerald-700 uppercase tracking-wider mb-2 flex items-center justify-between">
                        <span>Aula Kosong / Tersedia</span>
                        <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700" x-text="selectedDayDetails.availableAulas.length"></span>
                    </p>
                    <div class="space-y-2 max-h-44 overflow-y-auto pr-1">
                        <template x-if="selectedDayDetails.availableAulas.length === 0">
                            <p class="text-xs text-slate-500 bg-white rounded-xl border border-dashed border-slate-200 p-3 text-center">
                                Tidak ada aula kosong pada tanggal ini.
                            </p>
                        </template>
                        <template x-for="aula in selectedDayDetails.availableAulas" :key="aula.id">
                            <div class="bg-white rounded-xl border border-emerald-200 p-3 flex items-center justify-between gap-2">
                                <div class="min-w-0">
                                    <p class="text-xs font-bold text-slate-900" x-text="aula.nama"></p>
                                    <p class="text-[11px] text-slate-500" x-text="aula.available_label + ' · Kapasitas ' + aula.kapasitas + ' org' + (aula.lokasi ? ' · ' + aula.lokasi : '')"></p>
                                </div>
                                <a :href="aula.booking_url"
                                   class="px-2.5 py-1.5 text-[11px] font-bold bg-emerald-600 hover:bg-emerald-700 text-white rounded-lg transition shrink-0">
                                    Booking
                                </a>
                            </div>
                        </template>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 4: Top Absensi                                  -->
    <!-- ===================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-5">
        <!-- 5 User Paling Sering Hadir -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col h-full">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-emerald-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    5 User Paling Sering Hadir
                </h3>
                <span class="text-xs font-semibold text-emerald-700 bg-emerald-50 px-2.5 py-1 rounded-lg border border-emerald-200 whitespace-nowrap">Top Hadir</span>
            </div>
            <div class="space-y-3 flex-1">
                @forelse($topHadirUsers as $index => $hadirUser)
                    @php
                        $starCount = max(1, 5 - $index);
                    @endphp
                    <div class="flex items-center justify-between gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 hover:bg-emerald-50/40 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full {{ $index === 0 ? 'bg-amber-100 text-amber-600 ring-2 ring-amber-300' : 'bg-emerald-100 text-emerald-700' }} flex items-center justify-center text-sm font-bold shrink-0">
                                @if($index === 0)
                                    ★
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $hadirUser->name }}</p>
                                    <span class="hidden sm:inline-flex items-center gap-0.5 text-amber-400 shrink-0" title="{{ $starCount }} Bintang">
                                        @for($s = 1; $s <= 5; $s++)
                                            <svg class="w-3.5 h-3.5 {{ $s <= $starCount ? 'text-amber-400' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                        @endfor
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 truncate">{{ $hadirUser->jabatan ?: ($hadirUser->bidang ?: 'Pegawai') }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 bg-emerald-50 text-emerald-700 border border-emerald-200 rounded-lg text-xs font-bold shrink-0 whitespace-nowrap">
                            {{ $hadirUser->hadir_count }} hadir
                        </span>
                    </div>
                @empty
                    <p class="text-center text-slate-500 py-6 text-sm font-medium">Belum ada data kehadiran.</p>
                @endforelse
            </div>
        </div>

        <!-- 5 User Sering Tidak Hadir -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col h-full">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h3 class="text-base font-bold text-slate-800 flex items-center gap-2">
                    <svg class="w-5 h-5 text-rose-600 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z"></path>
                    </svg>
                    5 User Sering Tidak Hadir
                </h3>
                <span class="text-xs font-semibold text-rose-700 bg-rose-50 px-2.5 py-1 rounded-lg border border-rose-200 whitespace-nowrap">Top Tidak Hadir</span>
            </div>
            <div class="space-y-3 flex-1">
                @forelse($topTidakHadirUsers as $index => $absentUser)
                    @php
                        $starCount = max(1, 5 - $index);
                    @endphp
                    <div class="flex items-center justify-between gap-2 p-3 bg-slate-50 rounded-xl border border-slate-100 hover:bg-rose-50/40 transition-colors">
                        <div class="flex items-center gap-3 min-w-0">
                            <div class="w-8 h-8 rounded-full {{ $index === 0 ? 'bg-rose-100 text-rose-600 ring-2 ring-rose-300' : 'bg-rose-100 text-rose-700' }} flex items-center justify-center text-sm font-bold shrink-0">
                                @if($index === 0)
                                    ★
                                @else
                                    {{ $index + 1 }}
                                @endif
                            </div>
                            <div class="min-w-0">
                                <div class="flex items-center gap-2">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $absentUser->name }}</p>
                                    <span class="hidden sm:inline-flex items-center gap-0.5 shrink-0" title="{{ $starCount }} Bintang">
                                        @for($s = 1; $s <= 5; $s++)
                                            <svg class="w-3.5 h-3.5 {{ $s <= $starCount ? 'text-rose-400' : 'text-slate-200' }}" fill="currentColor" viewBox="0 0 20 20">
                                                <path d="M9.049 2.927c.3-.921 1.603-.921 1.902 0l1.07 3.292a1 1 0 00.95.69h3.462c.969 0 1.371 1.24.588 1.81l-2.8 2.034a1 1 0 00-.364 1.118l1.07 3.292c.3.921-.755 1.688-1.54 1.118l-2.8-2.034a1 1 0 00-1.175 0l-2.8 2.034c-.784.57-1.838-.197-1.539-1.118l1.07-3.292a1 1 0 00-.364-1.118L2.98 8.72c-.783-.57-.38-1.81.588-1.81h3.461a1 1 0 00.951-.69l1.07-3.292z" />
                                            </svg>
                                        @endfor
                                    </span>
                                </div>
                                <p class="text-xs text-slate-500 truncate">{{ $absentUser->jabatan ?: ($absentUser->bidang ?: 'Pegawai') }}</p>
                            </div>
                        </div>
                        <span class="px-3 py-1 bg-rose-50 text-rose-700 border border-rose-200 rounded-lg text-xs font-bold shrink-0 whitespace-nowrap">
                            {{ $absentUser->tidak_hadir_count }} tidak hadir
                        </span>
                    </div>
                @empty
                    <p class="text-center text-slate-500 py-6 text-sm font-medium">Belum ada data ketidakhadiran.</p>
                @endforelse
            </div>
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 5: Grafik Tren (2/3) + Status Absensi (1/3)     -->
    <!-- ===================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 lg:col-span-2">
            <h3 class="text-base font-bold text-slate-800 mb-4">Booking Trend (12 Bulan)</h3>
            <div class="relative w-full h-64 sm:h-[280px]">
                <canvas id="bookingTrendChart"></canvas>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5">
            <h3 class="text-base font-bold text-slate-800 mb-4">Status Absensi</h3>
            <div class="relative w-full flex justify-center h-64 sm:h-[280px]">
                <canvas id="absensiChart"></canvas>
            </div>
        </div>
    </div>

    <!-- ===================================================== -->
    <!-- BARIS 6: Booking Terbaru (2/3) + Status Pajak (1/3)   -->
    <!-- ===================================================== -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5 items-stretch">
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col lg:col-span-2">
            <div class="flex items-center justify-between gap-2 mb-4">
                <h3 class="text-base font-bold text-slate-800">Booking Terbaru</h3>
                <a href="{{ $canManageBooking ? route('admin.kelolabooking.index') : route('booking.index') }}" class="text-teal-600 hover:text-teal-700 text-sm font-bold transition-colors">
                    Lihat Semua →
                </a>
            </div>
            <div class="overflow-x-auto flex-1">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th class="text-left py-3 px-3 sm:px-4 font-bold text-slate-600 rounded-tl-lg">Pengguna</th>
                            <th class="text-left py-3 px-3 sm:px-4 font-bold text-slate-600">Aula</th>
                            <th class="text-left py-3 px-3 sm:px-4 font-bold text-slate-600 rounded-tr-lg">Status</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentBookings as $booking)
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3 px-3 sm:px-4 text-slate-900 font-medium">{{ $booking->user->name }}</td>
                                <td class="py-3 px-3 sm:px-4 text-slate-600">{{ $booking->aula->nama ?? 'N/A' }}</td>
                                <td class="py-3 px-3 sm:px-4">
                                    <span class="px-2.5 py-1 text-xs font-bold rounded-md border {{ $statusBadgeClasses($booking->status) }}">
                                        {{ ucfirst($booking->status) }}
                                    </span>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="py-6 px-4 text-center text-slate-500 font-medium">Tidak ada booking terbaru</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-4 sm:p-5 flex flex-col">
            <h3 class="text-base font-bold text-slate-800 mb-4">Status Pajak Kendaraan</h3>
            <div class="relative w-full flex-1 min-h-[240px] sm:min-h-[260px]">
                <canvas id="kendaraanChart"></canvas>
            </div>
        </div>
    </div>

</div>

<!-- Chart.js Library -->
<script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.js"></script>

<script>
    // Warna Tema (Teal, Emerald, Blue, Amber, Red)
    const colors = {
        primary: '#0d9488', // Teal
        success: '#10b981', // Emerald
        warning: '#f59e0b', // Amber
        danger: '#ef4444',  // Red
        info: '#3b82f6',    // Blue
        secondary: '#8b5cf6' // Purple
    };

    // Setelan Global Chart agar font dan warnanya rapi
    Chart.defaults.font.family = "'Inter', 'Segoe UI', sans-serif";
    Chart.defaults.color = '#64748b';
    Chart.defaults.scale.grid.color = 'rgba(0, 0, 0, 0.04)';
    Chart.defaults.scale.grid.borderColor = 'transparent';

    // ===== BOOKING TREND CHART =====
    const bookingTrendCtx = document.getElementById('bookingTrendChart').getContext('2d');
    new Chart(bookingTrendCtx, {
        type: 'line',
        data: {
            labels: {!! json_encode(array_keys($bookingTrend)) !!},
            datasets: [{
                label: 'Booking',
                data: {!! json_encode(array_values($bookingTrend)) !!},
                borderColor: colors.primary,
                backgroundColor: 'rgba(13, 148, 136, 0.1)',
                borderWidth: 3,
                fill: true,
                tension: 0.4,
                pointBackgroundColor: colors.primary,
                pointBorderColor: '#fff',
                pointBorderWidth: 2,
                pointRadius: 4,
                pointHoverRadius: 6
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 12,
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 13 },
                    displayColors: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11 } }
                }
            }
        }
    });

    // ===== STATUS ABSENSI PER SESI (ALPINE) =====
    function absensiStatusCard() {
        const sessions = @json($absensiSesiStats);
        const totalStats = {
            hadir: {{ $hadir ?? 0 }},
            tidak: {{ $tidak ?? 0 }},
            belum: {{ $belumAbsen ?? 0 }},
        };

        return {
            sessions,
            selectedSesiId: '',

            get selectedSesi() {
                if (!this.selectedSesiId) {
                    return null;
                }
                return this.sessions.find(s => String(s.id) === String(this.selectedSesiId)) || null;
            },

            get currentStats() {
                if (!this.selectedSesi) {
                    return totalStats;
                }
                return {
                    hadir: this.selectedSesi.hadir,
                    tidak: this.selectedSesi.tidak,
                    belum: this.selectedSesi.belum,
                };
            },
        };
    }

    // ===== KALENDER BOOKING AULA (ALPINE) =====
    function aulaBookingCalendar() {
        const aulas = @json($calendarAulas);
        const bookings = @json($calendarBookings);
        const now = new Date();
        const todayStr = [
            now.getFullYear(),
            String(now.getMonth() + 1).padStart(2, '0'),
            String(now.getDate()).padStart(2, '0')
        ].join('-');

        const monthNames = [
            'Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni',
            'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember'
        ];
        const dayNames = ['Minggu', 'Senin', 'Selasa', 'Rabu', 'Kamis', 'Jumat', 'Sabtu'];

        return {
            currentYear: now.getFullYear(),
            currentMonth: now.getMonth(),
            selectedDate: todayStr,
            selectedAulaId: '',

            get monthLabel() {
                return `${monthNames[this.currentMonth]} ${this.currentYear}`;
            },

            get filteredAulas() {
                if (!this.selectedAulaId) {
                    return aulas;
                }
                return aulas.filter(a => String(a.id) === String(this.selectedAulaId));
            },

            get filteredBookings() {
                if (!this.selectedAulaId) {
                    return bookings;
                }
                return bookings.filter(b => String(b.aula_id) === String(this.selectedAulaId));
            },

            get leadingBlanks() {
                const firstDay = new Date(this.currentYear, this.currentMonth, 1).getDay();
                const mondayIndex = (firstDay + 6) % 7;
                return Array.from({ length: mondayIndex }, (_, i) => i + 1);
            },

            get daysInMonth() {
                const totalDays = new Date(this.currentYear, this.currentMonth + 1, 0).getDate();
                const targetAulas = this.filteredAulas;
                const activeBookings = this.filteredBookings;
                const result = [];

                for (let d = 1; d <= totalDays; d++) {
                    const dateStr = [
                        this.currentYear,
                        String(this.currentMonth + 1).padStart(2, '0'),
                        String(d).padStart(2, '0')
                    ].join('-');

                    const dayBookings = activeBookings.filter(b => b.tanggal === dateStr);
                    let fullBookedCount = 0;
                    let partialBookedCount = 0;

                    targetAulas.forEach(a => {
                        const aulaBookings = dayBookings.filter(b => String(b.aula_id) === String(a.id));
                        const sesis = aulaBookings.map(b => b.sesi_raw);
                        const hasFull = sesis.includes('seharian') || (sesis.includes('pagi') && sesis.includes('siang'));

                        if (hasFull) {
                            fullBookedCount += 1;
                        } else if (aulaBookings.length > 0) {
                            partialBookedCount += 1;
                        }
                    });

                    const availableCount = targetAulas.length - fullBookedCount;
                    const bookedCount = fullBookedCount + partialBookedCount;

                    let status = 'empty';
                    if (targetAulas.length > 0 && fullBookedCount === targetAulas.length) {
                        status = 'full';
                    } else if (bookedCount > 0) {
                        status = 'partial';
                    }

                    result.push({
                        day: d,
                        dateStr,
                        isToday: dateStr === todayStr,
                        bookedCount,
                        availableCount,
                        status,
                    });
                }

                return result;
            },

            get selectedDateFormatted() {
                const [y, m, d] = this.selectedDate.split('-').map(Number);
                const dateObj = new Date(y, m - 1, d);
                return `${dayNames[dateObj.getDay()]}, ${d} ${monthNames[m - 1]} ${y}`;
            },

            get selectedDayDetails() {
                const dayBookings = this.filteredBookings.filter(b => b.tanggal === this.selectedDate);
                const availableAulas = this.filteredAulas
                    .map(a => {
                        const aulaBookings = dayBookings.filter(b => String(b.aula_id) === String(a.id));
                        const sesis = aulaBookings.map(b => b.sesi_raw);
                        const hasSeharian = sesis.includes('seharian');
                        const hasPagi = sesis.includes('pagi');
                        const hasSiang = sesis.includes('siang');

                        if (hasSeharian || (hasPagi && hasSiang)) {
                            return null;
                        }

                        let availableLabel = 'Seharian (Pagi & Siang)';
                        if (hasPagi && !hasSiang) {
                            availableLabel = 'Tersedia Sesi Siang';
                        } else if (hasSiang && !hasPagi) {
                            availableLabel = 'Tersedia Sesi Pagi';
                        }

                        return {
                            ...a,
                            available_label: availableLabel,
                        };
                    })
                    .filter(Boolean);

                return {
                    bookings: dayBookings,
                    availableAulas,
                };
            },

            prevMonth() {
                if (this.currentMonth === 0) {
                    this.currentMonth = 11;
                    this.currentYear -= 1;
                } else {
                    this.currentMonth -= 1;
                }
            },

            nextMonth() {
                if (this.currentMonth === 11) {
                    this.currentMonth = 0;
                    this.currentYear += 1;
                } else {
                    this.currentMonth += 1;
                }
            },

            goToday() {
                this.currentYear = now.getFullYear();
                this.currentMonth = now.getMonth();
                this.selectedDate = todayStr;
            },
        };
    }

    // ===== ABSENSI DISTRIBUTION CHART =====
    const absensiCtx = document.getElementById('absensiChart').getContext('2d');
    new Chart(absensiCtx, {
        type: 'pie',
        data: {
            labels: ['Hadir', 'Tidak Hadir', 'Belum Diabsen'],
            datasets: [{
                data: [{{ $hadir ?? 0 }}, {{ $tidak ?? 0 }}, {{ $belumAbsen ?? 0 }}],
                backgroundColor: [colors.success, colors.danger, '#94a3b8'],
                borderColor: '#fff',
                borderWidth: 2,
                hoverOffset: 4
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: {
                    position: 'bottom',
                    labels: { padding: 20, usePointStyle: true, font: { size: 11, weight: 'bold' } }
                },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 12,
                    titleFont: { size: 13, weight: 'bold' },
                    bodyFont: { size: 13 }
                }
            }
        }
    });

    // ===== KENDARAAN CHART =====
    const kendaraanCtx = document.getElementById('kendaraanChart').getContext('2d');
    new Chart(kendaraanCtx, {
        type: 'bar',
        data: {
            labels: ['Total Kendaraan', 'Perlu Bayar Pajak'],
            datasets: [{
                label: 'Jumlah',
                data: [{{ $totalKendaraan ?? 0 }}, {{ $jumlahKendaraanPerluPajak ?? 0 }}],
                backgroundColor: [colors.info, colors.danger],
                borderRadius: 6,
                barThickness: 48
            }]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            plugins: {
                legend: { display: false },
                tooltip: {
                    backgroundColor: '#0f172a',
                    padding: 12,
                    displayColors: false
                }
            },
            scales: {
                y: {
                    beginAtZero: true,
                    ticks: { stepSize: 1, font: { size: 11 } }
                },
                x: {
                    grid: { display: false },
                    ticks: { font: { size: 11, weight: 'bold' } }
                }
            }
        }
    });
</script>

<style>
    .rotate-anim {
        animation: spin-anim 15s linear infinite;
    }
    .rotate-anim-reverse {
        animation: spin-anim-reverse 20s linear infinite;
    }
    @keyframes spin-anim {
        0% { transform: rotate(0deg); }
        100% { transform: rotate(360deg); }
    }
    @keyframes spin-anim-reverse {
        0% { transform: rotate(360deg); }
        100% { transform: rotate(0deg); }
    }
</style>
@endsection
