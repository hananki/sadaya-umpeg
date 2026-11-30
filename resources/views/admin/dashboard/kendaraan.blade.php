@extends('layouts.admin')

@section('title', 'Dashboard - Pengelola Kendaraan')

@section('content')
<div class="space-y-6 bg-slate-50 min-h-screen pb-10 p-4 sm:p-6">
    <!-- Header Card -->
    <div class="bg-gradient-to-r from-emerald-500 to-teal-600 rounded-2xl shadow-lg p-6 sm:p-8 relative overflow-hidden">
        <div class="absolute top-0 right-0 -mr-16 -mt-16 w-64 h-64 rounded-full bg-white/10 pointer-events-none rotate-anim"></div>
        <div class="relative z-10 flex flex-col sm:flex-row sm:items-center sm:justify-between gap-4">
            <div>
                <span class="inline-flex items-center gap-1.5 px-3 py-1 rounded-full text-xs font-bold uppercase tracking-wider bg-white/20 text-white backdrop-blur-sm border border-white/25 mb-3">
                    <span class="w-2 h-2 rounded-full bg-emerald-200"></span>
                    Dashboard Role · Pengelola Kendaraan
                </span>
                <h1 class="text-2xl sm:text-3xl font-extrabold text-white tracking-tight">Dashboard Pajak Kendaraan</h1>
                <p class="text-sm sm:text-base text-emerald-50 mt-1.5">
                    Selamat datang, <strong>{{ Auth::user()->name }}</strong>! Berikut ringkasan kendaraan dinas dan jatuh tempo pajak.
                </p>
            </div>
            <div class="flex flex-wrap gap-2">
                <a href="{{ route('admin.kendaraan.create') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-white text-emerald-700 font-bold text-sm rounded-xl shadow-sm hover:bg-emerald-50 transition">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
                    Tambah Kendaraan
                </a>
                <a href="{{ route('admin.kendaraan.index') }}"
                   class="inline-flex items-center gap-2 px-4 py-2.5 bg-emerald-700/40 text-white border border-white/25 font-bold text-sm rounded-xl hover:bg-emerald-700/60 transition">
                    Kelola Kendaraan &rarr;
                </a>
            </div>
        </div>
    </div>

    <!-- Statistik Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-5">
        <!-- Total Kendaraan -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:-translate-y-1 transition-all group">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Total Kendaraan</p>
                    <p class="text-3xl font-extrabold text-slate-900">{{ $totalKendaraan ?? 0 }}</p>
                    <p class="text-xs text-slate-400 mt-1.5">
                        <span class="text-emerald-600 font-bold">{{ $kendaraanAktif ?? 0 }}</span> aktif · {{ $kendaraanNonaktif ?? 0 }} nonaktif
                    </p>
                </div>
                <div class="bg-emerald-50 p-3 rounded-xl text-emerald-600 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 17h8M8 17a2 2 0 11-4 0 2 2 0 014 0zm8 0a2 2 0 104 0 2 2 0 00-4 0zM3 13l2-5a2 2 0 011.9-1.3h10.2A2 2 0 0119 8l2 5m-18 0h18v3a1 1 0 01-1 1h-1m-14 0H4a1 1 0 01-1-1v-3z"/></svg>
                </div>
            </div>
        </div>

        <!-- Pajak Terlambat -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:-translate-y-1 transition-all group">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Pajak Terlambat</p>
                    <p class="text-3xl font-extrabold text-red-600">{{ $pajakTerlambat ?? 0 }}</p>
                    <p class="text-xs text-slate-400 mt-1.5">Lewat jatuh tempo</p>
                </div>
                <div class="bg-red-50 p-3 rounded-xl text-red-600 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <!-- Pajak Segera (<= 30 Hari) -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:-translate-y-1 transition-all group">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Jatuh Tempo &le; 30 Hari</p>
                    <p class="text-3xl font-extrabold text-amber-600">{{ $pajakSegera ?? 0 }}</p>
                    <p class="text-xs text-slate-400 mt-1.5">Perlu segera diproses</p>
                </div>
                <div class="bg-amber-50 p-3 rounded-xl text-amber-600 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>

        <!-- Sudah Bayar Bulan Ini -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 hover:-translate-y-1 transition-all group">
            <div class="flex items-start justify-between">
                <div>
                    <p class="text-slate-500 text-xs font-bold uppercase tracking-wider mb-1">Lunas Bulan Ini</p>
                    <p class="text-3xl font-extrabold text-blue-600">{{ $pajakSudahBayarBulanIni ?? 0 }}</p>
                    <p class="text-xs text-slate-400 mt-1.5">Pajak ditandai lunas</p>
                </div>
                <div class="bg-blue-50 p-3 rounded-xl text-blue-600 group-hover:scale-110 transition-transform">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                </div>
            </div>
        </div>
    </div>

    <!-- Daftar Pajak Mendesak & Kendaraan Terbaru -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Pajak Mendesak -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5 lg:col-span-2">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-800">Pajak Kendaraan Mendesak (&le; 30 Hari / Terlambat)</h3>
                <a href="{{ route('admin.kendaraan.index') }}" class="text-emerald-600 hover:text-emerald-700 text-sm font-bold transition-colors">Lihat Semua &rarr;</a>
            </div>
            <div class="overflow-x-auto">
                <table class="w-full text-sm">
                    <thead class="border-b border-slate-200 bg-slate-50">
                        <tr>
                            <th class="text-left py-3 px-4 font-bold text-slate-600 rounded-tl-lg">Plat / Merk</th>
                            <th class="text-left py-3 px-4 font-bold text-slate-600">Jenis Pajak</th>
                            <th class="text-left py-3 px-4 font-bold text-slate-600">Jatuh Tempo</th>
                            <th class="text-center py-3 px-4 font-bold text-slate-600 rounded-tr-lg">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($pajakMendesakList as $pajak)
                            @php
                                $due = \Carbon\Carbon::parse($pajak->tanggal_jatuh_tempo)->startOfDay();
                                $sisa = (int) now()->startOfDay()->diffInDays($due, false);
                                $jenis = $pajak->jenis_pajak === '5_tahunan' ? '5 Tahunan' : 'Tahunan';
                            @endphp
                            <tr class="hover:bg-slate-50 transition-colors">
                                <td class="py-3 px-4">
                                    <div class="font-bold text-slate-900">{{ $pajak->kendaraan->plat_nomor ?? '-' }}</div>
                                    <div class="text-xs text-slate-500">{{ $pajak->kendaraan->merk ?? '-' }} · {{ $pajak->kendaraan->user->name ?? $pajak->kendaraan->pemakai ?? '-' }}</div>
                                </td>
                                <td class="py-3 px-4 text-slate-700 font-medium">{{ $jenis }}</td>
                                <td class="py-3 px-4">
                                    <div class="text-slate-800 font-medium">{{ $due->format('d M Y') }}</div>
                                    @if($sisa < 0)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 text-[11px] font-bold rounded bg-red-100 text-red-700">Terlambat {{ abs($sisa) }} hari</span>
                                    @elseif($sisa === 0)
                                        <span class="inline-block mt-0.5 px-2 py-0.5 text-[11px] font-bold rounded bg-orange-100 text-orange-700">Hari ini</span>
                                    @else
                                        <span class="inline-block mt-0.5 px-2 py-0.5 text-[11px] font-bold rounded bg-amber-100 text-amber-700">{{ $sisa }} hari lagi</span>
                                    @endif
                                </td>
                                <td class="py-3 px-4 text-center">
                                    <a href="{{ route('admin.kendaraan.show', $pajak->kendaraan_id) }}"
                                       class="inline-flex items-center gap-1 px-3 py-1.5 text-xs font-semibold text-emerald-700 bg-emerald-50 border border-emerald-200 rounded-lg hover:bg-emerald-100 transition">
                                        Detail & Bayar
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="py-8 text-center text-slate-500 font-medium">Tidak ada pajak kendaraan mendesak saat ini.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Kendaraan Terbaru -->
        <div class="bg-white rounded-2xl shadow-sm border border-slate-200 p-5">
            <div class="flex items-center justify-between mb-4">
                <h3 class="text-lg font-bold text-slate-800">Kendaraan Terbaru</h3>
                <a href="{{ route('admin.kendaraan.index') }}" class="text-emerald-600 hover:text-emerald-700 text-sm font-bold transition-colors">Semua &rarr;</a>
            </div>
            <div class="space-y-3">
                @forelse($kendaraanTerbaru as $item)
                    <a href="{{ route('admin.kendaraan.show', $item->id) }}" class="block p-3 bg-slate-50 rounded-xl border border-slate-100 hover:bg-slate-100 transition-colors">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-bold text-slate-900 text-sm">{{ $item->plat_nomor }}</span>
                            <span class="px-2 py-0.5 text-[11px] font-bold rounded-md {{ $item->status === 'aktif' ? 'bg-emerald-100 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ ucfirst($item->status ?? 'aktif') }}
                            </span>
                        </div>
                        <p class="text-xs text-slate-500 mt-1 truncate">{{ $item->merk ?? '-' }} · {{ $item->user->name ?? $item->pemakai ?? '-' }}</p>
                    </a>
                @empty
                    <p class="text-center text-slate-500 py-6 text-sm font-medium">Belum ada data kendaraan.</p>
                @endforelse
            </div>
        </div>
    </div>
</div>

<style>
    .rotate-anim { animation: spin-anim 15s linear infinite; }
    @keyframes spin-anim { 0% { transform: rotate(0deg); } 100% { transform: rotate(360deg); } }
</style>
@endsection
