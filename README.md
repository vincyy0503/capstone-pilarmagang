# PilarMagang — AI Career & Recruitment Assistant

**PilarMagang** adalah aplikasi web berbasis **Laravel + Filament 3.x** dan **Gemini API** yang membantu mahasiswa mempersiapkan lamaran magang melalui dua fitur utama:

1. **AI Review & Skor CV ATS** — Membaca dokumen PDF atau gambar/screenshot CV (Multimodal Vision) menjadi JSON terstruktur (`nama`, `pendidikan`, `pengalaman`, `skills`), mencocokkannya dengan *Job Description* lowongan magang, serta menghasilkan rincian skor ATS (0–100%) dan 3 saran perbaikan konkret.
2. **AI Klasifikasi Email / Pesan HRD** — Mengekstrak entitas kunci (`perusahaan`, `posisi`, `tindakan`) dari teks maupun screenshot pesan HRD, lalu mengklasifikasikannya menjadi **ASLI**, **PENOLAKAN**, atau **SCAM**.

> **Catatan Etika & Privasi (Human-in-the-Loop):** Seluruh data uji yang digunakan bersifat sintetis/anonim. Hasil skor CV dan deteksi email adalah rekomendasi awal berbantuan AI; keputusan dan verifikasi akhir tetap berada di tangan mahasiswa/manusia.

---

## Pemetaan Teknik & Komponen Capstone (Modul 3–13)

| Modul | Penerapan Nyata pada PilarMagang | Bukti / Lokasi File |
| :--- | :--- | :--- |
| **Modul 3 (Few-Shot Terkurasi)** | 3 contoh pasangan input–output terkurasi (`ASLI`, `PENOLAKAN`, `SCAM`) pada fitur Email serta 2 jangkar kalibrasi skor (CV Lemah vs CV Kuat) pada fitur CV. | `prompts/v2/`, `resources/prompts/` |
| **Modul 4 (Chain-of-Thought)** | Penalaran bertahap sebelum penetapan skor akhir (CV) dan kategori klasifikasi (Email) agar keputusan berbasis bukti dari input. | `prompts/v2/`, `app/Services/PilarMagangService.php` |
| **Modul 5 (Persona & Role)** | Instruksi peran khusus ATS/HRD kampus dan Analis Keamanan Rekrutmen dengan audiens mahasiswa, nada objektif, dan batasan anti-bias. | `prompts/v2/`, `resources/prompts/` |
| **Modul 9 (Multimodal Vision)** | Pembacaan langsung berkas gambar/dokumen CV serta screenshot pesan HRD dengan kompresi memori otomatis sebelum pengiriman Vision. | `app/Services/PilarMagangService.php`, `app/Filament/` |
| **Modul 10 (Evaluasi)** | Tabel `evaluation_logs` & Dashboard Widget mencatat validitas skema JSON, latensi, dan jumlah panggilan; disertai set uji sintetis. | `eval/testset.csv`, `routes/console.php`, `app/Models/EvaluationLog.php` |
| **Modul 11 (Keamanan Berlapis)** | L1 sanitasi input (batas 5.000 karakter), L2 pembatas tag input + pengulangan instruksi format, L3 *least privilege* (header `x-goog-api-key`), L4 validasi skema JSON + 1x *auto-retry*. | `app/Services/PilarMagangService.php`, `app/Filament/`, `docs/security-checklist.md` |
| **Modul 12 (Etika & Bias)** | Larangan menilai berdasarkan nama/gender/usia/foto/asal kampus, *disclaimer* *human-in-the-loop* di halaman form, dan audit bias. | `prompts/v2/`, `app/Filament/`, `docs/bias-audit.md` |
| **Modul 13 (Biaya & Keandalan)** | *Caching* 12 jam (hanya untuk output skema valid), *fallback* berjenjang antar-model Gemini Flash, pelacakan estimasi biaya token, dan *versioning* prompt. | `app/Services/PilarMagangService.php`, `prompts/CHANGELOG.md`, `docs/cost-estimate.md` |

---

## Struktur Repositori

