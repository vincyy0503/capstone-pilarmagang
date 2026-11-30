<?php

use App\Services\PilarMagangService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\File;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('eval:run {prompt_version=v2}', function (string $prompt_version) {
    $csvPath = base_path('eval/testset.csv');

    if (! File::exists($csvPath)) {
        $this->error("Dataset tidak ditemukan di: {$csvPath}");
        return 1;
    }

    $lines = file($csvPath, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    $rows = array_map('str_getcsv', $lines);
    $header = array_shift($rows);

    if (! is_array($header) || empty($rows)) {
        $this->error('Isi eval/testset.csv kosong atau format header tidak valid.');
        return 1;
    }

    // Normalisasi nama kolom header ke huruf kecil agar aman dari perbedaan penulisan
    $header = array_map(fn ($h) => strtolower(trim((string) $h)), $header);

    $service = app(PilarMagangService::class);
    $total = count($rows);
    $validCount = 0;

    $this->info("Menjalankan evaluasi PilarMagang [{$prompt_version}] untuk {$total} kasus...");

    foreach ($rows as $index => $row) {
        if (count($row) !== count($header)) {
            continue;
        }

        $case = array_combine($header, $row);
        $caseId = $case['id'] ?? ($index + 1);

        // Deteksi jenis fitur dari kolom CSV (default: cek_email)
        $fitur = strtolower(trim((string) ($case['fitur'] ?? $case['tipe_layanan'] ?? $case['tipe'] ?? $case['type'] ?? 'cek_email')));

        if (str_contains($fitur, 'cv')) {
            $imagePath = trim((string) ($case['foto_cv'] ?? $case['file_cv'] ?? $case['image_path'] ?? $case['input'] ?? ''));
            $jobDesc = trim((string) ($case['job_description'] ?? $case['job_desc'] ?? $case['deskripsi_lowongan'] ?? 'Magang Mahasiswa'));

            // Jika path file di CSV mengarah ke folder eval/, salin sementara ke storage/app/eval_tmp/ agar terbaca service
            $tempRelPath = null;
            if ($imagePath !== '' && File::exists(base_path($imagePath))) {
                File::ensureDirectoryExists(storage_path('app/eval_tmp'));
                $tempRelPath = 'eval_tmp/' . basename($imagePath);
                File::copy(base_path($imagePath), storage_path('app/' . $tempRelPath));
                $imagePath = $tempRelPath;
            }

            $result = $service->processCvReview($imagePath, $jobDesc);

            if ($tempRelPath && File::exists(storage_path('app/' . $tempRelPath))) {
                File::delete(storage_path('app/' . $tempRelPath));
            }
        } else {
            $emailText = trim((string) ($case['teks_email'] ?? $case['email_text'] ?? $case['input'] ?? $case['text'] ?? ''));
            $result = $service->processEmailCheck($emailText);
        }

        $status = strtoupper((string) ($result['status'] ?? 'ERROR'));
        $expected = strtoupper(trim((string) ($case['expected'] ?? $case['expected_label'] ?? $case['label'] ?? $case['kategori'] ?? '')));

        // Cocokkan hasil jika kolom label target tersedia di CSV, atau pastikan status bukan ERROR
        $isSuccess = false;
        if ($status !== 'ERROR') {
            if ($expected === '') {
                $isSuccess = true;
            } else {
                $mappedExpected = match ($expected) {
                    'ASLI' => 'VALID',
                    'PENOLAKAN' => 'INVALID',
                    default => $expected,
                };
                $isSuccess = ($status === $mappedExpected) || str_contains(strtoupper((string) ($result['catatan'] ?? '')), $expected);
            }
        }

        if ($isSuccess) {
            $validCount++;
        }

        $this->line(sprintf(
            '[%d/%d] Kasus #%s -> Status: %s (%s)',
            $index + 1,
            $total,
            $caseId,
            $status,
            $isSuccess ? 'OK' : 'CEK'
        ));
    }

    $accuracy = $total > 0 ? round(($validCount / $total) * 100, 1) : 0;
    $this->newLine();
    $this->info("Evaluasi [{$prompt_version}] selesai: {$validCount}/{$total} kasus berhasil ({$accuracy}%).");

    return 0;
})->purpose('Menjalankan set uji sintetis dari eval/testset.csv');