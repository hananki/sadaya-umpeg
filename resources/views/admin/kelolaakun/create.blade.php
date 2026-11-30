@php
    /** @var \App\Models\User|null $userAuth */
    $userAuth = Auth::user();
    $isAdmin = $userAuth?->isAdmin() ?? false;
    $layout = $isAdmin ? 'layouts.admin' : 'layouts.user';

    $isEdit = $user !== null;
    $title = $isEdit ? 'Edit Akun' : 'Tambah Akun Baru';
    $subtitle = $isEdit
        ? 'Ubah data pengguna dan hak akses mereka di dalam sistem.'
        : 'Tambahkan pengguna baru dan atur hak akses mereka di dalam sistem.';
    $action = $isEdit
        ? route('admin.kelolaakun.update', $user->id)
        : route('admin.kelolaakun.store');

    // Class dasar (hanya tampilan)
    $inputClass = 'w-full bg-gray-50/60 border border-gray-200 rounded-xl pl-11 pr-4 py-3 text-[15px] text-gray-800 placeholder-gray-400 shadow-sm transition-all duration-200 hover:border-gray-300 focus:bg-white focus:border-teal-500 focus:ring-4 focus:ring-teal-500/15 focus:outline-none';
    $labelClass = 'block text-sm font-semibold text-gray-700 mb-1.5';
    $iconWrap   = 'pointer-events-none absolute inset-y-0 left-0 pl-3.5 flex items-center text-gray-400 transition-colors group-focus-within:text-teal-600';
@endphp

@extends($layout)

@section('content')
<style>
    [x-cloak] { display: none !important; }

    /* ===== Animasi masuk halaman ===== */
    @keyframes fadeUp { from { opacity: 0; transform: translateY(18px); } to { opacity: 1; transform: translateY(0); } }
    .anim-up { opacity: 0; animation: fadeUp .6s cubic-bezier(.2,.8,.2,1) forwards; }
    .d1 { animation-delay: .05s; } .d2 { animation-delay: .15s; } .d3 { animation-delay: .25s; }
    .d4 { animation-delay: .35s; } .d5 { animation-delay: .45s; } .d6 { animation-delay: .55s; }

    /* ===== Tombol shine ===== */
    .btn-shine { position: relative; overflow: hidden; }
    .btn-shine::after {
        content: ''; position: absolute; top: 0; left: -75%; width: 50%; height: 100%;
        background: linear-gradient(120deg, transparent, rgba(255,255,255,.35), transparent);
        transform: skewX(-20deg); transition: left .7s ease;
    }
    .btn-shine:hover::after { left: 130%; }

    /* ===== Overlay simpan ===== */
    @keyframes spinRing { to { transform: rotate(360deg); } }
    @keyframes dash { 0% { stroke-dasharray: 1, 200; stroke-dashoffset: 0; } 50% { stroke-dasharray: 90, 200; stroke-dashoffset: -35; } 100% { stroke-dasharray: 90, 200; stroke-dashoffset: -125; } }
    .ring-spin { animation: spinRing 1.4s linear infinite; transform-origin: center; }
    .ring-dash { animation: dash 1.4s ease-in-out infinite; }

    @keyframes drawCircle { from { stroke-dashoffset: 190; } to { stroke-dashoffset: 0; } }
    @keyframes drawCheck  { from { stroke-dashoffset: 50; }  to { stroke-dashoffset: 0; } }
    @keyframes popIn { 0% { transform: scale(.6); opacity: 0; } 60% { transform: scale(1.08); } 100% { transform: scale(1); opacity: 1; } }
    .draw-circle { stroke-dasharray: 190; stroke-dashoffset: 190; animation: drawCircle .5s ease forwards; }
    .draw-check  { stroke-dasharray: 50;  stroke-dashoffset: 50;  animation: drawCheck .35s .35s ease forwards; }
    .pop-in { animation: popIn .45s cubic-bezier(.2,.9,.3,1.2) forwards; }

    @keyframes burst {
        0%   { transform: translate(0,0) scale(1); opacity: 1; }
        100% { transform: translate(var(--x), var(--y)) scale(0); opacity: 0; }
    }
    .spark { position: absolute; left: 50%; top: 50%; width: 8px; height: 8px; border-radius: 9999px; animation: burst .8s .4s ease-out forwards; opacity: 0; }

    @keyframes progressBar { from { width: 0; } to { width: 100%; } }
    .progress-fill { animation: progressBar 1.3s ease-in-out forwards; }

    @media (prefers-reduced-motion: reduce) {
        .anim-up, .ring-spin, .ring-dash, .draw-circle, .draw-check, .pop-in, .spark, .progress-fill { animation-duration: .01ms !important; animation-delay: 0s !important; }
    }
