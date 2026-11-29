<div class="space-y-6" x-data="{ showGuide: false, guideTab: 'setup', copiedUri: false, testing: false, testResult: null }" @pageshow.window="testing = false">
    
    {{-- Card Utama --}}
    <div class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        {{-- Header --}}
        <div class="border-b border-gray-100 px-4 py-4 sm:px-6">
            <div class="flex flex-col sm:flex-row sm:items-center sm:justify-between gap-3">
                <div>
                    <h2 class="text-base sm:text-lg font-semibold text-gray-900 flex items-center gap-2">
                        <span class="flex h-8 w-8 items-center justify-center rounded-lg bg-indigo-50 text-indigo-600 shrink-0">
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                        </span>
                        Integrasi Google Drive
                    </h2>
                    <p class="mt-1 text-xs sm:text-sm text-gray-500">Cadangkan file surat ke Google Drive secara otomatis menggunakan kuota akun Google Anda.</p>
                </div>
                <button type="button" @click="showGuide = true" class="self-start sm:self-auto inline-flex items-center gap-1.5 px-3.5 py-2 rounded-lg bg-indigo-50 hover:bg-indigo-100 text-xs font-bold text-indigo-700 border border-indigo-200 transition-colors">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 6.253v13m0-13C10.832 5.477 9.246 5 7.5 5S4.168 5.477 3 6.253v13C4.168 18.477 5.754 18 7.5 18s3.332.477 4.5 1.253m0-13C13.168 5.477 14.754 5 16.5 5c1.747 0 3.332.477 4.5 1.253v13C19.832 18.477 18.247 18 16.5 18c-1.746 0-3.332.477-4.5 1.253"/></svg>
                    Panduan Lengkap & Serah Terima
                </button>
            </div>
        </div>

        {{-- Info Box Preview Status --}}
        <div class="border-b px-4 py-4 sm:px-6 {{ $isConnected ? 'bg-emerald-50 border-emerald-100' : 'bg-amber-50 border-amber-100' }}">
            <div class="flex items-start gap-3">
                <div class="flex-shrink-0 mt-0.5">
                    @if($isConnected)
                        {{-- Ikon Centang Hijau --}}
                        <div class="h-8 w-8 rounded-full bg-emerald-100 flex items-center justify-center">
                            <svg class="h-5 w-5 text-emerald-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                        </div>
                    @else
                        {{-- Ikon Peringatan Kuning --}}
                        <div class="h-8 w-8 rounded-full bg-amber-100 flex items-center justify-center">
                            <svg class="h-5 w-5 text-amber-600" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z"/></svg>
                        </div>
                    @endif
                </div>
                <div class="flex-1">
                    @if($isConnected)
                        <h3 class="text-sm font-bold text-emerald-800">Akun Google Drive Terhubung</h3>
                        <p class="text-xs text-emerald-700 mt-1 mb-2">File backup akan diunggah otomatis menggunakan penyimpanan Google Drive milik akun di bawah ini:</p>
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <code class="bg-white px-2.5 py-1 rounded border border-emerald-200 font-mono text-xs text-emerald-900 shadow-sm">{{ $connectedEmail ?? $serviceEmail }}</code>
                            <a href="{{ route('admin.settings.drive.connect') }}" class="inline-flex items-center gap-1.5 px-3 py-1.5 rounded-lg bg-white border border-emerald-300 text-xs font-semibold text-emerald-800 hover:bg-emerald-100 transition-colors shadow-sm">
                                <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 4v5h.582m15.356 2A8.001 8.001 0 004.582 9m0 0H9m11 11v-5h-.581m0 0a8.003 8.003 0 01-15.357-2m15.357 2H15"/></svg>
                                Ganti Akun Google
                            </a>
                        </div>
                    @elseif($hasCreds)
                        <h3 class="text-sm font-bold text-amber-800">Menunggu Otorisasi Akun Google</h3>
                        <p class="text-xs text-amber-700 mt-1 mb-3">File <code>client_secret.json</code> sudah tersimpan. Klik tombol di bawah untuk login dan memilih akun Google Drive tujuan.</p>
                        <a href="{{ route('admin.settings.drive.connect') }}" class="inline-flex items-center gap-2 px-4 py-2 rounded-lg bg-indigo-600 hover:bg-indigo-700 text-xs font-bold text-white shadow-sm transition-colors">
                            <svg class="w-4 h-4" viewBox="0 0 24 24" fill="currentColor"><path d="M12.545,10.239v3.821h5.445c-0.712,2.315-2.647,3.972-5.445,3.972c-3.332,0-6.033-2.701-6.033-6.032s2.701-6.032,6.033-6.032c1.498,0,2.866,0.549,3.921,1.453l2.814-2.814C17.503,2.988,15.139,2,12.545,2C7.021,2,2.543,6.477,2.543,12s4.478,10,10.002,10c8.396,0,10.249-7.85,9.426-11.748L12.545,10.239z"/></svg>
                            Hubungkan Akun Google
                        </a>
                    @else
                        <h3 class="text-sm font-bold text-amber-800">Belum Ada Kredensial OAuth</h3>
                        <p class="text-xs text-amber-700 mt-1">Anda belum mengunggah file <code>client_secret.json</code> (OAuth 2.0 Client ID). Klik <b>Panduan Setup OAuth</b> di bawah untuk langkah-langkahnya.</p>
                    @endif
                </div>
            </div>
        </div>

        {{-- Form Pengaturan Drive --}}
        <form method="POST" action="{{ route('admin.settings.drive.update') }}" enctype="multipart/form-data">
            @csrf
            
            <div class="px-4 py-5 sm:px-6 space-y-6">
                {{-- Input Credentials --}}
                <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                    <div class="flex items-center justify-between mb-2">
                        <label class="block text-sm font-bold text-gray-800">1. File client_secret.json (OAuth 2.0 Client ID)</label>
                        {{-- Tombol Panduan --}}
                        <button type="button" @click="showGuide = true; guideTab = 'setup'" class="inline-flex items-center gap-1 text-xs font-semibold text-indigo-600 hover:text-indigo-800 transition-colors">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                            Panduan Setup OAuth
                        </button>
                    </div>
                    <input type="file" name="credentials" class="block w-full text-sm text-gray-500 file:mr-4 file:py-2.5 file:px-4 file:rounded-lg file:border-0 file:text-sm file:font-semibold file:bg-indigo-100 file:text-indigo-700 hover:file:bg-indigo-200 border border-gray-300 rounded-lg cursor-pointer focus:outline-none focus:ring-2 focus:ring-indigo-100" accept=".json">
                    <p class="mt-2 text-xs text-gray-500">Biarkan kosong jika tidak ingin mengganti konfigurasi OAuth Client ID. Untuk mengganti email Gmail saja, cukup klik tombol <b>Ganti Akun Google</b> di atas.</p>
                </div>

                {{-- Input Link Folder --}}
                <div>
                    <label class="block text-sm font-bold text-gray-800 mb-2">2. Link Folder Drive (Ganti Folder Tujuan)</label>
                    <input type="text" name="folder_link" class="w-full rounded-lg border border-gray-300 px-3 py-2.5 text-sm focus:border-indigo-400 focus:ring-2 focus:ring-indigo-100 outline-none" value="{{ old('folder_link', $folderLink) }}" placeholder="Contoh: https://drive.google.com/drive/folders/1AbCdEfGh...">
                    @if($folderId)
                        <p class="mt-2 text-xs text-emerald-600 font-semibold flex items-center gap-1">
                            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"/></svg>
                            Folder ID terdeteksi: {{ $folderId }}
                        </p>
                    @endif
                    <p class="mt-1 text-[11px] text-gray-500">Pastikan folder tujuan berada di dalam Google Drive milik akun email yang terhubung di atas (mendukung akun Gmail gratis 15 GB).</p>
                </div>

                {{-- Toggle Aktif --}}
                <div class="flex items-center bg-gray-50 rounded-lg p-4 border border-gray-100">
                    <input type="checkbox" name="drive_active" value="1" id="driveActive" {{ $driveActive ? 'checked' : '' }} class="h-5 w-5 text-indigo-600 focus:ring-indigo-500 border-gray-300 rounded cursor-pointer">
                    <label for="driveActive" class="ml-3 block text-sm font-bold text-gray-800 cursor-pointer">
                        Aktifkan Backup ke Google Drive
                    </label>
                </div>
            </div>

            {{-- Tombol Simpan --}}
            <div class="px-4 py-4 sm:px-6 border-t border-gray-100 bg-gray-50 flex justify-end">
                <button type="submit" class="inline-flex justify-center items-center py-2.5 px-6 border border-transparent shadow-sm text-sm font-bold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                    Simpan Pengaturan
                </button>
            </div>
        </form>
    </div>

    {{-- Box Tes Koneksi --}}
    <div id="driveTestSection" class="rounded-xl border border-gray-200 bg-white shadow-sm overflow-hidden">
        <div class="px-4 py-4 sm:px-6">
            <h3 class="text-sm font-bold text-gray-900 flex items-center gap-2">
                <svg class="w-4 h-4 text-gray-500" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 10V3L4 14h7v7l9-11h-7z"/></svg>
                Tes Koneksi Google Drive
            </h3>
            <p class="text-xs text-gray-500 mt-1 mb-4">Klik tombol di bawah untuk mengetes apakah sistem bisa menulis file ke folder Drive yang aktif.</p>
            
            <form id="driveTestForm" method="POST" action="{{ route('admin.settings.drive.test') }}" @submit.prevent="runDriveTest($event.currentTarget)">
                @csrf
                <button type="submit"
                    :disabled="testing"
                    :class="testing ? 'pointer-events-none bg-indigo-50 border-indigo-300 text-indigo-700' : 'bg-white hover:bg-gray-50 text-gray-700 border-gray-300'"
                    class="relative overflow-hidden inline-flex justify-center items-center py-2 px-4 border shadow-sm text-sm font-semibold rounded-lg focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-indigo-500 transition-colors">
                    {{-- Ikon normal --}}
                    <svg x-show="!testing" class="w-4 h-4 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 9l3 3-3 3m5 0h3M5 20h14a2 2 0 002-2V6a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z"/></svg>
                    {{-- Spinner --}}
                    <svg x-show="testing" x-cloak class="w-4 h-4 mr-2 animate-spin" fill="none" viewBox="0 0 24 24" style="display: none;"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-90" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
                    <span x-text="testing ? 'Menguji koneksi...' : 'Tes Koneksi'">Tes Koneksi</span>
                    {{-- Efek kilau berjalan di tombol --}}
                    <span x-show="testing" x-cloak class="drive-shine absolute inset-y-0 w-1/3" style="display: none;"></span>
                </button>
            </form>

            {{-- Notifikasi hasil tes (muncul di tempat tanpa refresh/scroll ke atas) --}}
            <div x-show="testResult && !testing" x-cloak
                 x-transition:enter="transition ease-out duration-250"
                 x-transition:enter-start="opacity-0 -translate-y-1.5"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 :class="testResult?.ok ? 'bg-emerald-50 border-emerald-200 text-emerald-800' : 'bg-red-50 border-red-200 text-red-800'"
                 class="mt-4 rounded-xl border p-3.5 text-xs sm:text-sm flex items-start justify-between gap-3"
                 style="display: none;">
                <div class="flex items-start gap-2.5 min-w-0">
                    <template x-if="testResult?.ok">
                        <svg class="w-5 h-5 text-emerald-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </template>
                    <template x-if="!testResult?.ok">
                        <svg class="w-5 h-5 text-red-600 shrink-0 mt-0.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </template>
                    <div class="min-w-0">
                        <p class="font-bold" x-text="testResult?.ok ? 'Tes Koneksi Berhasil' : 'Tes Koneksi Gagal'"></p>
                        <p class="mt-0.5 break-words text-xs opacity-90" x-text="testResult?.message"></p>
                        <template x-if="testResult?.link">
                            <a :href="testResult.link" target="_blank" rel="noopener" class="inline-flex items-center gap-1 mt-1.5 text-xs font-bold underline hover:opacity-80">
                                Lihat File Uji di Google Drive
                            </a>
                        </template>
                    </div>
                </div>
                <button type="button" @click="testResult = null" class="text-current/60 hover:text-current shrink-0" title="Tutup notifikasi">
                    <svg class="w-4 h-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Panel animasi saat tes berjalan --}}
            <div x-show="testing" x-cloak
                 x-transition:enter="transition ease-out duration-300"
                 x-transition:enter-start="opacity-0 -translate-y-2"
                 x-transition:enter-end="opacity-100 translate-y-0"
                 x-data="{ i: 0, msgs: ['Menyiapkan koneksi aman...', 'Memverifikasi token Google...', 'Mengirim file uji ke folder Drive...', 'Menunggu respons dari Google Drive...'] }"
                 x-init="setInterval(() => i = (i + 1) % msgs.length, 1600)"
                 class="mt-5 rounded-xl border border-indigo-100 bg-gradient-to-br from-indigo-50 via-white to-sky-50 p-4 sm:p-5"
                 style="display: none;">

                <div class="flex items-center justify-between gap-2 sm:gap-4">
                    {{-- Sistem / server --}}
                    <div class="flex flex-col items-center gap-1.5 shrink-0">
                        <div class="drive-float flex h-11 w-11 sm:h-12 sm:w-12 items-center justify-center rounded-xl bg-white border border-indigo-200 shadow-sm text-indigo-600">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M5 12a2 2 0 01-2-2V6a2 2 0 012-2h14a2 2 0 012 2v4a2 2 0 01-2 2M5 12a2 2 0 00-2 2v4a2 2 0 002 2h14a2 2 0 002-2v-4a2 2 0 00-2-2m-2-4h.01M17 16h.01"/></svg>
                        </div>
                        <span class="text-[10px] font-semibold text-gray-500">Sistem</span>
                    </div>

                    {{-- Jalur data bergerak --}}
                    <div class="relative flex-1 h-12 overflow-hidden">
                        <div class="absolute left-0 right-0 top-1/2 -translate-y-1/2 border-t-2 border-dashed border-indigo-200"></div>
                        <span class="drive-packet" style="animation-delay: 0s"></span>
                        <span class="drive-packet" style="animation-delay: .6s"></span>
                        <span class="drive-packet" style="animation-delay: 1.2s"></span>
                        <span class="drive-packet" style="animation-delay: 1.8s"></span>
                    </div>

                    {{-- Google Drive / Cloud --}}
                    <div class="flex flex-col items-center gap-1.5 shrink-0">
                        <div class="relative flex h-11 w-11 sm:h-12 sm:w-12 items-center justify-center">
                            <span class="drive-ring absolute inset-0 rounded-xl bg-indigo-400/40"></span>
                            <span class="drive-ring absolute inset-0 rounded-xl bg-indigo-400/40" style="animation-delay: 1s"></span>
                            <div class="relative flex h-full w-full items-center justify-center rounded-xl bg-indigo-600 shadow-md text-white">
                                <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M3 15a4 4 0 004 4h9a5 5 0 10-.1-9.999 5.002 5.002 0 10-9.78 2.096A4.001 4.001 0 003 15z"/></svg>
                            </div>
                        </div>
                        <span class="text-[10px] font-semibold text-gray-500">Google Drive</span>
                    </div>
                </div>

                {{-- Progress bar berjalan --}}
                <div class="mt-4 h-1.5 w-full overflow-hidden rounded-full bg-indigo-100">
                    <div class="drive-bar h-full w-2/5 rounded-full bg-gradient-to-r from-indigo-500 via-sky-400 to-indigo-500"></div>
                </div>

                {{-- Teks status berganti-ganti --}}
                <div class="mt-3 flex items-center justify-center gap-2 text-xs font-semibold text-indigo-700">
                    <span class="drive-dots flex items-center gap-1">
                        <i></i><i></i><i></i>
                    </span>
                    <span x-text="msgs[i]" :key="i" class="drive-msg">Menyiapkan koneksi aman...</span>
                </div>
            </div>
        </div>
    </div>

    {{-- MODAL POP-UP PANDUAN LENGKAP SETUP & SERAH TERIMA OAUTH --}}
    <div x-show="showGuide" x-cloak class="fixed inset-0 z-50 flex items-center justify-center p-4 bg-black/50 backdrop-blur-sm" style="display: none;">
        <div class="bg-white rounded-2xl shadow-2xl w-full max-w-2xl overflow-hidden transform transition-all" @click.away="showGuide = false">
            
            {{-- Header Modal --}}
            <div class="px-6 py-4 border-b border-gray-100 flex justify-between items-center bg-indigo-50">
                <div>
                    <h3 class="text-base font-bold text-indigo-900 flex items-center gap-2">
                        <svg class="w-5 h-5 text-indigo-600" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                        Panduan Lengkap Integrasi & Serah Terima Google Drive
                    </h3>
                    <p class="text-xs text-indigo-700 mt-0.5">Pilih tab panduan sesuai kebutuhan Anda di bawah ini.</p>
                </div>
                <button @click="showGuide = false" class="text-gray-400 hover:text-gray-600 transition-colors">
                    <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                </button>
            </div>

            {{-- Tab Navigasi Panduan --}}
            <div class="px-6 pt-3 bg-gray-50 border-b border-gray-200 flex flex-wrap gap-2">
                <button type="button" @click="guideTab = 'setup'"
                    :class="guideTab === 'setup' ? 'border-indigo-600 text-indigo-700 bg-white' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="px-3.5 py-2 text-xs font-bold rounded-t-lg border-b-2 transition-colors">