```text
pilar-magang/
├── README.md                 # Panduan instalasi & reproduksibilitas dari nol
├── prompts/
│   ├── v1/                   # Arsip prompt awal (cv_extract, cv_review, email_check)
│   ├── v2/                   # Prompt aktif v2.0 (review_cv_v2.txt, cek_email_v2.txt)
│   └── CHANGELOG.md          # Catatan perubahan prompt & justifikasi teknis
├── app/                      # Kode sumber utama aplikasi Laravel
│   ├── Filament/             # CareerValidationResource.php, Pages, dan Dashboard
│   ├── Models/               # CareerValidation.php & EvaluationLog.php
│   └── Services/             # PilarMagangService.php (arsip pipeline v1.0)
├── database/migrations/      # Skema tabel career_validations & evaluation_logs
├── routes/console.php        # Perintah CLI evaluasi batch (eval:run v2) & audit bias
├── eval/
│   ├── samples/              # Berkas CV & tangkapan layar pesan HRD sintetis
│   ├── testset.csv           # Set uji sintetis berlabel (CV & Email HRD)
│   ├── results/              # Log hasil pengukuran v1 vs v2.0
│   └── regression.md         # Skenario wajib lulus pada setiap pembaruan prompt
├── docs/                     # laporan.md, security-checklist.md, bias-audit.md, cost-estimate.md
└── demo/video-link.md        # Tautan video demonstrasi aplikasi (5–8 menit)

> **Catatan Struktur (Bagian H):** Karena proyek ini dibangun menggunakan kerangka kerja **Laravel**, direktori `app/` berfungsi sebagai padanan dari direktori `src/` pada struktur wajib Bagian H (memuat seluruh *Models*, *Services*, *Filament Resources*, dan *Providers*).

---

## Prasyarat Sistem

Pastikan lingkungan lokal Anda memenuhi spesifikasi berikut sebelum melakukan instalasi:

- **PHP**: versi `^8.2`
- **Composer**: versi `^2.x`
- **Ekstensi PHP**: `intl` (wajib untuk Filament), `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo` (pastikan seluruh ekstensi aktif di `php.ini`).

---

## Langkah Instalasi & Konfigurasi

1. **Kloning repositori dan masuk ke direktori proyek:**
   ```bash
   git clone <repo-url> && cd pilar-magang
   ```

2. **Instal dependensi PHP dan buat *application key*:**
   ```bash
   composer install
   cp .env.example .env
   php artisan key:generate
   ```

3. **Konfigurasi file `.env`:**
   Buka file `.env`, pastikan koneksi database menggunakan SQLite, lalu isi kredensial dan model Gemini API yang digunakan:
   ```env
   DB_CONNECTION=sqlite

   GEMINI_API_KEY=masukkan_api_key_gemini_anda
   GEMINI_MODEL=gemini-3.8-flash
   ```
   *(Jika berkas `database/database.sqlite` belum tersedia otomatis saat migrasi, buat berkas kosong terlebih dahulu dengan `touch database/database.sqlite`).*

4. **Jalankan migrasi database, tautan penyimpanan publik, dan buat akun admin Filament:**
   ```bash
   php artisan migrate
   php artisan storage:link
   php artisan make:filament-user
   ```
   *(Ikuti petunjuk interaktif di terminal untuk mengisi nama, email, dan kata sandi akun admin).*

---

## Menjalankan & Menggunakan Aplikasi

1. Jalankan server pengembangan lokal Laravel:
   ```bash
   php artisan serve
   ```
2. Buka peramban dan masuk ke panel admin Filament melalui URL **`http://127.0.0.1:8000/admin`** menggunakan akun yang telah dibuat.
3. **Cara Penggunaan:** Setelah masuk ke dashboard, buka menu **Data Karier**, pilih fitur yang diinginkan (**AI Review & Skor CV ATS** atau **AI Klasifikasi Email / Pesan HRD**), unggah berkas CV/screenshot pesan HRD (atau tempelkan teks input beserta *Job Description*), lalu klik **Proses AI** untuk melihat hasil ekstraksi JSON, skor/klasifikasi, dan rekomendasi tindak lanjut.

---

## Pengujian & Sampel Data Sintetis

- **Lokasi Sampel Data Sintetis:**
  - Dataset uji terstruktur tersimpan di `eval/testset.csv`.
  - Berkas sampel sintetis siap unggah (gambar/PDF CV dan screenshot pesan HRD) tersimpan di direktori `eval/samples/` *(sesuaikan nama subfoldernya jika berbeda di repositori Anda)*.
  - Kasus uji wajib lulus terdokumentasi di `eval/regression.md`, dan hasil pengukuran tersimpan di `eval/results/`.
- **Menjalankan Set Uji Evaluasi:**
  Jalankan pengujian otomatis menggunakan perintah Artisan berikut:
  ```bash
  php artisan eval:run v2
  ```