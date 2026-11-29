<?php

namespace App\Services;

use App\Models\Setting;
use Google\Client;
use Google\Service\Drive;
use Google\Service\Drive\DriveFile;
use Google\Service\Oauth2;
use Illuminate\Support\Facades\Cache;
use RuntimeException;

class GoogleDriveService
{
    protected ?Drive $drive = null;
    protected string $rootFolderId = '';

    public function __construct(bool $requireAuth = true)
    {
        $credsJson = Setting::get('drive_credentials_json');
        $folderRaw = Setting::get('drive_folder_id');

        if (! $credsJson) {
            throw new RuntimeException('File client_secret.json OAuth belum diupload.');
        }

        if ($requireAuth && ! $folderRaw) {
            throw new RuntimeException('Folder ID Google Drive belum diisi.');
        }

        $this->rootFolderId = (string) $folderRaw;

        if ($requireAuth) {
            $refreshToken = Setting::get('drive_refresh_token');
            if (! $refreshToken) {
                throw new RuntimeException('Akun Google belum dihubungkan. Klik tombol "Hubungkan Akun Google" di pengaturan.');
            }

            $client = $this->buildOAuthClient($credsJson);
            $cacheKey = 'google_drive_access_token_' . md5($refreshToken);

            $accessToken = Cache::remember($cacheKey, now()->addMinutes(50), function () use ($client, $refreshToken) {
                $fetchedToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);

                if (isset($fetchedToken['error'])) {
                    throw new RuntimeException('Token Google kedaluwarsa atau dicabut: ' . ($fetchedToken['error_description'] ?? $fetchedToken['error']));
                }

                return $fetchedToken;
            });

            $client->setAccessToken($accessToken);

            if ($client->isAccessTokenExpired()) {
                Cache::forget($cacheKey);
                $refreshedToken = $client->fetchAccessTokenWithRefreshToken($refreshToken);

                if (isset($refreshedToken['error'])) {
                    throw new RuntimeException('Token Google kedaluwarsa atau dicabut: ' . ($refreshedToken['error_description'] ?? $refreshedToken['error']));
                }

                Cache::put($cacheKey, $refreshedToken, now()->addMinutes(50));
                $client->setAccessToken($refreshedToken);
            }

            $this->drive = new Drive($client);
        }
    }

    /**
     * Membuat instance Google\Client dari file client_secret.json OAuth 2.0
     */
    protected function buildOAuthClient(string $credsJson): Client
    {
        $creds = json_decode($credsJson, true);
        if (json_last_error() !== JSON_ERROR_NONE) {
            throw new RuntimeException('File credentials JSON tidak valid.');
        }

        $oauthConfig = $creds['web'] ?? $creds['installed'] ?? null;
        if (! is_array($oauthConfig) || empty($oauthConfig['client_id']) || empty($oauthConfig['client_secret'])) {
            throw new RuntimeException('Format JSON bukan OAuth 2.0 Client ID (client_secret.json).');
        }

        $client = new Client();
        $client->setClientId($oauthConfig['client_id']);
        $client->setClientSecret($oauthConfig['client_secret']);
        $client->setApplicationName('SADAYA UMPEG');
        $client->setAccessType('offline');
        $client->setPrompt('select_account consent');
        $client->addScope([
            Drive::DRIVE,
            'https://www.googleapis.com/auth/userinfo.email',
        ]);

        return $client;
    }

    /**
     * Generate URL Login Google untuk tombol "Hubungkan / Ganti Akun Google"
     */
    public function createAuthUrl(string $redirectUri): string
    {
        $credsJson = Setting::get('drive_credentials_json');
        if (! $credsJson) {
            throw new RuntimeException('Upload file client_secret.json terlebih dahulu sebelum menghubungkan akun.');
        }

        $client = $this->buildOAuthClient($credsJson);
        $client->setRedirectUri($redirectUri);

        return $client->createAuthUrl();
    }

    /**
     * Tukar kode otorisasi Google menjadi Refresh Token & ambil alamat email akun
     */
    public function handleCallback(string $code, string $redirectUri): array
    {
        $credsJson = Setting::get('drive_credentials_json');
        if (! $credsJson) {
            throw new RuntimeException('File client_secret.json tidak ditemukan.');
        }

        $client = $this->buildOAuthClient($credsJson);
        $client->setRedirectUri($redirectUri);

        $token = $client->fetchAccessTokenWithAuthCode($code);
        if (isset($token['error'])) {
            throw new RuntimeException($token['error_description'] ?? $token['error']);
        }

        $refreshToken = $token['refresh_token'] ?? Setting::get('drive_refresh_token');
        if (! $refreshToken) {
            throw new RuntimeException('Refresh token tidak diterima dari Google. Silakan cabut akses aplikasi di akun Google Anda lalu coba hubungkan ulang.');
        }

        Cache::forget('google_drive_access_token_' . md5($refreshToken));

        $client->setAccessToken($token);

        // Ambil alamat email akun Google yang baru saja login
        $oauth2 = new Oauth2($client);
        $userInfo = $oauth2->userinfo->get();
        $email = $userInfo->email ?? 'Akun Google Terhubung';

        return [
            'refresh_token' => $refreshToken,
            'email'         => $email,
        ];
    }

    public static function extractFolderId(string $input): string
    {
        $input = trim($input);
        if (preg_match('#/folders/([a-zA-Z0-9_-]+)#', $input, $m)) {
            return $m[1];
        }
        if (preg_match('#^[a-zA-Z0-9_-]{10,}$#', $input)) {
            return $input;
        }
        throw new RuntimeException('Link/ID folder Drive tidak valid.');
    }

    /**
     * Cari atau buat folder di dalam rootFolderId milik akun Gmail terhubung
     */
    public function getOrCreateFolder(string $folderName, ?string $parentId = null): string
    {
        $parentId = $parentId ?? $this->rootFolderId;
        $folderKey = 'google_drive_folder_' . md5($parentId . '|' . $folderName);

        return Cache::remember($folderKey, now()->addHours(24), function () use ($folderName, $parentId) {
            $escapedName = str_replace("'", "\\'", $folderName);
            $query = sprintf(
                "name = '%s' and mimeType = 'application/vnd.google-apps.folder' and '%s' in parents and trashed = false",
                $escapedName,
                $parentId
            );

            $results = $this->drive->files->listFiles([
                'q'      => $query,
                'fields' => 'files(id, name)',
            ]);

            if (count($results->files) > 0) {
                return $results->files[0]->id;
            }

            $fileMetadata = new DriveFile([
                'name'     => $folderName,
                'mimeType' => 'application/vnd.google-apps.folder',
                'parents'  => [$parentId],
            ]);

            $folder = $this->drive->files->create($fileMetadata, [
                'fields' => 'id',
            ]);

            return $folder->id;
        });
    }

    /**
     * Upload file otomatis ke folder Jenis Surat -> Tahun menggunakan kuota akun Gmail
     */
    public function upload(string $localPath, string $filename, string $jenisSurat, string $tahun): array
    {
        $jenisNormalized = strtoupper(trim($jenisSurat) ?: 'UMUM');

        // 1. Folder Jenis Surat (SURAT MASUK / SURAT KELUAR / Lainnya)
        $folderJenisId = $this->getOrCreateFolder($jenisNormalized, $this->rootFolderId);

        // 2. Folder Tahun (2026)
        $folderTahunId = $this->getOrCreateFolder($tahun, $folderJenisId);

        // 3. Ambil path absolut file
        $absolute = storage_path('app/public/' . $localPath);
        if (! is_file($absolute)) {
            $absolute = storage_path('app/' . $localPath);
        }
        if (! is_file($absolute)) {
            throw new RuntimeException("File lokal tidak ditemukan: {$localPath}");
        }

        $extension = strtolower(pathinfo($localPath, PATHINFO_EXTENSION));
        $mimeType = match ($extension) {
            'pdf'  => 'application/pdf',
            'doc'  => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'xls'  => 'application/vnd.ms-excel',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            default => 'application/octet-stream',
        };

        $meta = new DriveFile([
            'name'    => $filename,
            'parents' => [$folderTahunId],
        ]);

        $file = $this->drive->files->create($meta, [
            'data'       => file_get_contents($absolute),
            'mimeType'   => $mimeType,
            'uploadType' => 'multipart',
            'fields'     => 'id, webViewLink',
        ]);

        return ['id' => $file->id, 'link' => $file->webViewLink];
    }

    /**
     * Tes koneksi dengan membuat file teks kecil di folder Drive tujuan
     */
    public function testConnection(): array
    {
        $meta = new DriveFile([
            'name'    => 'test-koneksi-' . date('YmdHis') . '.txt',
            'parents' => [$this->rootFolderId], // Menggunakan rootFolderId yang diinput admin
        ]);

        $file = $this->drive->files->create($meta, [
            'data'       => 'Koneksi Google Drive OK - ' . now(),
            'mimeType'   => 'text/plain',
            'uploadType' => 'multipart',
            'fields'     => 'id, webViewLink',
        ]);

        return ['id' => $file->id, 'link' => $file->webViewLink];
    }
}