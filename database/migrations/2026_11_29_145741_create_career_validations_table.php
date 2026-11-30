<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('career_validations', function (Blueprint $table) {
            $table->id();
            $table->string('tipe_layanan'); // 'review_cv' atau 'cek_email'
            $table->string('nama_mahasiswa');
            $table->string('nim');

            // Input Pengguna
            $table->string('foto_cv')->nullable();
            $table->text('job_description')->nullable();
            $table->text('teks_email')->nullable();

            // Output AI
            $table->longText('raw_text_ai')->nullable();
            $table->json('extracted_json')->nullable();
            $table->string('status_hasil')->default('PENDING'); // PENDING, VALID, INVALID, SCAM, ERROR
            $table->text('catatan_ai')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('career_validations');
    }
};