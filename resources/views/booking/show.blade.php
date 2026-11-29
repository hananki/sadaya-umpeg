@php
    /** @var \App\Models\User|null $user */
    $user = Auth::user();
    $isAdmin = $user?->isAdmin() ?? false;
    $layout = $isAdmin ? 'layouts.admin' : 'layouts.user';

    // Ambil bulan & tahun
    $bulan = isset($_GET['bulan']) ? intval($_GET['bulan']) : date('n');
    $tahun = isset($_GET['tahun']) ? intval($_GET['tahun']) : date('Y');

    if ($bulan < 1) { $bulan = 12; $tahun--; }
    if ($bulan > 12) { $bulan = 1; $tahun++; }

    // Bulan sebelumnya & berikutnya (sudah dinormalisasi)
    $prevBulan = $bulan - 1; $prevTahun = $tahun;
    if ($prevBulan < 1) { $prevBulan = 12; $prevTahun--; }
    $nextBulan = $bulan + 1; $nextTahun = $tahun;
    if ($nextBulan > 12) { $nextBulan = 1; $nextTahun++; }

    $namaBulan = [
        1 => 'Januari', 2 => 'Februari', 3 => 'Maret', 4 => 'April',
        5 => 'Mei', 6 => 'Juni', 7 => 'Juli', 8 => 'Agustus',
        9 => 'September', 10 => 'Oktober', 11 => 'November', 12 => 'Desember'
    ];
    $namaBulanMini = [1=>'Jan',2=>'Feb',3=>'Mar',4=>'Apr',5=>'Mei',6=>'Jun',7=>'Jul',8=>'Agu',9=>'Sep',10=>'Okt',11=>'Nov',12=>'Des'];

    $jumlahHari = cal_days_in_month(CAL_GREGORIAN, $bulan, $tahun);
    $hariPertama = date('w', strtotime("$tahun-$bulan-01"));

    $activeBookingsShow = \App\Models\Booking::where('aula_id', $aula->id)
        ->whereMonth('tanggal_booking', $bulan)
        ->whereYear('tanggal_booking', $tahun)
        ->whereIn('status', ['pending', 'approved'])
        ->get(['tanggal_booking', 'nama_penanggung_jawab', 'sesi_waktu', 'keperluan']);

    $groupedShow = $activeBookingsShow->groupBy(fn($b) => \Carbon\Carbon::parse($b->tanggal_booking)->format('Y-m-d'));

    $bookedSessionsByDate = $groupedShow->map(function ($items) {
        return $items->pluck('sesi_waktu')->map(fn($s) => strtolower((string) $s))->unique()->values()->toArray();
    })->toArray();

    $dateStatusMapShow = $groupedShow->map(function ($items) {
        $sesis = $items->pluck('sesi_waktu')->map(fn($s) => strtolower((string) $s))->all();
        $hasSeharian = in_array('seharian', $sesis, true);
        $hasPagi = in_array('pagi', $sesis, true);
        $hasSiang = in_array('siang', $sesis, true);

        return ($hasSeharian || ($hasPagi && $hasSiang)) ? 'full' : 'partial';
    })->toArray();

    // Detail booking per tanggal (untuk popup keperluan)
    $bookingMapShow = $groupedShow
        ->map(fn($items) => $items->map(fn($b) => [
            'nama' => $b->nama_penanggung_jawab ?? 'Tanpa Nama',
            'sesi' => ucfirst($b->sesi_waktu ?? '-'),
            'keperluan' => $b->keperluan ?? '-',
        ])->values()->toArray())
        ->toArray();

    // Foto untuk lightbox
    $fotos = is_array($aula->foto) ? array_values(array_filter($aula->foto)) : [];
    $fotoUrls = array_map(fn($f) => asset('storage/' . $f), $fotos);
@endphp

@extends($layout)

@section('title', 'Detail & Booking - ' . $aula->nama)

