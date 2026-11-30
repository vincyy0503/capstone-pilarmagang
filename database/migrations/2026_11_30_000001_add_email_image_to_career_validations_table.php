<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        $columns = Schema::getColumnListing('career_validations');

        $hasServiceCol = count(array_intersect($columns, [
            'fitur_ai', 'fitur', 'jenis_fitur', 'layanan', 'layanan_ai',
            'jenis_layanan', 'service_type', 'tipe_layanan', 'pilihan_fitur',
            'feature', 'type',
        ])) > 0;

        $hasCvCol = count(array_intersect($columns, [
            'cv_file', 'file_cv', 'cv_path', 'dokumen_cv', 'cv', 'berkas_cv',
        ])) > 0;

        $hasJobCol = count(array_intersect($columns, [
            'job_description', 'deskripsi_lowongan', 'deskripsi_magang',
            'lowongan', 'posisi_magang', 'deskripsi_pekerjaan', 'job_desc',
        ])) > 0;

        Schema::table('career_validations', function (Blueprint $table) use ($columns, $hasServiceCol, $hasCvCol, $hasJobCol) {
            if (!in_array('email_image', $columns, true)) {
                $table->string('email_image')->nullable();
            }
            if (!$hasServiceCol) {
                $table->string('fitur_ai')->nullable();
            }
            if (!$hasCvCol) {
                $table->string('cv_file')->nullable();
            }
            if (!$hasJobCol) {
                $table->text('job_description')->nullable();
            }
        });
    }

    public function down(): void
    {
        Schema::table('career_validations', function (Blueprint $table) {
            if (Schema::hasColumn('career_validations', 'email_image')) {
                $table->dropColumn('email_image');
            }
        });
    }
};