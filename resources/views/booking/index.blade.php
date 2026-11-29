@php
    /** @var \App\Models\User|null $user */
    $user = Auth::user();

    $isAdmin = $user?->isAdmin() ?? false;
    $canManageAula = $user && ($user->isAdmin() || $user->role === 'pengelola_aula');
    $layout = $isAdmin ? 'layouts.admin' : 'layouts.user';
@endphp

@extends($layout)

@section('title', 'Booking Aula')

@section('content')

{{-- ========================================================= --}}
{{-- STYLE KHUSUS HALAMAN BOOKING AULA --}}
{{-- ========================================================= --}}
<style>
    /* Navbar transparan saat halaman booking */
    body:has(.booking-aula-page) nav,
    body:has(.booking-aula-page) header {
        position: absolute !important;
        top: 0 !important; left: 0 !important; right: 0 !important;
        width: 100% !important;
        z-index: 100 !important;
        background: transparent !important;
        background-color: transparent !important;
        box-shadow: none !important;
        border: none !important;
    }

    body:has(.booking-aula-page) nav,
    body:has(.booking-aula-page) nav a,
    body:has(.booking-aula-page) nav button,
    body:has(.booking-aula-page) nav span,
    body:has(.booking-aula-page) nav p,
    body:has(.booking-aula-page) nav .text-gray-400,
    body:has(.booking-aula-page) nav .text-gray-500,
    body:has(.booking-aula-page) nav .text-gray-600,
    body:has(.booking-aula-page) nav .text-gray-700,
    body:has(.booking-aula-page) nav .text-gray-800,
    body:has(.booking-aula-page) nav .text-gray-900,
    body:has(.booking-aula-page) nav .text-indigo-500,
    body:has(.booking-aula-page) nav .text-indigo-600,
    body:has(.booking-aula-page) nav .text-indigo-700 {
        color: #ffffff !important;
    }

    body:has(.booking-aula-page) nav a:hover,
    body:has(.booking-aula-page) nav button:hover {
        color: #ffffff !important;
    }

    body:has(.booking-aula-page) nav > div a { color: #ffffff !important; }
    body:has(.booking-aula-page) nav > div a:hover { color: #ffffff !important; }
    body:has(.booking-aula-page) nav > div { background: transparent !important; }

    body:has(.booking-aula-page) nav a.border-indigo-600,
    body:has(.booking-aula-page) nav a.text-indigo-600 {
        color: #ffffff !important;
        border-color: #ffffff !important;
    }

    body:has(.booking-aula-page) nav svg,
    body:has(.booking-aula-page) nav button svg,
    body:has(.booking-aula-page) nav a[href*="notification"] svg,
    body:has(.booking-aula-page) nav [aria-haspopup="true"] svg,
    body:has(.booking-aula-page) nav > div > button svg {
        color: #ffffff !important;
        stroke: #ffffff !important;
    }

    body:has(.booking-aula-page) nav button,
    body:has(.booking-aula-page) nav button span,
    body:has(.booking-aula-page) nav [aria-haspopup="true"],
    body:has(.booking-aula-page) nav [aria-haspopup="true"] span,
    body:has(.booking-aula-page) nav > div > button {
        color: #ffffff !important;
    }

    body:has(.booking-aula-page) nav .absolute,
    body:has(.booking-aula-page) nav .absolute a,
    body:has(.booking-aula-page) nav .absolute button,
    body:has(.booking-aula-page) nav .absolute span,
    body:has(.booking-aula-page) nav .absolute p {
        color: #1f2937 !important;
    }
    body:has(.booking-aula-page) nav .absolute a:hover,
    body:has(.booking-aula-page) nav .absolute button:hover {
        color: #4f46e5 !important;
    }
    body:has(.booking-aula-page) nav .absolute svg {
        color: #94a3b8 !important;
        stroke: #94a3b8 !important;
    }
    body:has(.booking-aula-page) nav .absolute .text-gray-900 { color: #111827 !important; }
    body:has(.booking-aula-page) nav .absolute .text-gray-800 { color: #1f2937 !important; }
    body:has(.booking-aula-page) nav .absolute .text-gray-700 { color: #374151 !important; }
    body:has(.booking-aula-page) nav .absolute .text-gray-600 { color: #4b5563 !important; }
    body:has(.booking-aula-page) nav .absolute .text-gray-500 { color: #6b7280 !important; }

    body:has(.booking-aula-page) nav .absolute .bg-red-500,
    body:has(.booking-aula-page) nav .absolute .bg-red-600 {
        color: #ffffff !important;
    }

    body:has(.booking-aula-page) nav .md\:hidden a { color: #1f2937 !important; }
    body:has(.booking-aula-page) nav .md\:hidden a:hover { color: #4f46e5 !important; }

    /* Dark Mode overrides untuk dropdown di booking aula */
    html.dark body:has(.booking-aula-page) nav .absolute,
    html.dark body:has(.booking-aula-page) nav .absolute a,
    html.dark body:has(.booking-aula-page) nav .absolute button,
    html.dark body:has(.booking-aula-page) nav .absolute span,
    html.dark body:has(.booking-aula-page) nav .absolute p {
        color: #f1f5f9 !important;
    }
    html.dark body:has(.booking-aula-page) nav .absolute a:hover,
    html.dark body:has(.booking-aula-page) nav .absolute button:hover {
        color: #2dd4bf !important;
    }
    html.dark body:has(.booking-aula-page) nav .absolute .text-gray-900,
    html.dark body:has(.booking-aula-page) nav .absolute .text-gray-800 { color: #ffffff !important; }
    html.dark body:has(.booking-aula-page) nav .absolute .text-gray-700,
    html.dark body:has(.booking-aula-page) nav .absolute .text-gray-600 { color: #cbd5e1 !important; }
    html.dark body:has(.booking-aula-page) nav .absolute .text-gray-500 { color: #94a3b8 !important; }
    html.dark body:has(.booking-aula-page) nav .md\:hidden a { color: #f1f5f9 !important; }

    body:has(.booking-aula-page) nav::after { display: none !important; }


    /* ===== ANIMASI MASUK CARD ===== */
    @keyframes fadeInUp {
        from { opacity: 0; transform: translateY(40px) scale(0.96); }
        to   { opacity: 1; transform: translateY(0) scale(1); }
    }

    .booking-card {
        opacity: 0;
        animation: fadeInUp 0.7s cubic-bezier(0.22, 1, 0.36, 1) forwards;
        will-change: transform;
    }

    /* ===== RIPPLE EFFECT ===== */
    .ripple-effect {
        position: absolute;
        border-radius: 50%;
        background: rgba(99, 102, 241, 0.35);
        transform: scale(0);
        animation: ripple 0.7s ease-out;
        pointer-events: none;
        z-index: 10;
    }
    @keyframes ripple {
        to { transform: scale(4); opacity: 0; }
    }

    /* ===== BUTTON ANIMASI ===== */
    .booking-btn { position: relative; overflow: hidden; }
    .booking-btn::after {
        content: '';
        position: absolute;
        top: 50%; left: 50%;
        width: 0; height: 0;
        border-radius: 50%;
        background: rgba(255, 255, 255, 0.25);
        transform: translate(-50%, -50%);
        transition: width 0.5s ease, height 0.5s ease;
    }
    .booking-btn:hover::after { width: 300px; height: 300px; }

    @keyframes pulseSlow {
        0%, 100% { opacity: 1; }
        50%      { opacity: 0.7; }
    }
    .animate-pulse-slow { animation: pulseSlow 2s ease-in-out infinite; }

    /* ===== COLLAPSE TRANSITION ===== */
    .collapse-content {
        transition: max-height 0.35s cubic-bezier(0.4, 0, 0.2, 1),
                    opacity 0.25s ease,
                    padding 0.3s ease;
        overflow: hidden;
    }
    .collapse-content.closed {
        max-height: 0 !important;
        opacity: 0;
        padding-top: 0 !important;
        padding-bottom: 0 !important;
    }
    .collapse-chevron { transition: transform 0.3s ease; }
    .collapse-chevron.rotated { transform: rotate(180deg); }

    /* ===== NAVIGASI BULAN KALENDER MINI ===== */
    .cal-nav {
        display: flex;
        align-items: center;
        justify-content: space-between;
        gap: 8px;
        margin-bottom: 10px;
    }
    .cal-nav-label {
        font-size: 14px;
        font-weight: 700;
        color: #111827;
    }
    .cal-nav-btn {
        width: 32px; height: 32px;
        display: flex; align-items: center; justify-content: center;
        border-radius: 10px;
        background: #fff;
        border: 1px solid #e5e7eb;
        color: #4b5563;
        transition: background .15s ease, border-color .15s ease, color .15s ease;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    .cal-nav-btn:hover:not(:disabled) { background: #eef2ff; border-color: #c7d2fe; color: #4f46e5; }
    .cal-nav-btn:active:not(:disabled) { background: #e0e7ff; }
    .cal-nav-btn:disabled { opacity: .35; cursor: not-allowed; }

    .cal-grid { transition: opacity .15s ease; }
    .cal-grid.loading { opacity: .45; pointer-events: none; }

    /* ===== MINI CALENDAR ===== */
    .cal-weekdays {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
        text-align: center;
        font-size: 11px;
        font-weight: 700;
        color: #9ca3af;
        margin-bottom: 4px;
    }
    .cal-days {
        display: grid;
        grid-template-columns: repeat(7, 1fr);
        gap: 3px;
    }
    .mini-calendar-cell {
        aspect-ratio: 1 / 1;
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 12px;
        font-weight: 600;
        border-radius: 8px;
        border: 0;
        padding: 0;
        transition: background .15s ease, transform .15s ease;
        position: relative;
        touch-action: manipulation;
        -webkit-tap-highlight-color: transparent;
    }
    @media (min-width: 640px) {
        .mini-calendar-cell { font-size: 13px; }
    }
    .mini-calendar-cell.today { box-shadow: inset 0 0 0 2px #6366f1; }
    .mini-calendar-cell.booked { background: #ef4444; color: #fff; cursor: pointer; }
    .mini-calendar-cell.booked:hover { background: #dc2626; }
    .mini-calendar-cell.booked-partial { background: #f59e0b; color: #fff; cursor: pointer; }
    .mini-calendar-cell.booked-partial:hover { background: #d97706; }
    .mini-calendar-cell.available { background: #f3f4f6; color: #374151; cursor: pointer; }
    .mini-calendar-cell.available:hover { background: #e0e7ff; color: #4338ca; }
    .mini-calendar-cell.past { color: #d1d5db; background: transparent; cursor: not-allowed; }

    @media (hover: hover) and (pointer: fine) {
        .mini-calendar-cell:not(.past):hover { transform: scale(1.08); z-index: 2; }
    }

    .cal-legend {
        display: flex;
        flex-wrap: wrap;
        align-items: center;
        justify-content: center;
        gap: 6px 14px;
        margin-top: 10px;
        font-size: 11px;
        color: #6b7280;
    }
    .cal-legend span.dot { display: inline-block; width: 10px; height: 10px; border-radius: 3px; margin-right: 5px; vertical-align: -1px; }
    .cal-hint { text-align: center; font-size: 11px; color: #9ca3af; margin-top: 6px; }
    .cal-hint .only-touch { display: none; }
    @media (hover: none) {
        .cal-hint .only-touch { display: inline; }
        .cal-hint .hidden-touch { display: none; }
    }

    /* ===== LIST BOOKING BULAN TERPILIH ===== */
    .cal-list-wrap { margin-top: 12px; padding-top: 12px; border-top: 1px solid rgba(203,213,225,.7); }
    .cal-list-title {
        display: flex; align-items: center; justify-content: space-between;
        font-size: 11px; font-weight: 700; letter-spacing: .04em; text-transform: uppercase;
        color: #6b7280; margin-bottom: 8px;
    }
    .cal-list-count {
        font-size: 11px; font-weight: 700; color: #4f46e5; background: #eef2ff;
        padding: 1px 8px; border-radius: 999px;
    }
    .cal-list {
        max-height: 220px; overflow-y: auto; padding-right: 4px;
        display: flex; flex-direction: column; gap: 8px;
        scrollbar-width: thin; scrollbar-color: #cbd5e1 #f1f5f9;
    }
    .cal-list::-webkit-scrollbar { width: 5px; }
    .cal-list::-webkit-scrollbar-track { background: #f1f5f9; border-radius: 999px; }
    .cal-list::-webkit-scrollbar-thumb { background: #cbd5e1; border-radius: 999px; }
    .cal-list-item {
        display: flex; gap: 10px; padding: 10px;
        background: #fff; border: 1px solid #e0e7ff; border-radius: 12px;
        box-shadow: 0 1px 2px rgba(0,0,0,.04);
    }
    .cal-list-date {
        flex-shrink: 0; width: 44px; height: 44px; border-radius: 10px;
        background: #eef2ff; display: flex; flex-direction: column;
        align-items: center; justify-content: center; line-height: 1.1;
    }
    .cal-list-date small { font-size: 10px; font-weight: 700; color: #6366f1; text-transform: uppercase; }
    .cal-list-date b { font-size: 16px; font-weight: 800; color: #4338ca; }
    .cal-list-main { min-width: 0; flex: 1; }
    .cal-list-name { font-size: 13px; font-weight: 700; color: #1f2937; word-break: break-word; }
    .cal-list-meta { font-size: 12px; color: #6b7280; margin-top: 1px; }
    .cal-list-desc {
        font-size: 12px; color: #4b5563; margin-top: 2px; line-height: 1.4;
        display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;
        word-break: break-word;
    }
    .cal-list-desc span { color: #9ca3af; }
    .cal-empty { font-size: 12px; font-weight: 600; color: #059669; display: flex; align-items: center; gap: 6px; }
    .cal-error { font-size: 12px; color: #dc2626; text-align: center; margin-top: 8px; }

    /* ===== TOOLTIP DESKTOP (floating, lebih besar) ===== */
    .cal-tip {
        position: fixed;
        z-index: 9999;
        left: 0; top: 0;
        width: max-content;
        min-width: 240px;
        max-width: min(340px, calc(100vw - 24px));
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
    .cal-tip-head { font-weight: 700; font-size: 14px; color: #fbbf24; margin-bottom: 8px; }

    .cal-item { padding: 10px 0; border-top: 1px solid rgba(255,255,255,.14); }
    .cal-item:first-of-type { border-top: 0; padding-top: 2px; }
    .cal-item:last-child { padding-bottom: 0; }
    .cal-item-row { display: flex; align-items: center; justify-content: space-between; gap: 10px; }
    .cal-item-name { font-weight: 700; font-size: 15px; word-break: break-word; }
    .cal-item-badge {
        flex-shrink: 0; font-size: 12px; font-weight: 700;
        padding: 3px 10px; border-radius: 999px;
        background: #4f46e5; color: #fff; white-space: nowrap;
    }
    .cal-item-desc { margin-top: 4px; font-size: 14px; color: #d1d5db; word-break: break-word; }
    .cal-item-desc b { color: #9ca3af; font-weight: 600; }

    /* ===== BOTTOM SHEET HP ===== */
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
    .cal-sheet-sub { font-size: 14px; font-weight: 600; margin-top: 2px; }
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
    .cal-sheet-free { display: flex; align-items: center; gap: 8px; padding: 14px 0 4px; color: #059669; font-weight: 700; font-size: 16px; }
    .cal-sheet-free-sub { color: #6b7280; font-size: 14px; padding-bottom: 6px; }
    .cal-sheet-cta {
        display: flex; align-items: center; justify-content: center;
        width: 100%; margin-top: 12px; padding: 14px; border: 0; border-radius: 12px;
        background: #4f46e5; color: #fff; font-size: 15px; font-weight: 600; text-decoration: none;
    }
    @keyframes calFade { from { opacity: 0; } to { opacity: 1; } }
    @keyframes calSheetUp { from { transform: translateY(100%); } to { transform: translateY(0); } }
</style>


{{-- ========================================================= --}}
{{-- CONTENT --}}
{{-- ========================================================= --}}
<div class="relative z-10 min-h-screen">

    {{-- HEADER / JUDUL --}}
    <div class="text-center pt-20 md:pt-25 pb-10 px-6">
        <h1 class="mt-6 text-3xl sm:text-4xl md:text-5xl lg:text-[52px] tracking-tight leading-tight"
            style="font-family: 'Plus Jakarta Sans', 'Inter', system-ui, -apple-system, sans-serif;
                   font-weight: 800;
                   color: #0a0a0a;
                   letter-spacing: -0.02em;
                   text-shadow: 0 2px 8px rgba(255,255,255,0.9), 0 4px 16px rgba(255,255,255,0.6);">
            Pilih Aula yang Ingin Dibooking
        </h1>
    </div>


    {{-- DAFTAR AULA --}}
    <div class="max-w-[1215px] mx-auto px-4 sm:px-6 pb-24 pt-6">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-6 sm:gap-8 items-start">

            @forelse($aulas as $aula)
                @php
                    $fotos     = is_array($aula->foto) ? $aula->foto : [];
                    $totalFoto = count($fotos);

                    $tanggalTerpakai  = $aula->tanggal_terpakai ?? [];
                    $totalTerpakai    = count($tanggalTerpakai);

                    $bulanIni   = now()->month;
                    $tahunIni   = now()->year;
                    $today = date('Y-m-d');

                    $bookingHariIni = \App\Models\Booking::where('aula_id', $aula->id)
                        ->whereDate('tanggal_booking', $today)
                        ->whereIn('status', ['pending', 'approved'])
                        ->count();

                    // Data bulan berjalan untuk kalender mini (dirender oleh JS)
                    $monthData = [
                        'bulan'    => $bulanIni,
                        'tahun'    => $tahunIni,
                        'statuses' => (object) ($aula->date_statuses ?? []),
                        'bookings' => (object) ($aula->booking_map ?? []),
                        'terpakai' => $totalTerpakai,
                    ];
                @endphp

                {{-- CARD AULA --}}
                <div class="booking-card bg-white rounded-2xl overflow-hidden shadow-[0_10px_25px_rgba(0,0,0,0.15)] hover:shadow-[0_15px_35px_rgba(0,0,0,0.2)] transition-shadow duration-300"
                     style="animation-delay: {{ $loop->index * 120 }}ms;">

                    {{-- FOTO AULA --}}
                    <div class="relative h-52 sm:h-56 bg-gray-100 overflow-hidden group"
                         x-data="{ currentSlide: 0, totalSlides: {{ $totalFoto > 0 ? $totalFoto : 1 }} }">

                        <div class="absolute inset-0">
                            @if($totalFoto > 0)
                                @foreach($fotos as $index => $foto)
                                    <div x-show="currentSlide === {{ $index }}"
                                         x-transition:enter="transition ease-out duration-500"
                                         x-transition:enter-start="opacity-0 scale-105"
                                         x-transition:enter-end="opacity-100 scale-100"
                                         class="absolute inset-0">
                                        <img src="{{ asset('storage/' . $foto) }}"
                                             alt="{{ $aula->nama }}"
                                             class="card-image w-full h-full object-cover">
                                    </div>
                                @endforeach
                            @else
                                <div class="w-full h-full flex items-center justify-center bg-gradient-to-br from-gray-100 to-gray-200">
                                    <svg class="w-20 h-20 text-gray-300" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                              d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                </div>
                            @endif
                        </div>

                        <div class="absolute inset-0 bg-gradient-to-t from-black/35 via-transparent to-transparent pointer-events-none"></div>

                        {{-- STATUS + INFO HARI INI --}}
                        <div class="absolute top-4 right-4 z-20 flex flex-col items-end gap-1.5">
                            @if($aula->status_aktif)
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 text-emerald-600 text-xs font-bold shadow-md">
                                    <span class="w-1.5 h-1.5 rounded-full bg-emerald-500"></span>
                                    Tersedia
                                </span>
                            @else
                                <span class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-full bg-white/95 text-red-600 text-xs font-bold shadow-md">
                                    <span class="w-1.5 h-1.5 rounded-full bg-red-500"></span>
                                    Tidak Tersedia
                                </span>
                            @endif

                            @if($bookingHariIni > 0)
                                <span class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-full bg-amber-500 text-white text-[10px] font-bold shadow-md animate-pulse-slow">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/>
                                    </svg>
                                    Hari ini terbooking
                                </span>
                            @endif
                        </div>

                        {{-- BADGE OKUPANSI --}}
                        @if($totalTerpakai > 0)
                            <div class="absolute top-4 left-4 z-20">
                                <span class="inline-flex items-center gap-1 px-2.5 py-1.5 rounded-full bg-red-500/95 text-white text-[10px] font-bold shadow-md backdrop-blur-sm">
                                    <svg class="w-3 h-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    {{ $totalTerpakai }} terpakai
                                </span>
                            </div>
                        @endif

                        @if($totalFoto > 1)
                            <button type="button"
                                    @click.stop="currentSlide = (currentSlide - 1 + totalSlides) % totalSlides"
                                    class="absolute left-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                                </svg>
                            </button>

                            <button type="button"
                                    @click.stop="currentSlide = (currentSlide + 1) % totalSlides"
                                    class="absolute right-3 top-1/2 -translate-y-1/2 z-20 w-9 h-9 rounded-full bg-black/40 hover:bg-black/60 text-white flex items-center justify-center transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                </svg>
                            </button>

                            <div class="absolute bottom-3 left-1/2 -translate-x-1/2 z-20 flex items-center gap-1.5">
                                @for($i = 0; $i < $totalFoto; $i++)
                                    <button type="button"
                                            @click.stop="currentSlide = {{ $i }}"
                                            class="h-1.5 rounded-full transition-all duration-300"
                                            :class="currentSlide === {{ $i }} ? 'bg-white w-5' : 'bg-white/60 w-1.5'"></button>
                                @endfor
                            </div>
                        @endif
                    </div>


                    {{-- INFORMASI AULA --}}
                    <div class="p-4 sm:p-6">
                        <h3 class="text-xl font-bold text-gray-900 mb-2">{{ $aula->nama }}</h3>

                        {{-- KAPASITAS --}}
                        <div class="mb-4">
                            <span class="inline-flex items-center gap-1.5 text-sm text-gray-600">
                                <svg class="w-4 h-4 text-gray-400" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                          d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z"/>
                                </svg>
                                Kapasitas:
                                <span class="font-semibold text-gray-800">{{ $aula->kapasitas }}</span>
                                Orang
                            </span>
                        </div>

                        {{-- ===================================================== --}}
                        {{-- KALENDER MINI + LIST BOOKING (COLLAPSIBLE, GANTI BULAN) --}}
                        {{-- ===================================================== --}}
                        <div class="aula-cal mb-4 rounded-xl bg-gradient-to-br from-gray-50 to-slate-50 border border-gray-100 overflow-hidden"
                             x-data="collapsePanel()"
                             data-aula-id="{{ $aula->id }}"
                             data-show-url="{{ route('booking.show', $aula->id) }}"
                             data-active="{{ $aula->status_aktif ? '1' : '0' }}"
                             data-month="{{ json_encode($monthData) }}">

                            {{-- HEADER TOGGLE --}}
                            <button type="button"
                                    @click="toggle()"
                                    class="w-full flex items-center justify-between gap-2 p-3.5 hover:bg-gray-100/50 transition-colors">
                                <div class="flex items-center gap-2 min-w-0">
                                    <svg class="w-4 h-4 text-indigo-500 flex-shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/>
                                    </svg>
                                    <span data-role="title" class="text-xs font-bold text-gray-700 uppercase tracking-wide truncate">Ketersediaan</span>
                                    <span data-role="badge" class="text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap"></span>
                                </div>
                                <svg class="collapse-chevron w-4 h-4 text-gray-400 flex-shrink-0"
                                     :class="open ? 'rotated' : ''"
                                     fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/>
                                </svg>
                            </button>

                            {{-- CONTENT (COLLAPSIBLE) --}}
                            <div class="collapse-content px-3.5 pb-3.5"
                                 :class="open ? '' : 'closed'"
                                 x-ref="content"
                                 style="max-height: 2000px;">

                                {{-- Navigasi bulan --}}
                                <div class="cal-nav">
                                    <button type="button" class="cal-nav-btn" data-dir="-1" aria-label="Bulan sebelumnya">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/>
                                        </svg>
                                    </button>
                                    <span data-role="label" class="cal-nav-label"></span>
                                    <button type="button" class="cal-nav-btn" data-dir="1" aria-label="Bulan berikutnya">
                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/>
                                        </svg>
                                    </button>
                                </div>

                                <div class="cal-weekdays">
                                    <div>M</div><div>S</div><div>S</div><div>R</div><div>K</div><div>J</div><div>S</div>
                                </div>

                                <div class="cal-grid cal-days" data-role="grid"></div>

                                <div class="cal-legend">
                                    <span><span class="dot" style="background:#ef4444"></span>Penuh</span>
                                    <span><span class="dot" style="background:#f59e0b"></span>Sebagian</span>
                                    <span><span class="dot" style="background:#e5e7eb"></span>Tersedia</span>
                                </div>
                                <p class="cal-hint">
                                    <span class="hidden-touch">Arahkan kursor ke tanggal untuk melihat detail.</span>
                                    <span class="only-touch">Ketuk tanggal untuk melihat detail.</span>
                                </p>

                                <div data-role="error" class="cal-error" style="display:none"></div>

                                <div class="cal-list-wrap" data-role="listwrap"></div>
                            </div>
                        </div>

                        {{-- BUTTON BOOKING --}}
                        @if($aula->status_aktif)
                            <a href="{{ route('booking.show', $aula->id) }}"
                               class="booking-btn w-full h-12 rounded-xl bg-indigo-600 hover:bg-indigo-700 text-white flex items-center justify-center text-sm font-semibold transition shadow-sm hover:shadow-md relative z-20">
                                <span class="relative z-10">Lihat Ketersediaan & Booking</span>
                            </a>
                        @else
                            <button type="button" disabled
                                    class="w-full h-12 rounded-xl bg-gray-200 text-gray-500 text-sm font-semibold cursor-not-allowed">
                                Tidak Tersedia
                            </button>
                        @endif
                    </div>
                </div>

            @empty

                {{-- TIDAK ADA AULA --}}
                <div class="col-span-full">
                    <div class="bg-white/95 rounded-2xl p-12 text-center shadow-xl">
                        <svg class="w-24 h-24 text-gray-300 mx-auto mb-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5"
                                  d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011 1h2a1 1 0 011 1v5m-4 0h4"/>
                        </svg>

                        <h3 class="text-2xl font-bold text-gray-700 mb-2">Belum Ada Aula Tersedia</h3>
                        <p class="text-gray-500 text-sm mb-6">Silahkan hubungi admin untuk menambahkan aula.</p>

                        @if($canManageAula)
                            <a href="{{ route('admin.aula.create') }}"
                               class="inline-flex items-center px-6 py-3 bg-indigo-600 hover:bg-indigo-700 text-white rounded-xl text-sm font-semibold transition">
                                Tambah Aula Sekarang
                            </a>
                        @endif
                    </div>
                </div>

            @endforelse

        </div>
    </div>
</div>

{{-- Tooltip floating (desktop hover) --}}
<div id="cal-tip" class="cal-tip" role="tooltip"></div>


{{-- ========================================================= --}}
{{-- SCRIPT --}}
{{-- ========================================================= --}}
<script>
    // ===== COLLAPSE PANEL (Alpine component) =====
    function collapsePanel() {
        return {
            open: true,
            toggle() {
                this.open = !this.open;
                const content = this.$refs.content;
                if (!content) return;

                if (this.open) {
                    content.classList.remove('closed');
                    content.style.maxHeight = '2000px';
                } else {
                    content.style.maxHeight = content.scrollHeight + 'px';
                    content.offsetHeight; // reflow
                    content.classList.add('closed');
                }
            }
        }
    }

    (function () {
        const MONTHS_FULL = ['Januari','Februari','Maret','April','Mei','Juni','Juli','Agustus','September','Oktober','November','Desember'];
        const MONTHS_MINI = ['Jan','Feb','Mar','Apr','Mei','Jun','Jul','Agu','Sep','Okt','Nov','Des'];
        const TODAY = '{{ date("Y-m-d") }}';
        const NOW_INDEX = {{ now()->year }} * 12 + {{ now()->month }};
        const MAX_MONTHS_AHEAD = 12;

        const pad = n => String(n).padStart(2, '0');
        const isTouchDevice = () => window.matchMedia('(hover: none)').matches;

        function esc(s) {
            return String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
        }

        const cache = new Map();   // key: aulaId-tahun-bulan
        const tokens = new Map();  // anti race condition per panel

        // ------------------------------------------------------------
        // Render panel kalender dari data bulan
        // ------------------------------------------------------------
        function renderPanel(panel, data) {
            panel._data = data;
            const { bulan, tahun } = data;
            const statuses = data.statuses || {};
            const bookings = data.bookings || {};

            const firstDow = new Date(tahun, bulan - 1, 1).getDay();
            const totalDays = new Date(tahun, bulan, 0).getDate();

            let cells = '';
            for (let i = 0; i < firstDow; i++) cells += '<div></div>';

            for (let d = 1; d <= totalDays; d++) {
                const ds = `${tahun}-${pad(bulan)}-${pad(d)}`;
                const isPast = ds < TODAY;
                const status = statuses[ds] || 'available';
                const list = bookings[ds] || [];
                const label = `${d} ${MONTHS_MINI[bulan - 1]} ${tahun}`;

                let cls = 'available';
                if (isPast) cls = 'past';
                else if (status === 'full') cls = 'booked';
                else if (status === 'partial') cls = 'booked-partial';
                if (ds === TODAY) cls += ' today';

                cells += `<button type="button" class="mini-calendar-cell ${cls}"
                            data-date="${ds}" data-status="${status}" data-label="${esc(label)}"
                            ${isPast ? 'disabled' : `data-info="${esc(JSON.stringify(list))}"`}>${d}</button>`;
            }
            panel.querySelector('[data-role="grid"]').innerHTML = cells;

            // Judul, label bulan, badge
            const mini = `${MONTHS_MINI[bulan - 1]} ${tahun}`;
            panel.querySelector('[data-role="title"]').textContent = `Ketersediaan ${mini}`;
            panel.querySelector('[data-role="label"]').textContent = `${MONTHS_FULL[bulan - 1]} ${tahun}`;

            const terpakai = data.terpakai ?? Object.keys(statuses).length;
            const badge = panel.querySelector('[data-role="badge"]');
            badge.textContent = `${terpakai} terisi`;
            badge.className = 'text-[10px] font-bold px-2 py-0.5 rounded-full whitespace-nowrap ' +
                (terpakai >= 15 ? 'text-red-700 bg-red-100' : terpakai >= 7 ? 'text-amber-700 bg-amber-100' : 'text-emerald-700 bg-emerald-100');

            // Tombol prev / next
            const idx = tahun * 12 + bulan;
            const active = panel.dataset.active === '1';
            panel.querySelector('.cal-nav-btn[data-dir="-1"]').disabled = !active || idx <= NOW_INDEX;
            panel.querySelector('.cal-nav-btn[data-dir="1"]').disabled = !active || idx >= NOW_INDEX + MAX_MONTHS_AHEAD;

            // List booking
            const dates = Object.keys(bookings).sort();
            const items = [];
            dates.forEach(ds => (bookings[ds] || []).forEach(b => items.push({ ds, ...b })));

            const wrap = panel.querySelector('[data-role="listwrap"]');
            if (items.length) {
                wrap.innerHTML = `
                    <div class="cal-list-title">
                        <span>Daftar Booking</span>
                        <span class="cal-list-count">${items.length}</span>
                    </div>
                    <div class="cal-list">
                        ${items.map(b => `
                            <div class="cal-list-item">
                                <div class="cal-list-date"><small>${MONTHS_MINI[bulan - 1]}</small><b>${parseInt(b.ds.slice(8), 10)}</b></div>
                                <div class="cal-list-main">
                                    <div class="cal-list-name">${esc(b.nama)}</div>
                                    <div class="cal-list-meta">Sesi ${esc(b.sesi)}</div>
                                    <div class="cal-list-desc"><span>Keperluan:</span> ${esc(b.keperluan || '-')}</div>
                                </div>
                            </div>`).join('')}
                    </div>`;
            } else {
                wrap.innerHTML = `<div class="cal-empty">✓ Belum ada booking bulan ini</div>`;
            }
        }

        // ------------------------------------------------------------
        // Pindah bulan (AJAX, tanpa reload)
        // ------------------------------------------------------------
        function showError(panel, msg) {
            const el = panel.querySelector('[data-role="error"]');
            el.textContent = msg || '';
            el.style.display = msg ? 'block' : 'none';
        }

        function parseMonthFromShowPage(html, bulan, tahun) {
            const doc = new DOMParser().parseFromString(html, 'text/html');
            const wrapper = doc.getElementById('calendar-wrapper');
            if (!wrapper) throw new Error('no-calendar');

            const statuses = {};
            const bookings = {};
            wrapper.querySelectorAll('.show-cal-cell').forEach(c => {
                const ds = c.dataset.date;
                const st = c.dataset.status;
                if (st && st !== 'available') statuses[ds] = st;
                let info = [];
                try { info = JSON.parse(c.dataset.info || '[]') || []; } catch (e) {}
                if (info.length) bookings[ds] = info;
            });
            return { bulan, tahun, statuses, bookings, terpakai: Object.keys(statuses).length };
        }

        function loadMonth(panel, tahun, bulan) {
            const aulaId = panel.dataset.aulaId;
            const key = `${aulaId}-${tahun}-${bulan}`;
            const grid = panel.querySelector('[data-role="grid"]');
            showError(panel, '');
            hideTip();

            if (cache.has(key)) { renderPanel(panel, cache.get(key)); return; }

            const token = (tokens.get(aulaId) || 0) + 1;
            tokens.set(aulaId, token);
            grid.classList.add('loading');

            fetch(`${panel.dataset.showUrl}?bulan=${bulan}&tahun=${tahun}`, {
                headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'text/html' },
                credentials: 'same-origin'
            })
            .then(res => { if (!res.ok) throw new Error('HTTP ' + res.status); return res.text(); })
            .then(html => {
                if (tokens.get(aulaId) !== token) return;
                const data = parseMonthFromShowPage(html, bulan, tahun);
                cache.set(key, data);
                renderPanel(panel, data);
            })
            .catch(() => {
                if (tokens.get(aulaId) !== token) return;
                showError(panel, 'Gagal memuat data bulan ini. Coba lagi.');
            })
            .finally(() => {
                if (tokens.get(aulaId) === token) grid.classList.remove('loading');
            });
        }

        // ------------------------------------------------------------
        // Tooltip desktop & bottom sheet HP
        // ------------------------------------------------------------
        const tipEl = () => document.getElementById('cal-tip');
        let tipCell = null;

        function parseInfo(cell) {
            try { return JSON.parse(cell.dataset.info || '[]') || []; } catch (e) { return []; }
        }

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

        function openSheet(cell, panel) {
            closeSheet();
            const list = parseInfo(cell);
            const full = cell.dataset.status === 'full';
            const active = panel.dataset.active === '1';
            const d = panel._data;
            const cta = active
                ? `<a class="cal-sheet-cta" href="${esc(panel.dataset.showUrl)}?bulan=${d.bulan}&tahun=${d.tahun}">Lihat Ketersediaan & Booking</a>`
                : '';

            const sub = list.length
                ? `<span style="color:${full ? '#dc2626' : '#d97706'}">${list.length} booking${full ? ' · Penuh' : ''}</span>`
                : `<span style="color:#059669">Tersedia</span>`;

            const body = list.length
                ? itemsHtml(list)
                : `<div class="cal-sheet-free">✓ Tanggal ini masih kosong</div><div class="cal-sheet-free-sub">Belum ada yang booking.</div>`;

            const overlay = document.createElement('div');
            overlay.className = 'cal-sheet-overlay';
            overlay.innerHTML = `
                <div class="cal-sheet" role="dialog" aria-modal="true">
                    <div class="cal-sheet-handle"></div>
                    <div class="cal-sheet-head">
                        <div>
                            <div class="cal-sheet-date">${esc(cell.dataset.label)}</div>
                            <div class="cal-sheet-sub">${sub}</div>
                        </div>
                        <button type="button" class="cal-sheet-close" aria-label="Tutup">&times;</button>
                    </div>
                    <div class="cal-sheet-body">${body}</div>
                    ${cta}
                </div>`;
            document.body.appendChild(overlay);
            document.body.style.overflow = 'hidden';

            overlay.addEventListener('click', e => {
                if (e.target === overlay || e.target.closest('.cal-sheet-close')) closeSheet();
            });
        }

        function closeSheet() {
            document.querySelectorAll('.cal-sheet-overlay').forEach(el => el.remove());
            document.body.style.overflow = '';
        }

        // ------------------------------------------------------------
        // Event delegation
        // ------------------------------------------------------------
        document.addEventListener('click', function (e) {
            const nav = e.target.closest('.cal-nav-btn');
            if (nav && !nav.disabled) {
                const panel = nav.closest('.aula-cal');
                if (!panel || !panel._data) return;
                let { bulan, tahun } = panel._data;
                bulan += parseInt(nav.dataset.dir, 10);
                if (bulan < 1) { bulan = 12; tahun--; }
                if (bulan > 12) { bulan = 1; tahun++; }
                loadMonth(panel, tahun, bulan);
                return;
            }

            const cell = e.target.closest('.mini-calendar-cell');
            if (cell && !cell.disabled && isTouchDevice()) {
                const panel = cell.closest('.aula-cal');
                if (panel) openSheet(cell, panel);
            }
        });

        document.addEventListener('mouseover', function (e) {
            if (isTouchDevice()) return;
            const cell = e.target.closest('.mini-calendar-cell');
            if (!cell || !cell.dataset.info || cell === tipCell) return;
            showTip(cell);
        });

        document.addEventListener('mouseout', function (e) {
            const cell = e.target.closest('.mini-calendar-cell');
            if (!cell || cell.contains(e.relatedTarget)) return;
            hideTip();
        });

        window.addEventListener('scroll', hideTip, { passive: true });
        window.addEventListener('resize', hideTip);
        document.addEventListener('keydown', e => { if (e.key === 'Escape') closeSheet(); });

        // ------------------------------------------------------------
        // Init
        // ------------------------------------------------------------
        function init() {
            document.querySelectorAll('.aula-cal').forEach(panel => {
                try {
                    const data = JSON.parse(panel.dataset.month);
                    cache.set(`${panel.dataset.aulaId}-${data.tahun}-${data.bulan}`, data);
                    renderPanel(panel, data);
                } catch (e) { /* abaikan */ }
            });
        }
        if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', init);
        else init();
    })();

    // ===== RIPPLE EFFECT (hanya di tombol booking) =====
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('.booking-btn').forEach(btn => {
            btn.addEventListener('click', function (e) {
                const rect = btn.getBoundingClientRect();
                const x = e.clientX - rect.left;
                const y = e.clientY - rect.top;

                const ripple = document.createElement('span');
                ripple.classList.add('ripple-effect');

                const size = Math.max(rect.width, rect.height);
                ripple.style.width = ripple.style.height = size + 'px';
                ripple.style.left = (x - size / 2) + 'px';
                ripple.style.top = (y - size / 2) + 'px';

                if (getComputedStyle(btn).position === 'static') btn.style.position = 'relative';
                btn.style.overflow = 'hidden';
                btn.appendChild(ripple);
                setTimeout(() => ripple.remove(), 700);
            });
        });
    });
</script>

@endsection