@section('content')
<div class="max-w-screen-2xl mx-auto px-4 sm:px-6 lg:px-12 py-6 sm:py-8">

    <!-- Tombol Kembali -->
    <div class="mb-6 sm:mb-8">
        <a href="{{ route('booking.index') }}"
           class="inline-flex items-center gap-2 px-4 sm:px-5 py-2 sm:py-2.5 bg-white text-gray-700 text-sm sm:text-base font-medium rounded-xl border border-gray-200 shadow-sm hover:bg-gray-50 hover:border-indigo-300 hover:text-indigo-600 transition-all group">
            <svg class="w-4 h-4 sm:w-5 sm:h-5 text-gray-400 group-hover:text-indigo-600 group-hover:-translate-x-0.5 transition-transform" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            <span class="hidden sm:inline">Kembali ke Daftar Aula</span>
            <span class="sm:hidden">Kembali</span>
        </a>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6 sm:gap-8">

        <!-- KOLOM KIRI -->
        <div class="lg:col-span-2 space-y-6 sm:space-y-8 min-w-0">

            <!-- Header Aula -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8">
                <div class="flex flex-col sm:flex-row sm:items-start sm:justify-between gap-4">
                    <div class="min-w-0">
                        <h1 class="text-2xl sm:text-3xl md:text-4xl font-bold text-gray-900 leading-tight break-words">{{ $aula->nama }}</h1>
                        <p class="text-sm sm:text-base text-gray-500 mt-2">
                            Kapasitas Maksimal:
                            <span class="font-semibold text-gray-700">{{ $aula->kapasitas }}</span> Orang
                        </p>
                    </div>
                    <span class="inline-flex self-start px-3 sm:px-4 py-1.5 sm:py-2 rounded-full text-sm sm:text-base font-semibold {{ $aula->status_aktif ? 'bg-green-100 text-green-700' : 'bg-red-100 text-red-700' }}">
                        {{ $aula->status_aktif ? 'Tersedia' : 'Tidak Tersedia' }}
                    </span>
                </div>
            </div>

            <!-- FOTO AULA + LIGHTBOX -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8">
                <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-4 sm:mb-5">
                    Galeri Foto
                    @if(count($fotoUrls) > 0)
                        <span class="text-sm font-normal text-gray-400 ml-2">(klik untuk memperbesar)</span>
                    @endif
                </h2>

                @if(count($fotoUrls) > 0)
                    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-3 sm:gap-4">
                        @foreach($fotoUrls as $i => $url)
                            <div class="aspect-video bg-gray-100 rounded-xl overflow-hidden cursor-pointer group relative"
                                 onclick="openLightbox({{ $i }})">
                                <img src="{{ $url }}"
                                     class="w-full h-full object-cover group-hover:scale-105 transition-transform duration-300"
                                     alt="Foto Aula {{ $i+1 }}"
                                     loading="lazy">
                                <div class="absolute inset-0 bg-black/0 group-hover:bg-black/40 transition-all flex items-center justify-center">
                                    <div class="opacity-0 group-hover:opacity-100 transition-opacity flex items-center gap-2 bg-black/60 text-white px-3 py-1.5 rounded-full text-sm">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0zM10 7v3m0 0v3m0-3h3m-3 0H7"></path>
                                        </svg>
                                        Perbesar
                                    </div>
                                </div>
                            </div>
                        @endforeach
                    </div>
                @else
                    <div class="grid grid-cols-3 gap-2 sm:gap-4">
                        @for($i = 0; $i < 3; $i++)
                            <div class="aspect-video bg-gray-100 rounded-xl overflow-hidden">
                                <div class="w-full h-full flex items-center justify-center text-gray-400">
                                    <svg class="w-8 h-8 sm:w-10 sm:h-10" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"></path>
                                    </svg>
                                </div>
                            </div>
                        @endfor
                    </div>
                    <p class="text-sm text-gray-400 text-center mt-4">Belum ada foto untuk aula ini.</p>
                @endif
            </div>

            <!-- Deskripsi -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8">
                <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-3 sm:mb-4">Deskripsi Aula</h2>
                <p class="text-sm sm:text-base text-gray-700 leading-relaxed">{{ $aula->deskripsi ?? 'Belum ada deskripsi untuk aula ini.' }}</p>

                @if($aula->informasi_tambahan || $aula->lokasi)
                    <div class="mt-5 sm:mt-6 p-4 sm:p-5 bg-gray-50 rounded-xl border border-gray-200">
                        @if($aula->informasi_tambahan)
                            <h3 class="text-xs sm:text-sm font-bold text-gray-700 mb-3 uppercase tracking-wide">Informasi Tambahan</h3>
                            <ul class="text-sm sm:text-base text-gray-600 space-y-1.5">
                                @php $informasiList = explode("\n", $aula->informasi_tambahan); @endphp
                                @foreach($informasiList as $info)
                                    @if(trim($info))
                                        <li class="flex items-start gap-2">
                                            <span class="text-indigo-500 mt-0.5">•</span>
                                            <span>{{ trim($info) }}</span>
                                        </li>
                                    @endif
                                @endforeach
                            </ul>
                        @endif
                        @if($aula->lokasi)
                            <p class="text-sm sm:text-base text-gray-600 mt-3">
                                <strong class="text-gray-800">Lokasi:</strong> {{ $aula->lokasi }}
                            </p>
                        @endif
                    </div>
                @endif
            </div>

            <!-- Fasilitas -->
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-5 sm:p-8">
                <h2 class="text-lg sm:text-xl font-bold text-gray-900 mb-4 sm:mb-5">Fasilitas Lengkap</h2>
                @if(!empty($aula->fasilitas))
                    <div class="grid grid-cols-1 min-[420px]:grid-cols-2 md:grid-cols-4 gap-3 sm:gap-4">
                        @foreach($aula->fasilitas as $fasilitas)
                            <div class="flex items-center gap-2 sm:gap-3 p-3 sm:p-4 bg-gray-50 rounded-xl border border-gray-200">
                                <span class="w-5 h-5 sm:w-6 sm:h-6 rounded-full bg-indigo-100 text-indigo-600 flex items-center justify-center text-xs sm:text-sm font-bold flex-shrink-0">✓</span>
                                <span class="text-sm sm:text-base font-medium text-gray-700 break-words min-w-0">{{ $fasilitas }}</span>
                            </div>
                        @endforeach
                    </div>
                @else
                    <p class="text-sm sm:text-base text-gray-500">Belum ada fasilitas yang ditambahkan.</p>
                @endif
            </div>
        </div>

        <!-- KOLOM KANAN: FORM BOOKING -->
        <div class="lg:col-span-1 min-w-0">
            <div class="bg-white rounded-2xl shadow-sm border border-gray-200 p-4 sm:p-7 lg:sticky lg:top-6">
                <h2 class="text-xl sm:text-2xl font-bold text-gray-900 mb-5 sm:mb-6">Booking Aula</h2>

                @if(!$aula->status_aktif)
                    <div class="p-4 sm:p-5 bg-red-50 border border-red-200 rounded-xl text-sm sm:text-base text-red-700">
                        Maaf, aula ini sedang tidak tersedia untuk dibooking.
                    </div>
                @else
                    <form action="{{ route('booking.store') }}" method="POST" id="booking-form">
                        @csrf
                        <input type="hidden" name="aula_id" value="{{ $aula->id }}">
                        <input type="hidden" name="tanggal_booking" id="tanggal_booking_hidden" value="{{ old('tanggal_booking') }}">

                        <!-- Nama Penanggung Jawab -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-2">Nama Penanggung Jawab</label>
                            <input type="text" name="nama_penanggung_jawab" value="{{ old('nama_penanggung_jawab', Auth::user()->name) }}"
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none text-base"
                                required>
                        </div>

                        <!-- Keperluan -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-2">Keperluan / Nama Acara</label>
                            <input type="text" name="keperluan" value="{{ old('keperluan') }}"
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none text-base"
                                placeholder="Contoh: Rapat Koordinasi" required>
                        </div>

                        <!-- Jumlah Peserta -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-2">Jumlah Peserta</label>
                            <div class="relative">
                                <input type="number" name="jumlah_peserta" value="{{ old('jumlah_peserta', 1) }}"
                                    min="1" max="{{ $aula->kapasitas }}" inputmode="numeric"
                                    class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none text-base pr-20"
                                    required>
                                <span class="absolute right-4 top-3.5 text-sm text-gray-400 font-medium">Orang</span>
                            </div>
                            <p class="text-xs sm:text-sm text-gray-400 mt-1.5">Maksimal {{ $aula->kapasitas }} orang</p>
                        </div>

                        <!-- KALENDER (di-update via AJAX, tanpa reload halaman) -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-3">Pilih Tanggal & Waktu</label>

                            <div id="calendar-wrapper"
                                 data-booked="{{ json_encode($bookedSessionsByDate) }}"
                                 class="transition-opacity duration-150">

                                <div class="flex items-center justify-between mb-4">
                                    <a href="?bulan={{ $prevBulan }}&tahun={{ $prevTahun }}" data-cal-nav
                                       aria-label="Bulan sebelumnya"
                                       class="p-2.5 rounded-lg bg-gray-50 hover:bg-gray-100 active:bg-gray-200 transition text-gray-600 border border-gray-200">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
                                        </svg>
                                    </a>
                                    <span class="text-base sm:text-lg font-bold text-gray-900">{{ $namaBulan[$bulan] }} {{ $tahun }}</span>
                                    <a href="?bulan={{ $nextBulan }}&tahun={{ $nextTahun }}" data-cal-nav
                                       aria-label="Bulan berikutnya"
                                       class="p-2.5 rounded-lg bg-gray-50 hover:bg-gray-100 active:bg-gray-200 transition text-gray-600 border border-gray-200">
                                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
                                        </svg>
                                    </a>
                                </div>

                                <div class="grid grid-cols-7 gap-1 sm:gap-1.5 text-center text-xs sm:text-sm font-semibold text-gray-500 mb-2">
                                    <div>M</div><div>S</div><div>S</div><div>R</div><div>K</div><div>J</div><div>S</div>
                                </div>

                                <div class="grid grid-cols-7 gap-1 sm:gap-1.5" id="booking-calendar-grid">
                                    @php $today = date('Y-m-d'); @endphp

                                    @for($i = 0; $i < $hariPertama; $i++)
                                        <div class="aspect-square"></div>
                                    @endfor

                                    @for($day = 1; $day <= $jumlahHari; $day++)
                                        @php
                                            $dateString = sprintf('%04d-%02d-%02d', $tahun, $bulan, $day);
                                            $isToday = $dateString === $today;
                                            $dateStatus = $dateStatusMapShow[$dateString] ?? null;
                                            $isPast = $dateString < $today || ($isToday && now()->format('H:i:s') >= '17:00:00');
                                            $bookingsHariIniShow = $bookingMapShow[$dateString] ?? [];
                                            $tanggalDisplayShow = $day.' '.$namaBulanMini[$bulan].' '.$tahun;

                                            if ($isPast) {
                                                $cellClass = 'text-gray-300 cursor-not-allowed';
                                            } elseif ($dateStatus === 'full') {
                                                $cellClass = 'bg-red-500 text-white cursor-not-allowed';
                                            } elseif ($dateStatus === 'partial') {
                                                $cellClass = 'bg-amber-400 text-amber-950 hover:bg-amber-500';
                                            } else {
                                                $cellClass = 'hover:bg-gray-100 text-gray-700';
                                            }
                                            if ($isToday) { $cellClass .= ' ring-1 ring-indigo-400 ring-offset-1'; }
                                        @endphp
                                        <div class="aspect-square">
                                            <button type="button"
                                                data-date="{{ $dateString }}"
                                                data-status="{{ $dateStatus ?? 'available' }}"
                                                data-today="{{ $isToday ? '1' : '0' }}"
                                                data-label="{{ $tanggalDisplayShow }}"
                                                @if(!$isPast) data-info="{{ json_encode($bookingsHariIniShow) }}" @endif
                                                class="show-cal-cell w-full h-full rounded-lg text-sm sm:text-base font-semibold transition {{ $cellClass }}"
                                                {{ $isPast ? 'disabled' : '' }}>
                                                {{ $day }}
                                            </button>
                                        </div>
                                    @endfor
                                </div>

                                <div class="flex flex-wrap items-center justify-center gap-x-3 gap-y-2 sm:gap-4 mt-4 text-xs sm:text-sm">
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <span class="w-3 h-3 sm:w-3.5 sm:h-3.5 rounded-full bg-indigo-600"></span>
                                        <span class="text-gray-600">Dipilih</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <span class="w-3 h-3 sm:w-3.5 sm:h-3.5 rounded-full bg-amber-400"></span>
                                        <span class="text-gray-600">Sesi Sebagian</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <span class="w-3 h-3 sm:w-3.5 sm:h-3.5 rounded-full bg-red-500"></span>
                                        <span class="text-gray-600">Penuh / Seharian</span>
                                    </div>
                                    <div class="flex items-center gap-1.5 sm:gap-2">
                                        <span class="w-3 h-3 sm:w-3.5 sm:h-3.5 rounded-full border-2 border-gray-300 bg-white"></span>
                                        <span class="text-gray-600">Tersedia</span>
                                    </div>
                                </div>
                                <p class="text-[11px] sm:text-xs text-gray-400 text-center mt-3">
                                    <span class="hidden-touch">Arahkan kursor ke tanggal untuk melihat detail booking.</span>
                                    <span class="only-touch">Ketuk tanggal berwarna untuk melihat detail booking.</span>
                                </p>
                            </div>
                        </div>

                        <!-- Sesi Waktu -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-3">Pilih Sesi Waktu</label>
                            <div class="space-y-2.5" id="sesi-options-container">
                                <label data-sesi-label="pagi" class="flex items-center justify-between gap-2 p-3 sm:p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                    <div class="flex items-center min-w-0">
                                        <input type="radio" name="sesi_waktu" value="pagi" class="w-5 h-5 text-indigo-600 flex-shrink-0" required>
                                        <div class="ml-3 sm:ml-4">
                                            <p class="text-sm sm:text-base font-semibold text-gray-800">Sesi Pagi</p>
                                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">08:00 - 12:00 WIB</p>
                                        </div>
                                    </div>
                                    <span data-sesi-badge="pagi" class="hidden text-xs font-bold px-2.5 py-1 rounded-full whitespace-nowrap"></span>
                                </label>
                                <label data-sesi-label="siang" class="flex items-center justify-between gap-2 p-3 sm:p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                    <div class="flex items-center min-w-0">
                                        <input type="radio" name="sesi_waktu" value="siang" class="w-5 h-5 text-indigo-600 flex-shrink-0">
                                        <div class="ml-3 sm:ml-4">
                                            <p class="text-sm sm:text-base font-semibold text-gray-800">Sesi Siang</p>
                                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">13:00 - 17:00 WIB</p>
                                        </div>
                                    </div>
                                    <span data-sesi-badge="siang" class="hidden text-xs font-bold px-2.5 py-1 rounded-full whitespace-nowrap"></span>
                                </label>
                                <label data-sesi-label="seharian" class="flex items-center justify-between gap-2 p-3 sm:p-4 border-2 border-gray-200 rounded-xl cursor-pointer hover:bg-gray-50 transition has-[:checked]:border-indigo-600 has-[:checked]:bg-indigo-50">
                                    <div class="flex items-center min-w-0">
                                        <input type="radio" name="sesi_waktu" value="seharian" class="w-5 h-5 text-indigo-600 flex-shrink-0">
                                        <div class="ml-3 sm:ml-4">
                                            <p class="text-sm sm:text-base font-semibold text-gray-800">Sehari Penuh</p>
                                            <p class="text-xs sm:text-sm text-gray-500 mt-0.5">08:00 - 17:00 WIB</p>
                                        </div>
                                    </div>
                                    <span data-sesi-badge="seharian" class="hidden text-xs font-bold px-2.5 py-1 rounded-full whitespace-nowrap"></span>
                                </label>
                            </div>
                        </div>

                        <!-- Catatan -->
                        <div class="mb-4 sm:mb-5">
                            <label class="block text-sm sm:text-base font-semibold text-gray-700 mb-2">Catatan (Opsional)</label>
                            <textarea name="catatan" rows="3"
                                class="w-full px-4 py-3 rounded-lg border border-gray-300 focus:ring-2 focus:ring-indigo-500 focus:border-indigo-500 focus:outline-none text-base leading-relaxed"
                                placeholder="Tambahkan catatan jika diperlukan...">{{ old('catatan') }}</textarea>
                        </div>

                        <!-- Tombol Submit -->
                        <button type="submit"
                            class="w-full px-6 py-3.5 bg-indigo-600 text-white text-base font-semibold rounded-lg hover:bg-indigo-700 active:bg-indigo-800 transition shadow-sm">
                            Booking Sekarang
                        </button>

                        <p class="text-xs sm:text-sm text-gray-400 text-center mt-4">
                            Dengan mengikuti, Anda menyetujui syarat & ketentuan peraturan yang berlaku.
                        </p>
                    </form>
                @endif
            </div>
        </div>

    </div>
