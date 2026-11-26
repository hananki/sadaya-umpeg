<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            if (! Schema::hasColumn('surats', 'file_drive_id')) {
                $table->string('file_drive_id')->nullable()->after('file_surat_original_name');
            }
            if (! Schema::hasColumn('surats', 'file_drive_link')) {
                $table->text('file_drive_link')->nullable()->after('file_drive_id');
            }
            if (! Schema::hasColumn('surats', 'drive_status')) {
                $table->string('drive_status')->default('nonaktif')->after('file_drive_link');
            }
            if (! Schema::hasColumn('surats', 'drive_error')) {
                $table->text('drive_error')->nullable()->after('drive_status');
            }
            if (! Schema::hasColumn('surats', 'versi_terakhir')) {
                $table->unsignedInteger('versi_terakhir')->default(1)->after('drive_error');
            }
        });

        if (Schema::hasTable('surat_file_versions')) {
            Schema::table('surat_file_versions', function (Blueprint $table) {
                if (! Schema::hasColumn('surat_file_versions', 'file_drive_id')) {
                    $table->string('file_drive_id')->nullable()->after('file_surat');
                }
                if (! Schema::hasColumn('surat_file_versions', 'file_drive_link')) {
                    $table->text('file_drive_link')->nullable()->after('file_drive_id');
                }
                if (! Schema::hasColumn('surat_file_versions', 'drive_status')) {
                    $table->string('drive_status')->default('nonaktif')->after('file_drive_link');
                }
            });
        }
    }

    public function down(): void
    {
        Schema::table('surats', function (Blueprint $table) {
            $table->dropColumn(['file_drive_id', 'file_drive_link', 'drive_status', 'drive_error', 'versi_terakhir']);
        });
    }
};