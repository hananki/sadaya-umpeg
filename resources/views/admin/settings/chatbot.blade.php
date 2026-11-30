{{-- ============================================================ --}}
{{-- RIWAYAT PERCAKAPAN CHATBOT (Tepat di atas Template Chatbot)  --}}
{{-- ============================================================ --}}
@php
    $initialChatCount = $chatHistoryCount ?? \App\Models\ChatHistory::count();
    $initialChatAccounts = $chatHistoryAccounts ?? \App\Models\ChatHistory::whereNotNull('user_id')->distinct('user_id')->count('user_id');
@endphp

<style>
    [x-cloak] { display: none !important; }

    /* ===== Badge counter ===== */
    @keyframes chdPop {
        0%   { transform: scale(1);    background-color: #f3f4f6; color: #4b5563; }
        35%  { transform: scale(1.18); background-color: #d1fae5; color: #047857; }
        100% { transform: scale(1);    background-color: #f3f4f6; color: #4b5563; }
    }
    .chd-pop { animation: chdPop .7s ease-out; }

    /* ===== Card shake saat gagal ===== */
    @keyframes chdShake {
        0%, 100% { transform: translateX(0); }
        15%, 55% { transform: translateX(-8px); }
        35%, 75% { transform: translateX(8px); }
    }
    .chd-shake { animation: chdShake .5s ease-in-out; }

    /* ===== Gelembung chat tersedot ke tong sampah ===== */
    .chd-stage {
        position: relative;
        width: 230px;
        display: flex;
        flex-direction: column;
        align-items: center;
        gap: 14px;
    }
    .chd-bubbles {
        width: 100%;
        display: flex;
        flex-direction: column;
        gap: 8px;
    }
    .chd-bubble {
        height: 28px;
        border-radius: 14px;
        animation: chdSuck 2s cubic-bezier(.55, .05, .67, .19) infinite;
        will-change: transform, opacity;
    }
    .chd-bubble.me   { align-self: flex-end;   background: #6366f1; border-bottom-right-radius: 4px; }
    .chd-bubble.bot  { align-self: flex-start; background: #e5e7eb; border-bottom-left-radius: 4px; }
    .chd-bubble:nth-child(1) { width: 62%; --dx: -30px; --dy: 170px; --rot: -14deg; animation-delay: 0s; }
    .chd-bubble:nth-child(2) { width: 78%; --dx:  34px; --dy: 134px; --rot:  12deg; animation-delay: .22s; }
    .chd-bubble:nth-child(3) { width: 54%; --dx: -26px; --dy:  98px; --rot: -10deg; animation-delay: .44s; }
    .chd-bubble:nth-child(4) { width: 70%; --dx:  28px; --dy:  62px; --rot:   9deg; animation-delay: .66s; }

    @keyframes chdSuck {
        0%, 12% { opacity: 1; transform: translate(0, 0) scale(1) rotate(0); }
        70%     { opacity: .85; transform: translate(var(--dx), var(--dy)) scale(.3) rotate(var(--rot)); }
        80%, 100% { opacity: 0; transform: translate(calc(var(--dx) * .2), calc(var(--dy) + 12px)) scale(0) rotate(var(--rot)); }
    }

    /* Tong sampah */
    .chd-trash { width: 60px; height: 60px; color: #dc2626; animation: chdTrashBump 2s ease-in-out infinite; }
    .chd-lid {
        transform-box: fill-box;
        transform-origin: 0% 100%;
        animation: chdLid 2s ease-in-out infinite;
    }
    @keyframes chdLid {
        0%, 8%    { transform: rotate(0); }
        20%, 80%  { transform: rotate(-26deg); }
        95%, 100% { transform: rotate(0); }
    }
    @keyframes chdTrashBump {
        0%, 100% { transform: scale(1); }
        50%      { transform: scale(1.08); }
    }

    /* Titik-titik loading */
    .chd-dots span { display: inline-block; animation: chdDot 1.2s infinite; }
    .chd-dots span:nth-child(2) { animation-delay: .2s; }
    .chd-dots span:nth-child(3) { animation-delay: .4s; }
    @keyframes chdDot {
        0%, 60%, 100% { opacity: .2; transform: translateY(0); }
        30%           { opacity: 1;  transform: translateY(-3px); }
    }

    /* Progress bar tak tentu */
    .chd-progress {
        position: relative; width: 180px; height: 4px;
        border-radius: 999px; background: #fee2e2; overflow: hidden;
    }
    .chd-progress::after {
        content: ''; position: absolute; inset: 0 auto 0 0; width: 40%;
        border-radius: 999px; background: #dc2626;
        animation: chdBar 1.3s ease-in-out infinite;
    }
    @keyframes chdBar {
        0%   { transform: translateX(-100%); }
        100% { transform: translateX(260%); }
    }

    /* ===== Centang sukses ===== */
    .chd-success { animation: chdSuccessPop .5s cubic-bezier(.34, 1.56, .64, 1); }
    @keyframes chdSuccessPop {
        from { transform: scale(.5); opacity: 0; }
        to   { transform: scale(1);  opacity: 1; }
    }
    .chd-check-circle {
        stroke: #10b981; stroke-width: 3; stroke-linecap: round;
        stroke-dasharray: 152; stroke-dashoffset: 152;
        animation: chdDraw .6s ease-out forwards;
        transform-origin: center; transform: rotate(-90deg);
    }
    .chd-check-mark {
        stroke: #10b981; stroke-width: 4; stroke-linecap: round; stroke-linejoin: round;
        stroke-dasharray: 40; stroke-dashoffset: 40;
        animation: chdDraw .4s .5s ease-out forwards;
    }
    @keyframes chdDraw { to { stroke-dashoffset: 0; } }

    /* Cincin gelombang di belakang centang */
    .chd-ring {
        position: absolute; inset: 0; border-radius: 999px;
        border: 2px solid #34d399; opacity: 0;
        animation: chdRing 1.2s .45s ease-out forwards;
    }
    @keyframes chdRing {
        0%   { transform: scale(.8); opacity: .8; }
        100% { transform: scale(1.9); opacity: 0; }
    }

    /* Hormati pengaturan "kurangi gerakan" */
    @media (prefers-reduced-motion: reduce) {
        .chd-bubble, .chd-trash, .chd-lid, .chd-dots span, .chd-progress::after,
        .chd-ring, .chd-pop, .chd-shake, .chd-success { animation: none !important; }
        .chd-check-circle, .chd-check-mark { animation: none !important; stroke-dashoffset: 0; }
    }
</style>

<script>
    function chatHistoryPanel() {
        const sleep = ms => new Promise(r => setTimeout(r, ms));

        return {
            totalChat: 0,
            totalAkun: 0,
            shownChat: 0,   // angka yang tampil (dianimasikan)
            shownAkun: 0,
            loading: false,
            phase: 'idle',  // idle | deleting | done
            resultMessage: '',
            pop: false,
            shake: false,
            url: '',

            init() {
                const d = this.$el.dataset;
                this.url = d.clearUrl;
                this.totalChat = this.shownChat = parseInt(d.total, 10) || 0;
                this.totalAkun = this.shownAkun = parseInt(d.accounts, 10) || 0;
            },

            // Hitung mundur angka dengan easing
            tween(key, from, to, duration = 900) {
                const start = performance.now();
                const step = now => {
                    const p = Math.min((now - start) / duration, 1);
                    const eased = 1 - Math.pow(1 - p, 3);
                    this[key] = Math.round(from + (to - from) * eased);
                    if (p < 1) requestAnimationFrame(step);
                };
                requestAnimationFrame(step);
            },

            async notify(type, title, text) {
                if (window.Swal) {
                    return Swal.fire({ icon: type, title, text });
                }
                alert(text || title);
            },

            async clearChat(mode) {
                const isAll = mode === 'all';
                const title = isAll ? 'Hapus Semua Riwayat Chat?' : 'Hapus Riwayat > 30 Hari?';
                const text = isAll
                    ? 'Seluruh riwayat percakapan chatbot dari SEMUA akun akan dihapus permanen.'
                    : 'Hanya riwayat percakapan yang berusia lebih dari 30 hari dari semua akun yang akan dihapus.';

                let confirmed = false;
                if (window.Swal) {
                    const res = await Swal.fire({
                        icon: 'warning',
                        title,
                        text,
                        showCancelButton: true,
                        confirmButtonColor: isAll ? '#dc2626' : '#4f46e5',
                        cancelButtonColor: '#6b7280',
                        confirmButtonText: 'Ya, Hapus',
                        cancelButtonText: 'Batal'
                    });
                    confirmed = res.isConfirmed;
                } else {
                    confirmed = confirm(title + '\n' + text);
                }
                if (!confirmed) return;

                this.loading = true;
                this.phase = 'deleting';

                try {
                    // Animasi minimal 1,8 detik supaya terlihat walau server cepat
                    const [response] = await Promise.all([
                        fetch(this.url, {
                            method: 'DELETE',
                            headers: {
                                'Content-Type': 'application/json',
                                'Accept': 'application/json',
                                'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]').content
                            },
                            body: JSON.stringify({ mode })
                        }),
                        sleep(1800)
                    ]);
                    const data = await response.json();

                    if (!data.success) throw new Error(data.message || 'failed');

                    const newChat = data.remaining ?? 0;
                    const newAkun = data.remaining_accounts ?? 0;

                    this.resultMessage = data.message || 'Riwayat chat berhasil dihapus.';
                    this.phase = 'done';

                    // Angka di badge menghitung mundur
                    this.tween('shownChat', this.totalChat, newChat);
                    this.tween('shownAkun', this.totalAkun, newAkun);
                    this.totalChat = newChat;
                    this.totalAkun = newAkun;

                    this.pop = false;
                    this.$nextTick(() => { this.pop = true; setTimeout(() => this.pop = false, 800); });

                    await sleep(2300);
                    this.phase = 'idle';
                } catch (e) {
                    this.phase = 'idle';
                    this.shake = true;
                    setTimeout(() => this.shake = false, 600);
                    this.notify('error', 'Gagal', 'Terjadi kesalahan saat menghapus riwayat chat.');
                } finally {
                    this.loading = false;
                }
            }
        };
    }
</script>

<div class="relative mb-6 overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm"
     :class="shake ? 'chd-shake' : ''"
     x-data="chatHistoryPanel()"
     data-clear-url="{{ route('admin.settings.chatbot-history.clear') }}"
     data-total="{{ $initialChatCount }}"
     data-accounts="{{ $initialChatAccounts }}">

    {{-- ===== OVERLAY ANIMASI HAPUS ===== --}}
    <div x-show="phase !== 'idle'" x-cloak
         x-transition:enter="transition ease-out duration-300"
         x-transition:enter-start="opacity-0"
         x-transition:enter-end="opacity-100"
         x-transition:leave="transition ease-in duration-400"
         x-transition:leave-start="opacity-100"
         x-transition:leave-end="opacity-0"
         class="absolute inset-0 z-10 flex flex-col items-center justify-center bg-white/95 px-4 backdrop-blur-sm">

        {{-- State: sedang menghapus --}}
        <div x-show="phase === 'deleting'" x-cloak class="flex flex-col items-center gap-4 py-6">
            <div class="chd-stage">
                <div class="chd-bubbles">
                    <div class="chd-bubble me"></div>
                    <div class="chd-bubble bot"></div>
                    <div class="chd-bubble me"></div>
                    <div class="chd-bubble bot"></div>
                </div>

                <svg class="chd-trash" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round">
                    <g class="chd-lid">
                        <path d="M4 7h16"/>
                        <path d="M9 7V4a1 1 0 011-1h4a1 1 0 011 1v3"/>
                    </g>
                    <path d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7"/>
                    <path d="M10 11v6M14 11v6"/>
                </svg>
            </div>

            <div class="text-center">
                <p class="text-sm font-semibold text-gray-800">
                    Menghapus riwayat chat<span class="chd-dots"><span>.</span><span>.</span><span>.</span></span>
                </p>
                <p class="mt-0.5 text-xs text-gray-500">Mohon tunggu sebentar</p>
            </div>
            <div class="chd-progress"></div>
        </div>

        {{-- State: berhasil --}}
        <div x-show="phase === 'done'" x-cloak class="flex flex-col items-center gap-3 py-6 text-center">
            <div class="chd-success relative h-16 w-16">
                <span class="chd-ring"></span>
                <svg viewBox="0 0 52 52" class="relative h-16 w-16">
                    <circle class="chd-check-circle" cx="26" cy="26" r="24" fill="none"/>
                    <path class="chd-check-mark" fill="none" d="M14 27l8 8 16-17"/>
                </svg>
            </div>
            <div>
                <p class="text-base font-semibold text-gray-900">Berhasil dihapus</p>
                <p class="mt-0.5 max-w-xs text-sm text-gray-500" x-text="resultMessage"></p>
            </div>
        </div>
    </div>

    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:px-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Riwayat Percakapan Chatbot</h2>
            <p class="mt-0.5 text-sm text-gray-500">
                Otomatis dibersihkan per akun (maks. 100 pesan terakhir) dan dihapus otomatis untuk semua akun jika berusia > 30 hari.
            </p>
        </div>
        <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium tabular-nums text-gray-600"
              :class="pop ? 'chd-pop' : ''"
              x-text="shownChat + ' pesan (' + shownAkun + ' akun)'">
            {{ $initialChatCount }} pesan ({{ $initialChatAccounts }} akun)
        </span>
    </div>

    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4 p-5 sm:px-6">
        <p class="text-xs text-gray-500">
            Gunakan tombol di samping untuk membersihkan log percakapan seluruh pengguna di database secara manual.
        </p>

        <div class="flex flex-wrap items-center gap-2.5 shrink-0">
            <button type="button"
                    @click="clearChat('old')"
                    :disabled="loading || totalChat === 0"
                    class="rounded-xl border border-gray-300 bg-white px-4 py-2.5 text-xs sm:text-sm font-medium text-gray-700 transition hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-50">
                Bersihkan > 30 Hari
            </button>
            <button type="button"
                    @click="clearChat('all')"
                    :disabled="loading || totalChat === 0"
                    class="inline-flex items-center justify-center gap-2 rounded-xl bg-red-600 px-4 py-2.5 text-xs sm:text-sm font-semibold text-white shadow-sm transition hover:bg-red-700 active:scale-95 disabled:cursor-not-allowed disabled:opacity-50">
                <svg x-show="loading" x-cloak class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24">
                    <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                    <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path>
                </svg>
                <span x-show="!loading">Hapus Semua Riwayat</span>
                <span x-show="loading" x-cloak>Menghapus...</span>
            </button>
        </div>
    </div>
</div>

{{-- ============================================================ --}}
{{-- TEMPLATE CHATBOT                                             --}}
{{-- ============================================================ --}}
<div class="rounded-xl border border-gray-200 bg-white shadow-sm">
    <div class="flex flex-wrap items-start justify-between gap-3 border-b border-gray-100 px-5 py-4 sm:px-6">
        <div>
            <h2 class="text-lg font-semibold text-gray-900">Template Chatbot</h2>
            <p class="mt-0.5 text-sm text-gray-500">Jawaban otomatis yang diprioritaskan sebelum AI.</p>
        </div>
        <span class="rounded-md bg-gray-100 px-2.5 py-1 text-xs font-medium text-gray-600">
            {{ count($templates) }} template aktif
        </span>
    </div>

    <div class="space-y-6 p-5 sm:p-6">

        <div class="rounded-lg border border-indigo-100 bg-indigo-50/60 px-4 py-3 text-sm text-indigo-900">
            <p class="font-medium">Cara kerja jawaban chatbot</p>
            <ol class="mt-1.5 list-decimal space-y-0.5 pl-5 text-indigo-800/90">
                <li>Jika pesan pengguna mengandung salah satu kata kunci, chatbot memakai jawaban template (tanpa token AI).</li>
                <li>Jika tidak ada yang cocok, pertanyaan diteruskan ke AI dengan template sebagai bahan rujukan.</li>
            </ol>
        </div>

        {{-- Form tambah/edit --}}
        <form id="form-template"
              action="{{ route('admin.settings.chatbot.store') }}"
              method="POST"
              class="rounded-xl border border-dashed border-gray-300 bg-gray-50/60 p-5">
            @csrf
            <input type="hidden" name="_method" id="method-field" value="PUT" disabled>

            <div class="mb-5 flex items-center justify-between gap-3">
                <h3 id="form-title" class="text-base font-semibold text-gray-900">Tambah Template Baru</h3>
                <span id="form-badge" class="hidden rounded-md bg-amber-100 px-2 py-0.5 text-xs font-medium text-amber-800">Mode edit</span>
            </div>

            <div class="space-y-5">
                <div>
                    <label for="input-label" class="mb-1.5 block text-sm font-medium text-gray-700">Label menu dan tombol cepat</label>
                    <input type="text" id="input-label" name="label" value="{{ old('label') }}" required
                           placeholder="Contoh: Cara Booking Aula"
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                </div>

                <div>
                    <label for="input-keywords" class="mb-1.5 block text-sm font-medium text-gray-700">Kata kunci pemicu</label>
                    <input type="text" id="input-keywords" name="keywords" value="{{ old('keywords') }}"
                           placeholder="booking, sewa, pesan aula, cara booking"
                           class="w-full rounded-lg border-gray-300 shadow-sm focus:border-indigo-500 focus:ring-indigo-500">
                    <p class="mt-1.5 text-xs text-gray-500">Pisahkan dengan koma. Chatbot membalas otomatis jika pesan pengguna mengandung salah satu kata kunci.</p>
                    <div id="keywords-preview" class="mt-2 flex flex-wrap gap-1.5"></div>
                </div>

                <div>
                    <label for="input-reply" class="mb-1.5 block text-sm font-medium text-gray-700">Jawaban standar</label>
                    <textarea id="input-reply" name="reply" rows="6" required
                              placeholder="Tulis jawaban lengkap di sini..."
                              class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500">{{ old('reply') }}</textarea>
                    <p class="mt-1.5 text-xs text-gray-500">Ditampilkan apa adanya di chat. Baris baru dipertahankan, format markdown tidak dirender.</p>
                </div>
            </div>

            <div class="mt-6 flex flex-col sm:flex-row sm:items-center gap-3">
                <button type="submit" id="btn-submit"
                        class="w-full sm:w-auto rounded-xl bg-indigo-600 px-6 py-3 text-sm font-semibold text-white shadow-sm transition hover:bg-indigo-700">
                    Simpan Template
                </button>
                <button type="button" id="btn-cancel-edit"
                        class="hidden w-full sm:w-auto rounded-xl border border-gray-300 bg-white px-4 py-3 text-sm font-medium text-gray-700 transition hover:bg-gray-50">
                    Batal Edit
                </button>
            </div>
        </form>

        {{-- Daftar template --}}
        <div>
            <div class="mb-3 flex flex-wrap items-center justify-between gap-3">
                <h3 class="text-sm font-semibold uppercase tracking-wider text-gray-500">Daftar Template Aktif</h3>
                @if(count($templates) > 0)
                    <input type="search" id="template-filter" placeholder="Cari label atau kata kunci..."
                           class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500 sm:w-64">
                @endif
            </div>

            <div class="space-y-3" id="template-list">
                @forelse($templates as $t)
                    @php $kws = $keywordsOf($t); @endphp
                    <article data-template-id="{{ $t->id }}"
                             data-search="{{ mb_strtolower($t->label . ' ' . implode(' ', $kws)) }}"
                             class="template-item rounded-xl border border-gray-200 bg-white p-4 transition hover:border-indigo-200 sm:p-5">
                        <div class="flex flex-col sm:flex-row sm:items-start justify-between gap-3">
                            <div class="min-w-0">
                                <h4 class="font-semibold text-gray-900 line-clamp-2 sm:truncate">{{ $t->label }}</h4>
                                <div class="mt-2 flex flex-wrap gap-1.5">
                                    @forelse($kws as $kw)
                                        <span class="inline-flex items-center rounded-full border border-gray-200 bg-gray-100 px-2.5 py-1 text-[11px] font-medium text-gray-600">{{ $kw }}</span>
                                    @empty
                                        <span class="text-xs text-gray-400">Tanpa kata kunci, hanya muncul lewat tombol menu.</span>
                                    @endforelse
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0 -ml-1 sm:ml-0">
                                <button type="button" data-edit="{{ $t->id }}"
                                        class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-blue-600 transition hover:bg-blue-50">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                    Edit
                                </button>
                                <form action="{{ route('admin.settings.chatbot.destroy', $t) }}" method="POST"
                                      onsubmit="return confirm('Hapus template ini?')">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="inline-flex items-center gap-1.5 rounded-lg px-3 py-2 text-sm font-medium text-red-600 transition hover:bg-red-50">
                                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                        Hapus
                                    </button>
                                </form>
                            </div>
                        </div>

                        <p class="mt-3 whitespace-pre-line break-words rounded-lg bg-gray-50 px-3 py-2.5 text-sm leading-relaxed text-gray-600">{{ $t->reply }}</p>
                    </article>
                @empty
                    <div class="rounded-xl border border-dashed border-gray-200 bg-gray-50 py-10 text-center text-sm text-gray-400">
                        Belum ada template custom. Tambahkan lewat form di atas.
                    </div>
                @endforelse

                <div id="filter-empty" class="hidden rounded-xl border border-dashed border-gray-200 bg-gray-50 py-8 text-center text-sm text-gray-400">
                    Tidak ada template yang cocok dengan pencarian.
                </div>
            </div>
        </div>
    </div>
</div>