</div>

<!-- LIGHTBOX -->
@if(count($fotoUrls) > 0)
<div id="lightbox"
     class="hidden fixed inset-0 z-[100] items-center justify-center bg-black/90 backdrop-blur-sm p-4"
     onclick="closeLightbox(event)">

    <button type="button"
            onclick="closeLightbox(event, true)"
            class="absolute top-4 right-4 z-10 p-3 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 rounded-full transition">
        <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"></path>
        </svg>
    </button>

    <div id="lightbox-counter"
         class="absolute top-4 left-4 z-10 px-3 py-1.5 bg-white/10 text-white text-sm font-medium rounded-full">
        1 / {{ count($fotoUrls) }}
    </div>

    @if(count($fotoUrls) > 1)
    <button type="button"
            onclick="prevImage(event)"
            class="absolute left-2 sm:left-4 z-10 p-3 sm:p-4 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 rounded-full transition">
        <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 19l-7-7 7-7"></path>
        </svg>
    </button>
    <button type="button"
            onclick="nextImage(event)"
            class="absolute right-2 sm:right-4 z-10 p-3 sm:p-4 text-white/80 hover:text-white bg-white/10 hover:bg-white/20 rounded-full transition">
        <svg class="w-6 h-6 sm:w-8 sm:h-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 5l7 7-7 7"></path>
        </svg>
    </button>
    @endif

    <img id="lightbox-img"
         src=""
         alt="Preview Foto"
         class="max-w-full max-h-[85vh] object-contain rounded-lg shadow-2xl cursor-zoom-in transition-transform duration-300"
         onclick="toggleZoom(event)">

    <div class="hidden sm:block absolute bottom-4 left-1/2 -translate-x-1/2 z-10 px-4 py-2 bg-white/10 text-white/80 text-sm rounded-full text-center">
        Klik gambar untuk zoom · Klik area hitam untuk tutup · ESC untuk keluar
    </div>
    <div class="sm:hidden absolute bottom-4 left-1/2 -translate-x-1/2 z-10 px-3 py-1.5 bg-white/10 text-white/80 text-xs rounded-full text-center whitespace-nowrap">
        Geser untuk ganti foto · Ketuk area hitam untuk tutup
    </div>