</style>

<div class="min-h-screen bg-gradient-to-br from-teal-50/60 via-white to-blue-50/50">
<div class="max-w-4xl mx-auto px-4 sm:px-6 lg:px-8 py-6 sm:py-10">

    <!-- Header -->
    <div class="flex items-center gap-4 mb-8 anim-up d1">
        <a href="{{ route('admin.kelolaakun.index') }}"
           class="group p-3 bg-white rounded-full shadow-sm ring-1 ring-gray-100 hover:ring-teal-200 hover:shadow-md transition-all shrink-0"
           aria-label="Kembali">
            <svg class="w-5 h-5 text-gray-600 group-hover:text-teal-600 group-hover:-translate-x-0.5 transition-all" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
        </a>
        <div class="min-w-0">
            <h1 class="text-2xl sm:text-3xl font-extrabold tracking-tight text-gray-800 leading-tight">{{ $title }}</h1>
            <p class="text-sm text-gray-500 mt-1">{{ $subtitle }}</p>
        </div>
    </div>

    <!-- Card Form -->
    <div class="bg-white/90 backdrop-blur rounded-3xl shadow-xl shadow-teal-900/5 ring-1 ring-gray-100 overflow-hidden anim-up d2"
         x-data="formAkun('{{ old('bidang', $user->bidang ?? '') }}')">

        <div class="h-1.5 bg-gradient-to-r from-teal-400 via-cyan-400 to-blue-500"></div>

        <div class="p-5 sm:p-8 md:p-10">

            @if(session('error'))
                <div class="flex items-start gap-3 bg-red-50 text-red-700 border border-red-200 p-4 rounded-xl mb-6 text-sm">
                    <svg class="w-5 h-5 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    <span>{{ session('error') }}</span>
                </div>
            @endif

            <form x-ref="form" action="{{ $action }}" method="POST" @submit.prevent="playSaveAnimation()">
                @csrf
                @if($isEdit)
                    @method('PUT')
                @endif

                <!-- ========== SECTION 1: DATA PRIBADI ========== -->
                <div class="mb-10 anim-up d3">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-teal-50 text-teal-600 ring-1 ring-teal-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-gray-800">Data Pribadi</h3>
                            <p class="text-xs text-gray-500">Identitas dasar pegawai</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Nama Lengkap -->
                        <div class="md:col-span-2">
                            <label class="{{ $labelClass }}">Nama Lengkap <span class="text-red-500">*</span></label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z"/></svg>
                                </span>
                                <input type="text" name="name"
                                       value="{{ old('name', $user->name ?? '') }}"
                                       placeholder="Masukkan nama lengkap"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('name') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- NIP -->
                        <div>
                            <label class="{{ $labelClass }}">NIP / NI PPPK</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10 6H5a2 2 0 00-2 2v9a2 2 0 002 2h14a2 2 0 002-2V8a2 2 0 00-2-2h-5m-4 0V5a2 2 0 114 0v1m-4 0a2 2 0 104 0"/></svg>
                                </span>
                                <input type="text" name="nip"
                                       value="{{ old('nip', $user->nip ?? '') }}"
                                       placeholder="Contoh: 19780712 200701 2 016"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('nip') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- No WhatsApp -->
                        <div>
                            <label class="{{ $labelClass }}">No. WhatsApp</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 5a2 2 0 012-2h3.28a1 1 0 01.95.68l1.5 4.5a1 1 0 01-.5 1.2l-2.26 1.13a11 11 0 005.5 5.5l1.13-2.26a1 1 0 011.2-.5l4.5 1.5a1 1 0 01.68.95V19a2 2 0 01-2 2h-1C9.72 21 3 14.28 3 6V5z"/></svg>
                                </span>
                                <input type="text" name="whatsapp"
                                       value="{{ old('whatsapp', $user->whatsapp ?? '') }}"
                                       placeholder="0812xxxxxxx"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('whatsapp') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- ========== SECTION 2: DATA KEPEGAWAIAN ========== -->
                <div class="mb-10 anim-up d4">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-blue-50 text-blue-600 ring-1 ring-blue-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 21V5a2 2 0 00-2-2H7a2 2 0 00-2 2v16m14 0h2m-2 0h-5m-9 0H3m2 0h5M9 7h1m-1 4h1m4-4h1m-1 4h1m-5 10v-5a1 1 0 011-1h2a1 1 0 011 1v5m-4 0h4"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-gray-800">Data Kepegawaian</h3>
                            <p class="text-xs text-gray-500">Jabatan, golongan, dan unit kerja</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Jabatan -->
                        <div>
                            <label class="{{ $labelClass }}">Jabatan <span class="text-xs text-gray-400 font-normal">(opsional)</span></label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                                <input type="text" name="jabatan"
                                       value="{{ old('jabatan', $user->jabatan ?? '') }}"
                                       placeholder="Contoh: Kepala Bidang, Perencana Ahli Muda"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('jabatan') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Golongan -->
                        <div>
                            <label class="{{ $labelClass }}">Golongan</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 6h16M4 12h16M4 18h7"/></svg>
                                </span>
                                <input type="text" name="golongan"
                                       value="{{ old('golongan', $user->golongan ?? '') }}"
                                       placeholder="Contoh: IV/c, III/d, IX"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('golongan') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Bidang (Dropdown + Manual Input) — OPSIONAL -->
                        <div class="md:col-span-2">
                            <label class="{{ $labelClass }}">Asal Bidang / Bagian <span class="text-xs text-gray-400 font-normal">(opsional)</span></label>

                            {{-- Dropdown Bidang --}}
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 7h18M3 12h18M3 17h18"/></svg>
                                </span>
                                <select x-model="selected"
                                        @change="handleChange()"
                                        class="{{ $inputClass }} appearance-none cursor-pointer pr-10">
                                    <option value="">-- Pilih Bidang --</option>
                                    @foreach(($bidangList ?? collect()) as $bidang)
                                        <option value="{{ $bidang }}">{{ ucwords(strtolower($bidang)) }}</option>
                                    @endforeach
                                    <option value="__lainnya__">Lainnya (isi manual)...</option>
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </span>
                            </div>

                            {{-- Input Manual (muncul kalau pilih "Lainnya") --}}
                            <div x-show="isLainnya" x-cloak
                                 x-transition:enter="transition ease-out duration-300"
                                 x-transition:enter-start="opacity-0 -translate-y-2"
                                 x-transition:enter-end="opacity-100 translate-y-0"
                                 class="mt-3">
                                <input type="text"
                                       x-model="customBidang"
                                       placeholder="Ketik nama bidang manual..."
                                       class="w-full border border-teal-300 bg-teal-50/40 rounded-xl px-4 py-3 text-[15px] shadow-sm focus:border-teal-500 focus:ring-4 focus:ring-teal-500/15 focus:outline-none">
                                <p class="text-xs text-gray-500 mt-1.5">Isi nama bidang dengan lengkap</p>
                            </div>

                            {{-- Hidden input yang dikirim ke controller --}}
                            <input type="hidden" name="bidang" :value="finalBidang">

                            @error('bidang') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>
                </div>

                <!-- ========== SECTION 3: AKUN & HAK AKSES ========== -->
                <div class="mb-10 anim-up d5">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-violet-50 text-violet-600 ring-1 ring-violet-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-gray-800">Akun & Hak Akses</h3>
                            <p class="text-xs text-gray-500">Kredensial login dan peran dalam sistem</p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Username -->
                        <div>
                            <label class="{{ $labelClass }}">Username</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M16 12a4 4 0 10-8 0 4 4 0 008 0zm0 0v1.5a2.5 2.5 0 005 0V12a9 9 0 10-9 9m4.5-1.206a8.959 8.959 0 01-4.5 1.207"/></svg>
                                </span>
                                <input type="text" name="username"
                                       value="{{ old('username', $user->username ?? '') }}"
                                       placeholder="Kosongkan jika pegawai tidak perlu login"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('username') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Email -->
                        <div>
                            <label class="{{ $labelClass }}">Email Aktif</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z"/></svg>
                                </span>
                                <input type="email" name="email"
                                       value="{{ old('email', $user->email ?? '') }}"
                                       placeholder="example@domain.com"
                                       class="{{ $inputClass }}">
                            </div>
                            @error('email') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Role (Multi-Role) -->
                        @php
                            $selectedRoles = old('roles', isset($user) ? $user->getRolesList() : ['user']);
                            if (! is_array($selectedRoles)) {
                                $selectedRoles = [$selectedRoles];
                            }
                            $roleOptions = [
                                'user' => ['label' => 'User / Pegawai', 'desc' => 'Akses standar pegawai'],
                                'pengelola_surat' => ['label' => 'Pengelola Surat', 'desc' => 'Kelola & dashboard surat'],
                                'pengelola_aula' => ['label' => 'Pengelola Aula (Booking)', 'desc' => 'Kelola aula, booking & dashboard'],
                                'pengelola_absensi' => ['label' => 'Pengelola Absensi', 'desc' => 'Kelola sesi, absensi & dashboard'],
                                'pengelola_kendaraan' => ['label' => 'Pengelola Kendaraan', 'desc' => 'Kelola pajak kendaraan & dashboard'],
                                'admin' => ['label' => 'Admin (Akses Penuh)', 'desc' => 'Semua menu & pengaturan sistem'],
                            ];
                        @endphp
                        <div class="md:col-span-2">
                            <label class="{{ $labelClass }}">
                                Peran / Role <span class="text-red-500">*</span>
                                <span class="text-xs font-normal text-gray-500 ml-1">(Bisa pilih lebih dari 1 role)</span>
                            </label>
                            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                                @foreach($roleOptions as $roleValue => $roleMeta)
                                    <label class="relative cursor-pointer select-none">
                                        <input type="checkbox"
                                               name="roles[]"
                                               value="{{ $roleValue }}"
                                               {{ in_array($roleValue, $selectedRoles, true) ? 'checked' : '' }}
                                               class="peer sr-only">
                                        <div class="h-full flex items-start gap-3 p-3.5 rounded-xl border-2 border-gray-200 bg-white transition-all duration-200
                                                    hover:border-teal-300 hover:-translate-y-0.5 hover:shadow-md
                                                    peer-focus-visible:ring-4 peer-focus-visible:ring-teal-500/20
                                                    peer-checked:border-teal-500 peer-checked:bg-teal-50/60 peer-checked:shadow-md peer-checked:shadow-teal-500/10
                                                    peer-checked:[&_.chk]:bg-teal-500 peer-checked:[&_.chk]:border-teal-500 peer-checked:[&_.chk_svg]:scale-100 peer-checked:[&_.chk_svg]:opacity-100">
                                            <span class="chk mt-0.5 flex items-center justify-center w-5 h-5 shrink-0 rounded-md border-2 border-gray-300 transition-all duration-200">
                                                <svg class="w-3 h-3 text-white scale-50 opacity-0 transition-all duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3.5" d="M5 13l4 4L19 7"/></svg>
                                            </span>
                                            <div class="min-w-0">
                                                <div class="text-sm font-semibold text-gray-800">{{ $roleMeta['label'] }}</div>
                                                <div class="text-xs text-gray-500 mt-0.5">{{ $roleMeta['desc'] }}</div>
                                            </div>
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            @error('roles') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                            @error('roles.*') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Status -->
                        <div>
                            <label class="{{ $labelClass }}">Status Akun <span class="text-red-500">*</span></label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 13l4 4L19 7"/></svg>
                                </span>
                                <select name="status" class="{{ $inputClass }} appearance-none cursor-pointer pr-10">
                                    <option value="aktif"    {{ old('status', $user->status ?? 'aktif') == 'aktif'    ? 'selected' : '' }}>Aktif</option>
                                    <option value="nonaktif" {{ old('status', $user->status ?? '') == 'nonaktif' ? 'selected' : '' }}>Nonaktif</option>
                                </select>
                                <span class="pointer-events-none absolute inset-y-0 right-0 pr-3.5 flex items-center text-gray-400">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"/></svg>
                                </span>
                            </div>
                            @error('status') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>
                    </div>

                    <!-- Info: Login Opsional -->
                    <div class="mt-5 p-4 bg-gradient-to-r from-blue-50 to-cyan-50 border border-blue-100 rounded-xl">
                        <div class="flex items-start gap-3">
                            <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            <div class="text-sm text-blue-800">
                                <p class="font-semibold mb-0.5">Pegawai tanpa akun login?</p>
                                <p>Kosongkan <strong>username</strong>, <strong>email</strong>, dan <strong>password</strong> jika pegawai hanya untuk diabsen dan tidak perlu login ke sistem.</p>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- ========== SECTION 4: PASSWORD ========== -->
                <div class="mb-8 anim-up d6">
                    <div class="flex items-center gap-3 mb-5">
                        <span class="flex items-center justify-center w-10 h-10 rounded-xl bg-amber-50 text-amber-600 ring-1 ring-amber-100">
                            <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                        </span>
                        <div>
                            <h3 class="text-base font-bold text-gray-800">Password</h3>
                            <p class="text-xs text-gray-500">
                                @if($isEdit)
                                    Kosongkan jika tidak ingin ubah
                                @else
                                    Kosongkan jika pegawai tanpa akun
                                @endif
                            </p>
                        </div>
                    </div>

                    <div class="grid grid-cols-1 md:grid-cols-2 gap-5">
                        <!-- Password -->
                        <div>
                            <label class="{{ $labelClass }}">Password</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"/></svg>
                                </span>
                                <input type="password"
                                       id="password"
                                       name="password"
                                       placeholder="Minimal 8 karakter"
                                       class="{{ $inputClass }} !pr-12">
                                <button type="button"
                                        onclick="togglePassword('password', 'eye-open-1', 'eye-closed-1')"
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-teal-600 transition-colors">
                                    <svg id="eye-open-1" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg id="eye-closed-1" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                            @error('password') <span class="text-red-500 text-sm mt-1 block">{{ $message }}</span> @enderror
                        </div>

                        <!-- Konfirmasi Password -->
                        <div>
                            <label class="{{ $labelClass }}">Konfirmasi Password</label>
                            <div class="relative group">
                                <span class="{{ $iconWrap }}">
                                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                                </span>
                                <input type="password"
                                       id="password_confirmation"
                                       name="password_confirmation"
                                       placeholder="Ulangi password"
                                       class="{{ $inputClass }} !pr-12">
                                <button type="button"
                                        onclick="togglePassword('password_confirmation', 'eye-open-2', 'eye-closed-2')"
                                        class="absolute inset-y-0 right-0 pr-4 flex items-center text-gray-400 hover:text-teal-600 transition-colors">
                                    <svg id="eye-open-2" class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z"></path>
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z"></path>
                                    </svg>
                                    <svg id="eye-closed-2" class="w-5 h-5 hidden" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21"></path>
                                    </svg>
                                </button>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Tombol Aksi -->
                <div class="flex flex-col-reverse sm:flex-row sm:justify-end gap-3 border-t border-gray-100 pt-6">
                    <a href="{{ route('admin.kelolaakun.index') }}"
                       class="px-6 py-3 border border-gray-200 rounded-xl text-gray-600 font-medium text-sm text-center hover:bg-gray-50 hover:border-gray-300 active:scale-95 transition-all">
                        Batal
                    </a>
                    <button type="submit" :disabled="saving"
                            class="btn-shine inline-flex items-center justify-center gap-2 px-7 py-3 bg-gradient-to-r from-teal-500 to-blue-600 text-white rounded-xl font-semibold text-sm shadow-lg shadow-teal-500/25 hover:shadow-xl hover:shadow-teal-500/30 hover:-translate-y-0.5 active:translate-y-0 active:scale-95 disabled:opacity-70 disabled:pointer-events-none transition-all duration-200">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7"/></svg>
                        {{ $isEdit ? 'Update Akun' : 'Simpan Akun' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- ===== OVERLAY ANIMASI SIMPAN ===== -->
        <template x-teleport="body">
            <div x-show="saving" x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0"
                 x-transition:enter-end="opacity-100"
                 class="fixed inset-0 z-[100] flex items-center justify-center bg-gray-900/50 backdrop-blur-sm px-4">

                <div class="relative w-full max-w-sm bg-white rounded-3xl shadow-2xl p-8 text-center"
                     x-show="saving"
                     x-transition:enter="transition ease-out duration-400"
                     x-transition:enter-start="opacity-0 scale-90 translate-y-4"
                     x-transition:enter-end="opacity-100 scale-100 translate-y-0">

                    <div class="relative mx-auto w-28 h-28 mb-5">
                        <!-- Ring loading -->
                        <svg x-show="phase === 'loading'" class="absolute inset-0 w-full h-full ring-spin" viewBox="0 0 100 100">
                            <circle cx="50" cy="50" r="40" fill="none" stroke="#e5e7eb" stroke-width="8"/>
                            <circle class="ring-dash" cx="50" cy="50" r="40" fill="none" stroke="url(#gradLoad)" stroke-width="8" stroke-linecap="round"/>
                            <defs>
                                <linearGradient id="gradLoad" x1="0" y1="0" x2="1" y2="1">
                                    <stop offset="0" stop-color="#14b8a6"/><stop offset="1" stop-color="#2563eb"/>
                                </linearGradient>
                            </defs>
                        </svg>

                        <!-- Centang sukses -->
                        <div x-show="phase === 'success'" x-cloak class="absolute inset-0 pop-in">
                            <svg class="w-full h-full" viewBox="0 0 100 100">
                                <circle class="draw-circle" cx="50" cy="50" r="30" fill="none" stroke="#10b981" stroke-width="6" stroke-linecap="round" transform="rotate(-90 50 50)"/>
                                <path class="draw-check" d="M36 51 L46 61 L65 40" fill="none" stroke="#10b981" stroke-width="6" stroke-linecap="round" stroke-linejoin="round"/>
                            </svg>
                            <template x-if="phase === 'success'">
                                <div>
                                    <span class="spark bg-teal-400"    style="--x:-70px;--y:-50px"></span>
                                    <span class="spark bg-blue-400"    style="--x:70px;--y:-55px"></span>
                                    <span class="spark bg-emerald-400" style="--x:-60px;--y:55px"></span>
                                    <span class="spark bg-amber-400"   style="--x:65px;--y:50px"></span>
                                    <span class="spark bg-violet-400"  style="--x:0px;--y:-80px"></span>
                                    <span class="spark bg-pink-400"    style="--x:0px;--y:80px"></span>
                                </div>
                            </template>
                        </div>
                    </div>

                    <h4 class="text-lg font-bold text-gray-800" x-text="phase === 'loading' ? '{{ $isEdit ? 'Memperbarui akun...' : 'Menyimpan akun...' }}' : 'Berhasil dikirim!'"></h4>
                    <p class="text-sm text-gray-500 mt-1" x-text="phase === 'loading' ? 'Mohon tunggu sebentar...' : 'Memproses data...'"></p>

                    <div class="mt-5 h-1.5 w-full bg-gray-100 rounded-full overflow-hidden">
                        <div class="progress-fill h-full rounded-full bg-gradient-to-r from-teal-400 to-blue-500"></div>
                    </div>
                </div>
            </div>
        </template>
    </div>
</div>
</div>


<script>
    // ===== Toggle Password Visibility =====
    function togglePassword(inputId, eyeOpenId, eyeClosedId) {
        const input = document.getElementById(inputId);
        const eyeOpen = document.getElementById(eyeOpenId);
        const eyeClosed = document.getElementById(eyeClosedId);

        if (input.type === 'password') {
            input.type = 'text';
            eyeOpen.classList.add('hidden');
            eyeClosed.classList.remove('hidden');
        } else {
            input.type = 'password';
            eyeOpen.classList.remove('hidden');
            eyeClosed.classList.add('hidden');
        }
    }

    // ===== Bidang Manager (Dropdown + Manual Input) =====
    function formAkun(initialBidang = '') {
        // Daftar bidang — HURUF BESAR, sinkron dengan <option value>
        const listBidang = [
            'KEPALA BADAN',
            'SEKRETARIAT',
            'BIDANG PEREKONOMIAN DAN SUMBER DAYA ALAM',
            'BIDANG INFRASTRUKTUR DAN KEWILAYAHAN',
            'BIDANG PEMERINTAHAN DAN PEMBANGUNAN MANUSIA',
            'BIDANG PERENCANAAN PENGENDALIAN DAN EVALUASI',
            'BIDANG PENELITIAN DAN PENGEMBANGAN',
            'IT',
        ];

        const isInList = listBidang.includes(initialBidang);

        return {
            selected: isInList ? initialBidang : (initialBidang ? '__lainnya__' : ''),
            customBidang: isInList ? '' : (initialBidang || ''),

            get isLainnya() {
                return this.selected === '__lainnya__';
            },

            get finalBidang() {
                return this.isLainnya ? this.customBidang : this.selected;
            },

            handleChange() {
                if (!this.isLainnya) {
                    this.customBidang = '';
                }
            },

            // ===== Hanya untuk animasi simpan (tidak mengubah data/validasi form) =====
            saving: false,
            phase: 'loading',

            playSaveAnimation() {
                if (this.saving) return;
                this.phase = 'loading';
                this.saving = true;

                // loading -> centang -> form dikirim apa adanya ke controller
                setTimeout(() => { this.phase = 'success'; }, 800);
                setTimeout(() => { this.$refs.form.submit(); }, 1400);
            },

            init() {
                // Kalau user kembali dengan tombol Back, reset overlay
                window.addEventListener('pageshow', (e) => {
                    if (e.persisted) { this.saving = false; this.phase = 'loading'; }
                });
            },
        };
    }
</script>
@endsection
