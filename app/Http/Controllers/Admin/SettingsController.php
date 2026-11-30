<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\BannedLoginSession;
use App\Models\ChatbotTemplate;
use App\Models\ChatHistory;
use App\Models\LoginHistory;
use App\Models\Setting;
use App\Models\User;
use App\Services\GoogleDriveService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;

class SettingsController extends Controller
{
    /**
     * Tampilkan halaman pengaturan — Template Chatbot
     */
    public function index()
    {
        $templates = ChatbotTemplate::latest()->get();
        $chatHistoryCount = ChatHistory::count();
        $chatHistoryAccounts = ChatHistory::whereNotNull('user_id')->distinct('user_id')->count('user_id');

        return view('admin.settings.index', compact('templates', 'chatHistoryCount', 'chatHistoryAccounts'));
    }

    /**
     * Tampilkan halaman Suara Notifikasi
     */
    public function sound()
    {
        $soundFile = Setting::get('notification_sound_file', '/sounds/notif.mp3');
        $soundType = Setting::get('notification_sound_type', 'default');

        return view('admin.settings.index', compact('soundFile', 'soundType'));
    }

    /**
     * Update Template Chatbot
     */
    public function updateTemplate(Request $request, ChatbotTemplate $template)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'reply' => 'required|string',
            'keywords' => 'nullable|string',
        ]);

        $keywordsArray = [];
        if (! empty($validated['keywords'])) {
            $keywordsArray = array_filter(array_map('trim', explode(',', $validated['keywords'])));
        }

        $template->update([
            'label' => $validated['label'],
            'reply' => $validated['reply'],
            'keywords' => $keywordsArray,
        ]);

        return back()->with('success', 'Template chatbot berhasil diperbarui.');
    }

    /**
     * Tambah Template Chatbot Baru
     */
    public function storeTemplate(Request $request)
    {
        $validated = $request->validate([
            'label' => 'required|string|max:255',
            'reply' => 'required|string',
            'keywords' => 'nullable|string',
        ]);

        $keywordsArray = [];
        if (! empty($validated['keywords'])) {
            $keywordsArray = array_filter(array_map('trim', explode(',', $validated['keywords'])));
        }

        ChatbotTemplate::create([
            'label' => $validated['label'],
            'reply' => $validated['reply'],
            'keywords' => $keywordsArray,
        ]);

        return back()->with('success', 'Template chatbot berhasil ditambahkan.');
    }

    /**
     * Hapus Template Chatbot
     */
    public function destroyTemplate(ChatbotTemplate $template)
    {
        $template->delete();

        return back()->with('success', 'Template berhasil dihapus.');
    }

    /**
     * Hapus Riwayat Percakapan Chatbot (Semua Akun) oleh Admin
     */
    public function clearChatbotHistory(Request $request)
    {
        $mode = $request->input('mode', 'all'); // 'all' atau 'old'

        if ($mode === 'old') {
            $deleted = ChatHistory::where('created_at', '<=', now()->subDays(30))->delete();
            $message = $deleted > 0
                ? "Berhasil menghapus {$deleted} riwayat chat (> 30 hari) dari semua akun."
                : 'Tidak ada riwayat chat yang berusia lebih dari 30 hari.';
        } else {
            $deleted = ChatHistory::count();
            ChatHistory::truncate();
            $message = $deleted > 0
                ? "Seluruh riwayat chat dari semua akun ({$deleted} pesan) berhasil dihapus."
                : 'Riwayat chat sudah kosong.';
        }

        $remaining = ChatHistory::count();
        $remainingAccounts = ChatHistory::whereNotNull('user_id')->distinct('user_id')->count('user_id');

        if ($request->expectsJson() || $request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'remaining' => $remaining,
                'remaining_accounts' => $remainingAccounts,
            ]);
        }

        return back()->with('success', $message);
    }

    /**
     * Upload / Ganti Suara Notifikasi
     */
    public function updateGeneral(Request $request)
    {
        $validated = $request->validate([
            'notification_sound' => 'nullable|file|mimes:mp3,wav|max:2048',
        ]);

        if ($request->hasFile('notification_sound')) {
            // 1. Hapus file lama jika ada
            $oldSound = DB::table('settings')->where('key', 'notification_sound_file')->value('value');
            if ($oldSound && str_contains($oldSound, 'custom-sounds')) {
                $relativePath = str_replace(['/storage/', 'storage/'], '', $oldSound);
                Storage::disk('public')->delete($relativePath);
            }

            // 2. Simpan file baru
            $path = $request->file('notification_sound')->store('custom-sounds', 'public');

            // 3. Update DB secara langsung
            DB::table('settings')->updateOrInsert(
                ['key' => 'notification_sound_file'],
                ['value' => "/storage/{$path}", 'updated_at' => now()]
            );
            DB::table('settings')->updateOrInsert(
                ['key' => 'notification_sound_type'],
                ['value' => 'custom', 'updated_at' => now()]
            );

            Cache::flush();
        }

        return back()->with('success', 'Suara notifikasi berhasil diperbarui!');
    }

    /**
     * Sesi & Perangkat — pantau login semua akun
     */
    public function sessions(Request $request)
    {
        $q = trim((string) $request->input('q', ''));
        $tab = $request->input('tab', 'aktif');

        $historiesQuery = LoginHistory::with('user:id,name,username,email,role')
            ->when($q !== '', function ($query) use ($q) {
                $query->whereHas('user', function ($u) use ($q) {
                    $u->where('name', 'like', "%{$q}%")
                        ->orWhere('username', 'like', "%{$q}%")
                        ->orWhere('email', 'like', "%{$q}%");
                });
            })
            ->latest('last_active_at');

        $histories = $historiesQuery->paginate(15)->withQueryString();

        // Sesi aktif dari tabel sessions (driver database)
        $activeSessions = collect();
        try {
            $activeSessions = DB::table('sessions')
                ->leftJoin('users', 'users.id', '=', 'sessions.user_id')
                ->whereNotNull('sessions.user_id')
                ->where('sessions.last_activity', '>', now()->subMinutes(30)->getTimestamp())
                ->select('sessions.*', 'users.name as user_name', 'users.username as user_username')
                ->orderByDesc('sessions.last_activity')
                ->limit(20)
                ->get()
                ->map(function ($s) {
                    $ua = $s->user_agent ?? '';
                    $s->platform = str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') ? 'iOS' : (str_contains($ua, 'Mac') ? 'macOS' : '')));
                    $s->device = str_contains(strtolower($ua), 'mobile') ? 'Mobile' : 'Desktop';

                    return $s;
                });
        } catch (\Throwable $e) {
            // abaikan jika driver bukan database
        }

        $stats = [
            'totalUsers' => User::count(),
            'online' => LoginHistory::where('last_active_at', '>', now()->subMinutes(5))->distinct('user_id')->count('user_id'),
            'totalHistories' => LoginHistory::count(),
            'banned' => BannedLoginSession::count(),
        ];

        $banned = BannedLoginSession::with(['user:id,name,username', 'banner:id,name'])
            ->latest('banned_at')->paginate(15, ['*'], 'banned_page')->withQueryString();

        $templates = ChatbotTemplate::latest()->get();

        return view('admin.settings.index', compact('histories', 'activeSessions', 'stats', 'templates', 'banned', 'tab'));
    }

    public function destroySession(Request $request, LoginHistory $history)
    {
        // hapus sesi DB juga kalau cocok
        try {
            DB::table('sessions')->where('user_id', $history->user_id)
                ->where('ip_address', $history->ip_address)->delete();
        } catch (\Throwable $e) {
        }
        $history->delete();

        return back()->with('success', 'Sesi login berhasil dihapus.');
    }

    public function destroyActiveSession(Request $request, string $id)
    {
        DB::table('sessions')->where('id', $id)->delete();

        return back()->with('success', 'Sesi aktif dihapus.');
    }

    public function destroyAllSessions(Request $request)
    {
        LoginHistory::truncate();

        return back()->with('success', 'Semua riwayat sesi berhasil dihapus.');
    }

    public function destroyAllActiveSessions(Request $request)
    {
        // Hapus semua kecuali sesi milik admin yang sedang login
        DB::table('sessions')->where('id', '!=', session()->getId())->delete();

        return back()->with('success', 'Semua sesi aktif lainnya berhasil dihapus.');
    }

    public function banSession(Request $request)
    {
        $request->validate([
            'user_id' => 'required|exists:users,id',
            'ip_address' => 'nullable|string|max:45',
            'user_agent' => 'nullable|string|max:2000',
            'reason' => 'nullable|string|max:500',
        ]);

        $ua = $request->input('user_agent') ?? '';
        $ip = $request->input('ip_address');

        // detect device
        $device = str_contains(strtolower($ua), 'mobile') ? 'Mobile' : (str_contains(strtolower($ua), 'tablet') || str_contains(strtolower($ua), 'ipad') ? 'Tablet' : 'Desktop');
        $platform = str_contains($ua, 'Windows') ? 'Windows' : (str_contains($ua, 'Android') ? 'Android' : (str_contains($ua, 'iPhone') ? 'iOS' : (str_contains($ua, 'Mac') ? 'macOS' : 'Unknown')));
        $browser = str_contains($ua, 'Edg/') ? 'Edge' : (str_contains($ua, 'Chrome/') ? 'Chrome' : (str_contains($ua, 'Firefox/') ? 'Firefox' : (str_contains($ua, 'Safari') ? 'Safari' : 'Unknown')));

        BannedLoginSession::create([
            'user_id' => $request->user_id,
            'ip_address' => $ip,
            'user_agent' => $ua ?: null,
            'device' => $device,
            'platform' => $platform,
            'browser' => $browser,
            'banned_by' => $request->user()->id,
            'reason' => $request->reason,
            'banned_at' => now(),
        ]);

        // tendang sesi aktif yang cocok
        try {
            $q = DB::table('sessions')->where('user_id', $request->user_id);
            if ($ip) {
                $q->where('ip_address', $ip);
            }
            $q->delete();
        } catch (\Throwable $e) {
        }

        // notif ke user
        try {
            DB::table('notifications')->insert([
                'user_id' => $request->user_id,
                'type' => 'session_banned',
                'title' => 'Sesi diblokir admin',
                'message' => 'Sesi '.($ip ?? '-').' diblokir. Alasan: '.($request->reason ?: '-'),
                'data' => json_encode(['ip' => $ip, 'reason' => $request->reason]),
                'url' => null,
                'read_at' => null,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        } catch (\Throwable $e) {
        }

        return back()->with('success', 'Sesi/IP berhasil diblokir. User akan dipaksa logout.');
    }

    public function unbanSession(BannedLoginSession $banned)
    {
        $banned->delete();

        return back()->with('success', 'Blokir sesi berhasil dibuka.');
    }

    /**
     * Reset Suara ke Default
     */
    public function resetSound()
    {
        // 1. Ambil path lama dari database
        $oldSound = Setting::get('notification_sound_file');

        // 2. Hapus file fisik jika custom
        if ($oldSound && str_contains($oldSound, 'custom-sounds')) {
            $relativePath = str_replace(['/storage/', 'storage/'], '', $oldSound);
            if (Storage::disk('public')->exists($relativePath)) {
                Storage::disk('public')->delete($relativePath);
                Log::info('File suara custom berhasil dihapus: '.$relativePath);
            }
        }

        // 3. Reset ke default
        Setting::set('notification_sound_file', '/sounds/notif.mp3');
        Setting::set('notification_sound_type', 'default');

        // 4. Hapus cache
        Cache::flush();

        return back()->with('success', 'Suara custom telah dihapus dan dikembalikan ke default.');
    }

    // =================================================================
    // FITUR GOOGLE DRIVE (OAUTH 2.0 — KUOTA PRIBADI 15 GB & FOLDER DINAMIS)
    // =================================================================

    /**
     * Helper internal untuk membangun URL OAuth Google dengan akses penuh Drive
     */
    private function buildGoogleAuthUrl(): string
    {
        $credentials = Setting::get('drive_credentials_json');
        if (! $credentials) {
            throw new \RuntimeException('File client_secret.json belum diupload.');
        }

        $json = json_decode($credentials, true);
        $oauthConfig = is_array($json) ? ($json['web'] ?? $json['installed'] ?? null) : null;
        $oauthClientId = $oauthConfig['client_id'] ?? null;

        if (! $oauthClientId) {
            throw new \RuntimeException('Client ID tidak ditemukan di dalam file JSON.');
        }

        $params = http_build_query([
            'client_id'     => $oauthClientId,
            'redirect_uri'  => route('admin.settings.drive.callback'),
            'response_type' => 'code',
            // Menggunakan scope drive penuh agar robot bisa upload ke folder buatan user mana pun
            'scope'         => 'https://www.googleapis.com/auth/drive https://www.googleapis.com/auth/userinfo.email',
            'access_type'   => 'offline',
            'prompt'        => 'consent select_account',
        ]);

        return 'https://accounts.google.com/o/oauth2/v2/auth?' . $params;
    }

    /**
     * Tampilkan Halaman Pengaturan Google Drive
     */
    public function drive()
    {
        $credentials = Setting::get('drive_credentials_json');
        $refreshToken = Setting::get('drive_refresh_token');
        $connectedEmail = Setting::get('drive_connected_email');

        $authUrl = null;
        if ($credentials) {
            try {
                $authUrl = $this->buildGoogleAuthUrl();
            } catch (\Throwable $e) {
                $authUrl = null;
            }
        }

        $templates = ChatbotTemplate::latest()->get();

        return view('admin.settings.index', [
            'templates'      => $templates,
            'driveActive'    => (bool) Setting::get('drive_active', false),
            'folderLink'     => Setting::get('drive_folder_link', ''),
            'folderId'       => Setting::get('drive_folder_id', ''),
            'serviceEmail'   => $connectedEmail,
            'connectedEmail' => $connectedEmail,
            'hasCreds'       => (bool) $credentials,
            'isConnected'    => ! empty($refreshToken),
            'authUrl'        => $authUrl,
        ]);
    }

    /**
     * Simpan Pengaturan Google Drive (Upload OAuth client_secret.json & Ganti Link Folder Tujuan)
     */
    public function updateDrive(Request $request)
    {
        $request->validate([
            'credentials'  => 'nullable|file|mimes:json|max:1024',
            'folder_link'  => 'nullable|string|max:500',
            'drive_active' => 'nullable|boolean',
        ]);

        if ($request->hasFile('credentials')) {
            $raw = file_get_contents($request->file('credentials')->getRealPath());
            $json = json_decode($raw, true);
            $oauthConfig = is_array($json) ? ($json['web'] ?? $json['installed'] ?? null) : null;

            if (! is_array($oauthConfig) || empty($oauthConfig['client_id']) || empty($oauthConfig['client_secret'])) {
                return back()->withErrors([
                    'credentials' => 'File JSON tidak valid. Pastikan Anda mengupload file OAuth 2.0 Client ID (client_secret.json), bukan Service Account.',
                ]);
            }

            Setting::set('drive_credentials_json', $raw);
            // Reset token lama jika file client_secret diganti baru
            Setting::set('drive_refresh_token', '');
            Setting::set('drive_connected_email', '');
        }

        $folderInput = trim((string) $request->input('folder_link', ''));
        if ($folderInput !== '') {
            try {
                $folderId = GoogleDriveService::extractFolderId($folderInput);
                Setting::set('drive_folder_link', $folderInput);
                Setting::set('drive_folder_id', $folderId);
            } catch (\Throwable $e) {
                return back()->withErrors(['folder_link' => 'Link atau ID folder Drive tidak valid. Pastikan formatnya benar.']);
            }
        } else {
            Setting::set('drive_folder_link', '');
            Setting::set('drive_folder_id', '');
        }

        Setting::set('drive_active', $request->boolean('drive_active') ? '1' : '0');
        Cache::flush();

        $isConnected = ! empty(Setting::get('drive_refresh_token'));
        $msg = $isConnected
            ? 'Pengaturan & folder tujuan Google Drive berhasil diperbarui.'
            : 'Pengaturan disimpan. Silakan klik tombol Hubungkan Akun Google untuk menyelesaikan koneksi.';

        return back()->with('success', $msg);
    }

    /**
     * Redirect ke Halaman Login Google (OAuth 2.0) untuk Memilih / Ganti Email
     */
    public function connectDrive()
    {
        try {
            return redirect()->away($this->buildGoogleAuthUrl());
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.drive')
                ->withErrors(['oauth' => 'Gagal memulai koneksi Google: ' . $e->getMessage()]);
        }
    }

    /**
     * Callback OAuth 2.0 dari Google untuk menyimpan Refresh Token & Email Gmail aktif
     */
    public function driveCallback(Request $request)
    {
        if ($request->filled('error')) {
            return redirect()->route('admin.settings.drive')
                ->withErrors(['oauth' => 'Otorisasi Google dibatalkan: ' . $request->input('error')]);
        }

        $code = $request->input('code');
        if (! $code) {
            return redirect()->route('admin.settings.drive')
                ->withErrors(['oauth' => 'Kode otorisasi dari Google tidak ditemukan.']);
        }

        $credentials = Setting::get('drive_credentials_json');
        $json = json_decode($credentials, true);
        $oauthConfig = is_array($json) ? ($json['web'] ?? $json['installed'] ?? null) : null;

        if (! $oauthConfig) {
            return redirect()->route('admin.settings.drive')
                ->withErrors(['oauth' => 'File client_secret.json belum diupload.']);
        }

        try {
            $tokenResponse = Http::asForm()->post('https://oauth2.googleapis.com/token', [
                'code'          => $code,
                'client_id'     => $oauthConfig['client_id'],
                'client_secret' => $oauthConfig['client_secret'],
                'redirect_uri'  => route('admin.settings.drive.callback'),
                'grant_type'    => 'authorization_code',
            ]);

            if (! $tokenResponse->successful()) {
                return redirect()->route('admin.settings.drive')
                    ->withErrors(['oauth' => 'Gagal menukar token Google: ' . $tokenResponse->body()]);
            }

            $tokenData = $tokenResponse->json();
            $refreshToken = $tokenData['refresh_token'] ?? null;
            $accessToken = $tokenData['access_token'] ?? null;

            if (! $refreshToken) {
                return redirect()->route('admin.settings.drive')
                    ->withErrors(['oauth' => 'Refresh token tidak diterima dari Google. Coba hubungkan ulang akun Anda.']);
            }

            // Ambil alamat email Gmail yang baru saja login
            $email = 'Akun Google Terhubung';
            if ($accessToken) {
                $userInfo = Http::withToken($accessToken)->get('https://www.googleapis.com/oauth2/v2/userinfo');
                if ($userInfo->successful() && ! empty($userInfo->json('email'))) {
                    $email = $userInfo->json('email');
                }
            }

            Setting::set('drive_refresh_token', $refreshToken);
            Setting::set('drive_connected_email', $email);
            Cache::flush();

            return redirect()->route('admin.settings.drive')
                ->with('success', 'Berhasil terhubung ke akun Google: ' . $email);
        } catch (\Throwable $e) {
            return redirect()->route('admin.settings.drive')
                ->withErrors(['oauth' => 'Terjadi kesalahan saat menghubungkan Google Drive: ' . $e->getMessage()]);
        }
    }

    /**
     * Tes Koneksi ke Google Drive
     */
    public function testDrive(Request $request)
    {
        try {
            $service = new GoogleDriveService();
            $result = $service->testConnection();
            $message = 'Terhubung! File tes berhasil dibuat di Drive.';

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => $message . (! empty($result['link']) ? ' File uji siap dibuka.' : ''),
                    'link'    => $result['link'] ?? null,
                    'id'      => $result['id'] ?? null,
                ]);
            }

            return back()->with('success', $message . (! empty($result['link']) ? ' Link: ' . $result['link'] : ''));
        } catch (\Throwable $e) {
            $message = 'Gagal terhubung: ' . $e->getMessage();

            if ($request->expectsJson() || $request->wantsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => $message,
                ], 422);
            }

            return back()->withErrors(['test' => $message]);
        }
    }
}