</div>
@endif

<!-- Tooltip floating (desktop hover) -->
<div id="cal-tip" class="cal-tip" role="tooltip"></div>

<script src="https://cdn.jsdelivr.net/npm/sweetalert2@11"></script>
<script>
    const todayDateStr = '{{ date("Y-m-d") }}';
    const currentServerTime = '{{ now()->format("H:i:s") }}';

    // ============================================================
    // Helper
    // ============================================================
    const isTouchDevice = () => window.matchMedia('(hover: none)').matches;

    function esc(s) {
        return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
    }

    function getCalWrapper() { return document.getElementById('calendar-wrapper'); }

    function getBookedSessions() {
        try { return JSON.parse(getCalWrapper().dataset.booked || '{}') || {}; }
        catch (e) { return {}; }
    }

    function parseInfo(cell) {
        try { return JSON.parse(cell.dataset.info || '[]') || []; }
        catch (e) { return []; }
    }

    // ============================================================
    // Ketersediaan sesi per tanggal
    // ============================================================
    function updateSessionAvailability(date) {
        const booked = getBookedSessions()[date] || [];
        const hasSeharian = booked.includes('seharian');
        const hasPagi = booked.includes('pagi');
        const hasSiang = booked.includes('siang');

        const isToday = date === todayDateStr;
        const pastPagi = isToday && currentServerTime >= '12:00:00';
        const pastSiang = isToday && currentServerTime >= '17:00:00';

        const reasons = {
            pagi: hasSeharian || hasPagi ? 'Sudah dibooking' : (pastPagi ? 'Jadwal lewat' : null),
            siang: hasSeharian || hasSiang ? 'Sudah dibooking' : (pastSiang ? 'Jadwal lewat' : null),
            seharian: hasSeharian || hasPagi || hasSiang ? 'Tidak tersedia' : (pastPagi ? 'Jadwal pagi lewat' : null),
        };

        let firstEnabled = null;
        let checkedStillValid = false;

        ['pagi', 'siang', 'seharian'].forEach(sesi => {
            const label = document.querySelector(`[data-sesi-label="${sesi}"]`);
            const input = label?.querySelector('input[type="radio"]');
            const badge = document.querySelector(`[data-sesi-badge="${sesi}"]`);
            if (!label || !input || !badge) return;

            const reason = reasons[sesi];
            if (reason) {
                input.disabled = true;
                input.checked = false;
                label.classList.add('opacity-50', 'cursor-not-allowed', 'bg-gray-50');
                label.classList.remove('cursor-pointer', 'hover:bg-gray-50');
                badge.textContent = reason;
                badge.className = 'text-xs font-bold px-2.5 py-1 rounded-full whitespace-nowrap bg-red-100 text-red-700';
            } else {
                input.disabled = false;
                label.classList.remove('opacity-50', 'cursor-not-allowed', 'bg-gray-50');
                label.classList.add('cursor-pointer', 'hover:bg-gray-50');
                badge.textContent = 'Tersedia';
                badge.className = 'text-xs font-bold px-2.5 py-1 rounded-full whitespace-nowrap bg-emerald-100 text-emerald-700';
                if (!firstEnabled) firstEnabled = input;
                if (input.checked) checkedStillValid = true;
            }
        });

        if (!checkedStillValid && firstEnabled) {
            firstEnabled.checked = true;
        }
    }

    // ============================================================
    // Pilih tanggal (tanpa reload)
    // ============================================================
    const CELL_BASE = 'show-cal-cell w-full h-full rounded-lg text-sm sm:text-base font-semibold transition ';

    function applyCellClass(btn, selected) {
        if (btn.disabled) return;
        const status = btn.dataset.status;
        let cls = CELL_BASE;
        if (status === 'full') {
            cls += 'bg-red-500 text-white cursor-not-allowed';
        } else if (selected) {
            cls += 'bg-indigo-600 text-white ring-2 ring-indigo-300';
        } else if (status === 'partial') {
            cls += 'bg-amber-400 text-amber-950 hover:bg-amber-500';
        } else {
            cls += 'hover:bg-gray-100 text-gray-700';
        }
        if (btn.dataset.today === '1' && !selected) cls += ' ring-1 ring-indigo-400 ring-offset-1';
        btn.className = cls;
    }

    function selectDate(btn) {
        const date = btn.dataset.date;
        document.querySelectorAll('#booking-calendar-grid .show-cal-cell').forEach(b => applyCellClass(b, b === btn));
        document.getElementById('tanggal_booking_hidden').value = date;
        updateSessionAvailability(date);
    }

    // Pilih tanggal awal setelah halaman / bulan dimuat
    function pickInitialDate() {
        const hidden = document.getElementById('tanggal_booking_hidden');
        if (!hidden) return;
        const grid = document.getElementById('booking-calendar-grid');
        if (!grid) return;

        const usable = el => el && !el.disabled && el.dataset.status !== 'full';

        let target = hidden.value ? grid.querySelector(`.show-cal-cell[data-date="${hidden.value}"]`) : null;
        if (!usable(target)) {
            target = grid.querySelector('.show-cal-cell[data-status="available"]:not([disabled])')
                  || grid.querySelector('.show-cal-cell[data-status="partial"]:not([disabled])');
        }

        if (target) {
            selectDate(target);
        } else {
            hidden.value = '';
        }
    }

    // ============================================================
    // Pindah bulan via AJAX (tanpa refresh, scroll tidak lompat)
    // ============================================================
    let calLoadToken = 0;

    function loadMonth(url) {
        const wrapper = getCalWrapper();
        if (!wrapper) { window.location.href = url; return; }

        const token = ++calLoadToken;
        hideTip();
        wrapper.classList.add('opacity-50', 'pointer-events-none');

        fetch(url, { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' }, credentials: 'same-origin' })
            .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.text(); })
            .then(html => {
                if (token !== calLoadToken) return; // ada klik yang lebih baru
                const doc = new DOMParser().parseFromString(html, 'text/html');
                const fresh = doc.getElementById('calendar-wrapper');
                if (!fresh) throw new Error('Kalender tidak ditemukan');

                wrapper.innerHTML = fresh.innerHTML;
                wrapper.dataset.booked = fresh.dataset.booked || '{}';
                history.replaceState(null, '', url);
                pickInitialDate();
            })
            .catch(() => {
                if (token === calLoadToken) window.location.href = url; // fallback: reload biasa
            })
            .finally(() => {
                if (token === calLoadToken) wrapper.classList.remove('opacity-50', 'pointer-events-none');
            });
    }

    // ============================================================
    // Popup info booking — desktop: tooltip hover, HP: bottom sheet
    // ============================================================
    const tipEl = () => document.getElementById('cal-tip');
    let tipCell = null;

    function itemsHtml(list) {
        return list.map(b => `
            <div class="cal-item">
                <div class="cal-item-row">
                    <span class="cal-item-name">${esc(b.nama)}</span>
                    <span class="cal-item-badge">Sesi ${esc(b.sesi)}</span>
                </div>
                <div class="cal-item-desc"><b>Keperluan:</b> ${esc(b.keperluan || '-')}</div>
            </div>`).join('');
    }

    function showTip(cell) {
        const tip = tipEl();
        if (!tip) return;
        const list = parseInfo(cell);
        const label = esc(cell.dataset.label);

        tip.innerHTML = list.length
            ? `<div class="cal-tip-head">📌 ${list.length} booking · ${label}</div>${itemsHtml(list)}`
            : `<div class="cal-tip-head" style="color:#34d399">✓ Tersedia · ${label}</div><div style="color:#9ca3af">Belum ada yang booking</div>`;

        tip.style.left = '0px';
        tip.style.top = '0px';
        tip.classList.add('show');

        const r = cell.getBoundingClientRect();
        const t = tip.getBoundingClientRect();
        let left = r.left + r.width / 2 - t.width / 2;
        left = Math.max(12, Math.min(left, window.innerWidth - t.width - 12));
        let top = r.top - t.height - 10;
        if (top < 12) top = r.bottom + 10;

        tip.style.left = left + 'px';
        tip.style.top = top + 'px';
        tipCell = cell;
    }

    function hideTip() {
        const tip = tipEl();
        if (tip) tip.classList.remove('show');
        tipCell = null;
    }

    function openSheet(cell) {
        closeSheet();
        const list = parseInfo(cell);
        const full = cell.dataset.status === 'full';

        const overlay = document.createElement('div');
        overlay.className = 'cal-sheet-overlay';
        overlay.innerHTML = `
            <div class="cal-sheet" role="dialog" aria-modal="true">
                <div class="cal-sheet-handle"></div>
                <div class="cal-sheet-head">
                    <div>
                        <div class="cal-sheet-date">${esc(cell.dataset.label)}</div>
                        <div class="cal-sheet-sub">${list.length} booking${full ? ' · <span style="color:#dc2626">Penuh</span>' : ''}</div>
                    </div>
                    <button type="button" class="cal-sheet-close" aria-label="Tutup">&times;</button>
                </div>
                <div class="cal-sheet-body">${itemsHtml(list)}</div>
                ${full ? '' : '<button type="button" class="cal-sheet-ok">Oke, mengerti</button>'}
            </div>`;
        document.body.appendChild(overlay);
        document.body.style.overflow = 'hidden';

        overlay.addEventListener('click', e => {
            if (e.target === overlay || e.target.closest('.cal-sheet-close') || e.target.closest('.cal-sheet-ok')) closeSheet();
        });
    }

    function closeSheet() {
        document.querySelectorAll('.cal-sheet-overlay').forEach(el => el.remove());
        document.body.style.overflow = '';
    }

    // ============================================================
    // Event delegation (tetap jalan setelah kalender diganti AJAX)
    // ============================================================
    document.addEventListener('click', function (e) {
        const nav = e.target.closest('[data-cal-nav]');
        if (nav) {
            e.preventDefault();
            loadMonth(nav.href);
            return;
        }

        const cell = e.target.closest('.show-cal-cell');
        if (!cell || cell.disabled) return;

        const status = cell.dataset.status;
        const hasBooking = parseInfo(cell).length > 0;
        const touch = isTouchDevice();

        if (status === 'full') {
            if (touch && hasBooking) openSheet(cell);
            return; // tanggal penuh tidak bisa dipilih
        }

        selectDate(cell);
        if (touch && hasBooking) openSheet(cell);
    });

    document.addEventListener('mouseover', function (e) {
        if (isTouchDevice()) return;
        const cell = e.target.closest('.show-cal-cell');
        if (!cell || !cell.dataset.info || cell === tipCell) return;
        showTip(cell);
    });

    document.addEventListener('mouseout', function (e) {
        const cell = e.target.closest('.show-cal-cell');
        if (!cell) return;
        if (cell.contains(e.relatedTarget)) return;
        hideTip();
    });

    window.addEventListener('scroll', hideTip, { passive: true });
    window.addEventListener('resize', hideTip);
    document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSheet(); });

    // ============================================================
    // Cek ketersediaan saat ganti sesi
    // ============================================================
    document.addEventListener('DOMContentLoaded', function () {
        const tanggalInput = document.getElementById('tanggal_booking_hidden');
        const sesiInputs = document.querySelectorAll('input[name="sesi_waktu"]');
        const aulaId = {{ $aula->id }};

        function checkAvailability() {
            const tanggal = tanggalInput.value;
            let sesi = null;
            sesiInputs.forEach(input => { if (input.checked) sesi = input.value; });
            if (!tanggal || !sesi) return;

            fetch('{{ route("booking.check-availability") }}', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]').getAttribute('content')
                },
                body: JSON.stringify({ aula_id: aulaId, tanggal_booking: tanggal, sesi_waktu: sesi })
            })
            .then(response => response.json())
            .then(data => {
                if (!data.available) {
                    Swal.fire({
                        icon: 'warning',
                        title: 'Tidak Tersedia',
                        text: data.message || 'Aula sudah dibooking pada tanggal dan sesi tersebut.',
                        confirmButtonColor: '#f59e0b',
                        confirmButtonText: 'OK'
                    });
                }
            })
            .catch(() => {});
        }

        sesiInputs.forEach(input => input.addEventListener('change', checkAvailability));

        pickInitialDate();
    });

    // ============================================================
    // LIGHTBOX GALLERY
    // ============================================================
    @if(count($fotoUrls) > 0)
        const lightboxImages = @json($fotoUrls);
        let currentImageIndex = 0;
        let isZoomed = false;

        function openLightbox(index) {
            currentImageIndex = index;
            updateLightboxImage();
            const lightbox = document.getElementById('lightbox');
            lightbox.classList.remove('hidden');
            lightbox.classList.add('flex');
            document.body.style.overflow = 'hidden';
        }

        function closeLightbox(event, forceClose = false) {
            if (forceClose) { actuallyClose(); return; }
            if (isZoomed) { toggleZoom(event, true); return; }
            if (event.target.id === 'lightbox') actuallyClose();
        }

        function actuallyClose() {
            const lightbox = document.getElementById('lightbox');
            lightbox.classList.add('hidden');
            lightbox.classList.remove('flex');
            document.body.style.overflow = '';
            isZoomed = false;
            const img = document.getElementById('lightbox-img');
            img.classList.remove('scale-150', 'cursor-zoom-out');
            img.classList.add('cursor-zoom-in');
        }

        function updateLightboxImage() {
            const img = document.getElementById('lightbox-img');
            img.src = lightboxImages[currentImageIndex];
            isZoomed = false;
            img.classList.remove('scale-150', 'cursor-zoom-out');
            img.classList.add('cursor-zoom-in');
            document.getElementById('lightbox-counter').textContent =
                (currentImageIndex + 1) + ' / ' + lightboxImages.length;
        }

        function nextImage(event) {
            event?.stopPropagation();
            currentImageIndex = (currentImageIndex + 1) % lightboxImages.length;
            updateLightboxImage();
        }

        function prevImage(event) {
            event?.stopPropagation();
            currentImageIndex = (currentImageIndex - 1 + lightboxImages.length) % lightboxImages.length;
            updateLightboxImage();
        }

        function toggleZoom(event, forceUnzoom = false) {
            event.stopPropagation();
            const img = document.getElementById('lightbox-img');
            if (forceUnzoom || isZoomed) {
                img.classList.remove('scale-150', 'cursor-zoom-out');
                img.classList.add('cursor-zoom-in');
                isZoomed = false;
            } else {
                img.classList.add('scale-150', 'cursor-zoom-out');
                img.classList.remove('cursor-zoom-in');
                isZoomed = true;
            }
        }

        document.addEventListener('keydown', function (e) {
            const lightbox = document.getElementById('lightbox');
            if (!lightbox || lightbox.classList.contains('hidden')) return;
            if (e.key === 'Escape') actuallyClose();
            else if (e.key === 'ArrowRight') nextImage(e);
            else if (e.key === 'ArrowLeft') prevImage(e);
        });

        // Swipe kiri/kanan di HP
        (function () {
            const lb = document.getElementById('lightbox');
            let startX = 0, startY = 0;
            lb.addEventListener('touchstart', e => {
                startX = e.changedTouches[0].clientX;
                startY = e.changedTouches[0].clientY;
            }, { passive: true });
            lb.addEventListener('touchend', e => {
                if (isZoomed || lightboxImages.length < 2) return;
                const dx = e.changedTouches[0].clientX - startX;
                const dy = e.changedTouches[0].clientY - startY;
                if (Math.abs(dx) > 50 && Math.abs(dx) > Math.abs(dy) * 1.5) {
                    dx < 0 ? nextImage() : prevImage();
                }
            }, { passive: true });
        })();
    @endif
