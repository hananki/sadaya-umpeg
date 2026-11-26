<?php

namespace App\Jobs;

use App\Models\Surat;
use App\Models\SuratFileVersion;
use App\Services\GoogleDriveService;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Throwable;

class UploadSuratToDrive implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 3;
    public array $backoff = [30, 120, 300];

    public function __construct(public int $suratId, public int $versi) {}

    public function handle(GoogleDriveService $drive): void
    {
        $surat = Surat::find($this->suratId);
        if (! $surat) {
            return;
        }

        // Ambil path file berdasarkan versi
        $filePath = $this->versi == $surat->versi_terakhir
            ? $surat->file_surat
            : SuratFileVersion::where('surat_id', $surat->id)->where('versi', $this->versi)->value('file_surat');

        if (! $filePath) {
            return;
        }

        $tahun = $surat->tanggal ? $surat->tanggal->format('Y') : date('Y');

        // Gunakan nama asli file sesuai yang diunggah user (dengan fallback ke nama file di storage)
        $filename = ! empty($surat->file_surat_original_name)
            ? basename($surat->file_surat_original_name)
            : basename($filePath);

        // Panggil Service
        $result = $drive->upload($filePath, $filename, $surat->jenis_surat ?? 'UMUM', $tahun);

        // Update Riwayat
        SuratFileVersion::where('surat_id', $surat->id)->where('versi', $this->versi)->update([
            'file_drive_id'   => $result['id'],
            'file_drive_link' => $result['link'],
            'drive_status'    => 'berhasil',
            'drive_error'     => null,
        ]);

        // Jika ini versi terbaru, update tabel utama
        if ($this->versi == $surat->versi_terakhir) {
            $surat->update([
                'file_drive_id'   => $result['id'],
                'file_drive_link' => $result['link'],
                'drive_status'    => 'berhasil',
                'drive_error'     => null,
            ]);
        }
    }

    public function failed(Throwable $e): void
    {
        $errorMsg = substr($e->getMessage(), 0, 1000);

        SuratFileVersion::where('surat_id', $this->suratId)->where('versi', $this->versi)->update([
            'drive_status' => 'gagal',
            'drive_error'  => $errorMsg,
        ]);

        Surat::where('id', $this->suratId)->where('versi_terakhir', $this->versi)->update([
            'drive_status' => 'gagal',
            'drive_error'  => $errorMsg,
        ]);
    }
}