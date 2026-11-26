<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('surat_file_versions')) {
            Schema::create('surat_file_versions', function (Blueprint $table) {
                $table->id();
                $table->foreignId('surat_id')->constrained('surats')->cascadeOnDelete();
                $table->unsignedInteger('versi')->default(1);
                $table->string('file_surat');
                $table->string('file_drive_id')->nullable();
                $table->text('file_drive_link')->nullable();
                $table->string('drive_status')->default('nonaktif');
                $table->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
                $table->string('catatan_revisi')->nullable();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('surat_file_versions');
    }
};