<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surat_file_versions', function (Blueprint $table) {
            if (! Schema::hasColumn('surat_file_versions', 'drive_error')) {
                $table->text('drive_error')->nullable()->after('drive_status');
            }
        });
    }

    public function down(): void
    {
        Schema::table('surat_file_versions', function (Blueprint $table) {
            if (Schema::hasColumn('surat_file_versions', 'drive_error')) {
                $table->dropColumn('drive_error');
            }
        });
    }
};