1. Setup Awal (Buat JSON)
                </button>
                <button type="button" @click="guideTab = 'ganti'"
                    :class="guideTab === 'ganti' ? 'border-indigo-600 text-indigo-700 bg-white' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="px-3.5 py-2 text-xs font-bold rounded-t-lg border-b-2 transition-colors">
2. Ganti Email & Folder
                </button>
                <button type="button" @click="guideTab = 'handover'"
                    :class="guideTab === 'handover' ? 'border-indigo-600 text-indigo-700 bg-white' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="px-3.5 py-2 text-xs font-bold rounded-t-lg border-b-2 transition-colors">
3. Serah Terima Kepemilikan
                </button>
                <button type="button" @click="guideTab = 'troubleshoot'"
                    :class="guideTab === 'troubleshoot' ? 'border-indigo-600 text-indigo-700 bg-white' : 'border-transparent text-gray-500 hover:text-gray-700'"
                    class="px-3.5 py-2 text-xs font-bold rounded-t-lg border-b-2 transition-colors">
4. Solusi Error Umum
                </button>
            </div>

            {{-- Isi Panduan --}}
            <div class="p-6 text-sm text-gray-600 space-y-4 max-h-[65vh] overflow-y-auto">
                
                {{-- TAB 1: SETUP AWAL --}}
                <div x-show="guideTab === 'setup'" class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-blue-50 border border-blue-200 text-xs text-blue-800 leading-relaxed">
                        <b>Catatan Penting:</b> Sistem menggunakan metode <b>OAuth 2.0 Client ID</b> (bukan Service Account) agar file surat tersimpan memakai kuota penyimpanan 15 GB milik akun Gmail/Google Workspace yang terhubung.
                    </div>

                    <ol class="list-decimal pl-5 space-y-3 text-xs sm:text-sm leading-relaxed">
                        <li>
                            Buka <a href="https://console.cloud.google.com/" target="_blank" class="text-indigo-600 font-semibold hover:underline">Google Cloud Console</a>, buat project baru (misal: <code>Sistem-Persuratan</code>), lalu aktifkan <b>Google Drive API</b> di menu <i>APIs & Services > Library</i>.
                        </li>
                        <li>
                            Masuk ke menu <b>Google Auth Platform > Branding / OAuth consent screen</b>:
                            <ul class="list-disc pl-5 mt-1 space-y-1 text-xs text-gray-500">
                                <li>Pilih User Type <b>External</b>, isi nama aplikasi & email pengembang, lalu simpan.</li>
                                <li>Buka tab <b>Audience / Test users</b> → klik <b>+ ADD USERS</b> → daftarkan seluruh alamat email Google/Gmail yang akan digunakan sebagai penyimpanan Drive (atau klik <b>Publish App</b> agar semua akun Google bisa login).</li>
                            </ul>
                        </li>
                        <li>
                            Masuk ke menu <b>Clients / Credentials → + CREATE CREDENTIALS → OAuth client ID</b>, lalu pilih Application type: <b>Web application</b>.
                        </li>
                        <li>
                            Pada bagian <b>Authorized redirect URIs</b>, klik <b>+ ADD URI</b> dan tempel persis URL callback sistem Anda di bawah ini:
                            <div class="mt-2 flex items-center gap-2 bg-gray-100 border border-gray-200 rounded-lg p-2">
                                <code id="oauthRedirectUriText" class="flex-1 text-xs font-mono text-gray-800 break-all">{{ route('admin.settings.drive.callback') }}</code>
                                <button type="button"
                                    @click="navigator.clipboard.writeText(document.getElementById('oauthRedirectUriText').innerText.trim()); copiedUri = true; setTimeout(() => copiedUri = false, 2000)"
                                    class="shrink-0 px-2.5 py-1.5 rounded bg-white border border-gray-300 hover:bg-gray-50 text-[11px] font-bold text-gray-700 transition-colors">
                                    <span x-show="!copiedUri">Salin URL</span>
                                    <span x-show="copiedUri" class="text-emerald-600">Tersalin!</span>
                                </button>
                            </div>
                            <p class="mt-1.5 text-[11px] text-amber-700">