</script>

<style>
    /* ===== Sel kalender ===== */
    #booking-calendar-grid .show-cal-cell {
        transition: all 0.15s ease;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    #booking-calendar-grid .show-cal-cell:disabled {
        cursor: not-allowed;
        opacity: 0.6;
    }
    @media (hover: hover) and (pointer: fine) {
        #booking-calendar-grid .show-cal-cell:not(:disabled):hover { transform: scale(1.06); }
    }

    /* Petunjuk beda untuk desktop vs HP */
    .only-touch { display: none; }
    @media (hover: none) {
        .only-touch { display: inline; }
        .hidden-touch { display: none; }
    }

    /* ===== Tooltip desktop (lebih besar & terbaca) ===== */
    .cal-tip {
        position: fixed;
        z-index: 9999;
        left: 0; top: 0;
        width: max-content;
        min-width: 240px;
        max-width: min(360px, calc(100vw - 24px));
        background: #111827;
        color: #fff;
        padding: 14px 16px;
        border-radius: 14px;
        font-size: 14px;
        line-height: 1.5;
        box-shadow: 0 16px 40px rgba(0,0,0,.35);
        border: 1px solid rgba(255,255,255,.08);
        pointer-events: none;
        opacity: 0;
        transition: opacity .15s ease;
    }
    .cal-tip.show { opacity: 1; }
    .cal-tip-head {
        font-weight: 700;
        font-size: 14px;
        color: #fbbf24;
        margin-bottom: 8px;
    }

    /* ===== Item booking (dipakai tooltip & bottom sheet) ===== */
    .cal-item { padding: 10px 0; border-top: 1px solid rgba(255,255,255,.14); }
    .cal-item:first-of-type { border-top: 0; padding-top: 2px; }
    .cal-item:last-child { padding-bottom: 0; }
    .cal-item-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .cal-item-name { font-weight: 700; font-size: 15px; word-break: break-word; }
    .cal-item-badge {
        flex-shrink: 0;
        font-size: 12px; font-weight: 700;
        padding: 3px 10px; border-radius: 999px;
        background: #4f46e5; color: #fff; white-space: nowrap;
    }
    .cal-item-desc { margin-top: 4px; font-size: 14px; color: #d1d5db; word-break: break-word; }
    .cal-item-desc b { color: #9ca3af; font-weight: 600; }

    /* ===== Bottom sheet HP ===== */
    .cal-sheet-overlay {
        position: fixed; inset: 0; z-index: 9999;
        background: rgba(0,0,0,.5);
        display: flex; align-items: flex-end; justify-content: center;
        animation: calFade .2s ease-out;
    }
    .cal-sheet {
        background: #fff;
        width: 100%; max-width: 520px;
        max-height: 80vh; overflow-y: auto;
        border-radius: 22px 22px 0 0;
        padding: 10px 20px calc(20px + env(safe-area-inset-bottom));
        box-shadow: 0 -10px 40px rgba(0,0,0,.25);
        animation: calSheetUp .28s cubic-bezier(.2,.8,.2,1);
    }
    .cal-sheet-handle { width: 44px; height: 5px; border-radius: 999px; background: #d1d5db; margin: 0 auto 14px; }
    .cal-sheet-head { display: flex; align-items: flex-start; justify-content: space-between; gap: 12px; padding-bottom: 12px; border-bottom: 1px solid #e5e7eb; }
    .cal-sheet-date { font-size: 18px; font-weight: 700; color: #111827; }
    .cal-sheet-sub { font-size: 14px; color: #d97706; font-weight: 600; margin-top: 2px; }
    .cal-sheet-close {
        width: 40px; height: 40px; border-radius: 999px; border: 0;
        background: #f3f4f6; color: #4b5563; font-size: 26px; line-height: 1;
        display: flex; align-items: center; justify-content: center; flex-shrink: 0;
    }
    .cal-sheet-body { padding-top: 6px; }
    .cal-sheet .cal-item { border-top-color: #f3f4f6; padding: 14px 0; }
    .cal-sheet .cal-item-name { color: #111827; font-size: 16px; }
    .cal-sheet .cal-item-desc { color: #4b5563; font-size: 15px; }
    .cal-sheet .cal-item-desc b { color: #9ca3af; }
    .cal-sheet-ok {
        width: 100%; margin-top: 12px; padding: 14px; border: 0; border-radius: 12px;
        background: #4f46e5; color: #fff; font-size: 16px; font-weight: 600;
    }
    @keyframes calFade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes calSheetUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
</style>
@endsection
