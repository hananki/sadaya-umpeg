<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class SuratFileVersion extends Model
{
    use HasFactory;

    protected $fillable = [
        'surat_id', 
        'versi', 
        'file_surat', 
        'file_drive_id', 
        'file_drive_link', 
        'drive_status', 
        'drive_error', 
        'uploaded_by', 
        'catatan_revisi'
    ];

    public function uploader()
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}