- Wajib menggunakan <code>https://</code> saat online/deploy (atau <code>http://localhost/...</code> jika lokal). Domain <code>http://*.test</code> akan ditolak oleh kebijakan keamanan Google.
                            </p>
                        </li>
                        <li>
                            Klik <b>Create</b>, lalu unduh file JSON-nya (bernama <code>client_secret_xxx.json</code>).
                        </li>
                        <li>
                            Unggah file <code>client_secret_xxx.json</code> pada kolom <b>1</b> di halaman ini, tempelkan <b>Link Folder Drive</b> dari akun Google tujuan pada kolom <b>2</b>, centang <b>Aktifkan Backup ke Google Drive</b>, lalu klik <b>Simpan Pengaturan</b>.
                        </li>
                        <li>
                            Klik tombol <b>Hubungkan Akun Google</b> yang muncul di kotak status atas, pilih akun Google tujuan, lalu <b>wajib centang kotak izin akses Google Drive</b> sebelum menekan <i>Lanjutkan / Continue</i>.
                        </li>
                    </ol>
                </div>

                {{-- TAB 2: GANTI EMAIL & FOLDER --}}
                <div x-show="guideTab === 'ganti'" class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-emerald-50 border border-emerald-200 text-xs text-emerald-800 leading-relaxed">
                        <b>Tanpa Bongkar Kode:</b> Setelah file <code>client_secret.json</code> terpasang, admin dapat mengganti akun Google Drive maupun folder penyimpanan kapan saja langsung dari halaman ini.
                    </div>

                    <div class="space-y-3 text-xs sm:text-sm leading-relaxed">
                        <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50">
                            <h4 class="font-bold text-gray-900 mb-1.5">A. Cara Mengganti Folder Tujuan Saja (Email Tetap)</h4>
                            <ol class="list-decimal pl-5 space-y-1.5 text-xs">
                                <li>Buka Google Drive pada akun yang sedang terhubung, buat folder baru (misal: <code>Arsip Surat 2027</code>), lalu salin link folder dari address bar browser.</li>
                                <li>Tempel link tersebut pada input <b>2. Link Folder Drive</b> di halaman ini (biarkan input file JSON kosong).</li>
                                <li>Klik <b>Simpan Pengaturan</b>, lalu klik <b>Tes Koneksi</b> untuk memastikan file masuk ke folder baru.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50">
                            <h4 class="font-bold text-gray-900 mb-1.5">B. Cara Mengganti Akun Email Google Drive</h4>
                            <ol class="list-decimal pl-5 space-y-1.5 text-xs">
                                <li>Pastikan email Google yang baru sudah ditambahkan ke daftar <b>Test users</b> di Google Cloud Console (atau status aplikasi sudah <i>In production</i>).</li>
                                <li>Buat folder tujuan di dalam Google Drive milik akun email baru tersebut, lalu salin link foldernya.</li>
                                <li>Tempel link folder baru pada input <b>2. Link Folder Drive</b> → klik <b>Simpan Pengaturan</b>.</li>
                                <li>Klik tombol <b>Ganti Akun Google</b> di kotak status hijau atas → login dengan akun Google baru → <b>centang kotak izin akses Google Drive</b> → klik <b>Continue</b>.</li>
                                <li>Klik tombol <b>Tes Koneksi</b> untuk verifikasi akhir.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                {{-- TAB 3: SERAH TERIMA KEPEMILIKAN --}}
                <div x-show="guideTab === 'handover'" class="space-y-4">
                    <div class="p-3.5 rounded-xl bg-amber-50 border border-amber-200 text-xs text-amber-900 leading-relaxed">
                        <b>Prosedur Serah Terima Sistem:</b> Jika project Google Cloud Console sebelumnya dibuat menggunakan akun pengembang/mahasiswa PKL, pilih salah satu dari 2 cara berikut agar kepemilikan penuh berpindah ke akun resmi instansi (Bapellitbangda):
                    </div>

                    <div class="space-y-3 text-xs sm:text-sm leading-relaxed">
                        <div class="p-3.5 rounded-xl border border-indigo-200 bg-indigo-50/40">
                            <h4 class="font-bold text-indigo-900 mb-1.5">Opsi 1: Transfer Kepemilikan Project Google Cloud (Direkomendasikan)</h4>
                            <ol class="list-decimal pl-5 space-y-1.5 text-xs text-gray-700">
                                <li>Pemilik lama membuka <b>Google Cloud Console > IAM & Admin > IAM</b> pada project aplikasi ini.</li>
                                <li>Klik <b>+ GRANT ACCESS</b> → masukkan alamat email resmi instansi → pilih Role <b>Basic > Owner</b> → klik <b>Save</b>.</li>
                                <li>Admin instansi membuka email undangan dan menerima akses sebagai <i>Owner</i>.</li>
                                <li>Setelah diterima, akun pemilik lama dapat dihapus dari daftar IAM. File <code>client_secret.json</code> di aplikasi web <b>tidak perlu diganti</b>—cukup klik <b>Ganti Akun Google</b> dan arahkan ke folder Drive instansi.</li>
                            </ol>
                        </div>

                        <div class="p-3.5 rounded-xl border border-gray-200 bg-gray-50">
                            <h4 class="font-bold text-gray-900 mb-1.5">Opsi 2: Buat Project Baru dari Akun Google Instansi</h4>
                            <ol class="list-decimal pl-5 space-y-1.5 text-xs text-gray-700">
                                <li>Admin instansi login ke <a href="https://console.cloud.google.com/" target="_blank" class="text-indigo-600 font-semibold hover:underline">Google Cloud Console</a> menggunakan akun Google kantor.</li>
                                <li>Ikuti langkah pada tab <b>1. Setup Awal (Buat JSON)</b> untuk membuat project baru dan mengunduh file <code>client_secret_xxx.json</code> baru.</li>
                                <li>Unggah file JSON baru tersebut di kolom <b>1</b> halaman ini, masukkan link folder Drive kantor di kolom <b>2</b>, klik <b>Simpan Pengaturan</b>, lalu klik <b>Hubungkan Akun Google</b>.</li>
                            </ol>
                        </div>
                    </div>
                </div>

                {{-- TAB 4: SOLUSI ERROR UMUM --}}
                <div x-show="guideTab === 'troubleshoot'" class="space-y-3 text-xs leading-relaxed">
                    <div class="p-3 rounded-xl border border-red-200 bg-red-50/60">
                        <p class="font-bold text-red-800">1. Error 403: Insufficient Permission / ACCESS_TOKEN_SCOPE_INSUFFICIENT</p>
                        <p class="text-red-700 mt-1"><b>Penyebab:</b> Saat login Google, kotak centang izin akses Google Drive belum dicentang atau folder tujuan bukan milik akun yang terhubung.<br>
                        <b>Solusi:</b> Buka <a href="https://myaccount.google.com/permissions" target="_blank" class="underline font-semibold">myaccount.google.com/permissions</a>, hapus akses aplikasi ini, lalu klik <b>Ganti Akun Google</b> di web dan <b>pastikan kotak izin Drive dicentang</b>.</p>
                    </div>

                    <div class="p-3 rounded-xl border border-amber-200 bg-amber-50/60">
                        <p class="font-bold text-amber-900">2. Error 400: invalid_request (OAuth 2.0 Policy)</p>
                        <p class="text-amber-800 mt-1"><b>Penyebab:</b> Domain aplikasi masih memakai HTTP non-localhost (seperti <code>http://nama-web.test</code>).<br>
                        <b>Solusi:</b> Gunakan domain ber-SSL (<code>https://...</code>) atau akses via <code>http://localhost/...</code> dan samakan URL-nya di <i>Authorized redirect URIs</i> Google Cloud Console.</p>
                    </div>

                    <div class="p-3 rounded-xl border border-gray-200 bg-gray-50">
                        <p class="font-bold text-gray-800">3. Error 403: Access Blocked (App has not completed verification)</p>
                        <p class="text-gray-600 mt-1"><b>Penyebab:</b> Status aplikasi masih <i>Testing</i> dan email yang dipakai login belum masuk daftar <i>Test users</i>.<br>
                        <b>Solusi:</b> Tambahkan email tersebut di <i>Google Auth Platform > Audience > Test users</i>, atau klik <b>Publish App</b>.</p>
                    </div>
                </div>

            </div>

            {{-- Footer Modal --}}
            <div class="px-6 py-4 border-t border-gray-100 bg-gray-50 flex justify-between items-center">
                <span class="text-[11px] text-gray-400">OAuth 2.0 Drive Backup • SADAYA UMPEG</span>
                <button @click="showGuide = false" class="py-2 px-5 bg-indigo-600 hover:bg-indigo-700 text-white text-sm font-bold rounded-lg transition-colors">
                    Saya Mengerti
                </button>
            </div>
        </div>
    </div>

    <script>
        if (typeof window.runDriveTest !== 'function') {
            window.runDriveTest = async function (form) {
                const rootEl = form.closest('[x-data]');
                const alpineData = rootEl && typeof Alpine !== 'undefined' && Alpine.$data ? Alpine.$data(rootEl) : null;

                if (alpineData) {
                    alpineData.testing = true;
                    alpineData.testResult = null;
                }

                try {
                    const formData = new FormData(form);
                    const response = await fetch(form.action, {
                        method: (form.method || 'POST').toUpperCase(),
                        body: formData,
                        headers: {
                            'Accept': 'application/json',
                            'X-Requested-With': 'XMLHttpRequest',
                        },
                        credentials: 'same-origin',
                    });

                    const contentType = response.headers.get('content-type') || '';
                    if (!contentType.includes('application/json')) {
                        form.submit();
                        return;
                    }

                    const data = await response.json();
                    const isSuccess = response.ok && (data.success ?? data.ok ?? true);
                    const message = data.message
                        || (isSuccess
                            ? 'Koneksi Google Drive berhasil dan file uji sudah terkirim.'
                            : 'Gagal melakukan tes koneksi ke Google Drive.');
                    const link = data.link || data.webViewLink || null;

                    if (alpineData) {
                        alpineData.testResult = {
                            ok: isSuccess,
                            message: message,
                            link: link,
                        };
                    }

                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: isSuccess ? 'success' : 'error',
                            title: isSuccess ? 'Tes Koneksi Berhasil!' : 'Tes Koneksi Gagal!',
                            text: message,
                            confirmButtonColor: isSuccess ? '#4f46e5' : '#ef4444',
                            confirmButtonText: 'OK',
                        });
                    }
                } catch (error) {
                    const errMsg = error?.message || 'Terjadi gangguan jaringan saat mengetes koneksi.';
                    if (alpineData) {
                        alpineData.testResult = {
                            ok: false,
                            message: errMsg,
                            link: null,
                        };
                    }
                    if (typeof Swal !== 'undefined') {
                        Swal.fire({
                            icon: 'error',
                            title: 'Tes Koneksi Gagal!',
                            text: errMsg,
                            confirmButtonColor: '#ef4444',
                            confirmButtonText: 'OK',
                        });
                    }
                } finally {
                    if (alpineData) {
                        alpineData.testing = false;
                    }
                }
            };
        }
    </script>

    {{-- CSS animasi Tes Koneksi --}}
    <style>
        [x-cloak] { display: none !important; }

        /* Paket data yang meluncur dari Sistem ke Google Drive */
        .drive-packet {
            position: absolute;
            top: 50%;
            left: -10px;
            width: 10px;
            height: 10px;
            border-radius: 9999px;
            background: linear-gradient(135deg, #6366f1, #38bdf8);
            box-shadow: 0 0 10px rgba(99, 102, 241, .75);
            animation: driveTravel 2.4s linear infinite;
            opacity: 0;
        }
        @keyframes driveTravel {
            0%   { left: -10px; opacity: 0; transform: translateY(-50%) scale(.6); }
            15%  { opacity: 1; }
            50%  { transform: translateY(-50%) scale(1.15); }
            85%  { opacity: 1; }
            100% { left: 100%; opacity: 0; transform: translateY(-50%) scale(.7); }
        }

        /* Ring denyut di ikon Google Drive */
        .drive-ring { animation: driveRing 2s ease-out infinite; }
        @keyframes driveRing {
            0%   { transform: scale(1);   opacity: .7; }
            100% { transform: scale(1.9); opacity: 0; }
        }

        /* Ikon Sistem melayang pelan */
        .drive-float { animation: driveFloat 2s ease-in-out infinite; }
        @keyframes driveFloat {
            0%, 100% { transform: translateY(0); }
            50%      { transform: translateY(-4px); }
        }

        /* Kilau yang menyapu tombol */
        .drive-shine {
            left: -40%;
            background: linear-gradient(120deg, transparent, rgba(99, 102, 241, .28), transparent);
            animation: driveShine 1.4s ease-in-out infinite;
        }
        @keyframes driveShine {
            0%   { left: -40%; }
            100% { left: 120%; }
        }

        /* Progress bar tanpa ujung (indeterminate) */
        .drive-bar { animation: driveBar 1.5s ease-in-out infinite; }
        @keyframes driveBar {
            0%   { transform: translateX(-100%); }
            100% { transform: translateX(250%); }
        }

        /* Tiga titik loncat */
        .drive-dots i {
            display: block;
            width: 5px;
            height: 5px;
            border-radius: 9999px;
            background: #6366f1;
            animation: driveDot 1s ease-in-out infinite;
        }
        .drive-dots i:nth-child(2) { animation-delay: .15s; }
        .drive-dots i:nth-child(3) { animation-delay: .3s; }
        @keyframes driveDot {
            0%, 80%, 100% { transform: translateY(0); opacity: .4; }
            40%           { transform: translateY(-4px); opacity: 1; }
        }

        /* Teks status muncul halus tiap berganti */
        .drive-msg { animation: driveMsg .5s ease-out; }
        @keyframes driveMsg {
            0%   { opacity: 0; transform: translateY(4px); }
            100% { opacity: 1; transform: translateY(0); }
        }

        /* Hormati pengguna yang mematikan animasi di perangkatnya */
        @media (prefers-reduced-motion: reduce) {
            .drive-packet, .drive-ring, .drive-float, .drive-shine,
            .drive-bar, .drive-dots i, .drive-msg { animation: none !important; }
            .drive-packet { opacity: 1; left: 50%; }
        }
    </style>

</div>