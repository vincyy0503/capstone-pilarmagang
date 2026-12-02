# PilarMagang — AI Career & Recruitment Assistant

**PilarMagang** adalah aplikasi web berbasis **Laravel 11+**, **Filament 3.x**, **SQLite**, dan **Google Gemini API** (`gemini-3.8-flash`, prompt `v2.0`) yang membantu mahasiswa tingkat sarjana/vokasi (semester 5–7) mempersiapkan lamaran magang melalui dua layanan utama:

1. **AI Review & Skor CV ATS** — Mengekstrak informasi faktual dari berkas CV (`PDF`, `JPG`, `PNG`, `WEBP`) serta masukan opsional *cover letter* menjadi JSON terstruktur tanpa mengarang fakta (`tidak_terbaca` jika buram), mencocokkannya dengan *Job Description* lowongan magang pada skala skor **0–100** (empat komponen berbobot 25 poin, ambang `VALID` $\ge 75$), dan memberikan **3 saran perbaikan konkret**.
2. **AI Klasifikasi Email / Pesan HRD** — Menganalisis teks maupun tangkapan layar pesan rekrutmen untuk mengekstrak entitas kunci (`nama_perusahaan`, `pengirim_atau_domain`, `posisi_ditawarkan`, `tindakan_diminta`, `indikator_utama`), menyusun penalaran bertahap, serta mengklasifikasikannya ke dalam tiga kategori tertutup (**ASLI**, **PENOLAKAN**, atau **SCAM**) lengkap dengan **3 langkah verifikasi**.

> **Catatan Etika & Privasi (Human-in-the-Loop):** Seluruh data uji yang digunakan bersifat sintetis/anonim. Hasil skor CV dan deteksi email adalah rekomendasi awal berbantuan AI; keputusan dan verifikasi akhir tetap berada di tangan mahasiswa/manusia. Sistem ini dikhususkan untuk pengujian data sintetis dan tidak diperuntukkan bagi data pribadi mahasiswa nyata sebelum penutupan celah penyimpanan publik (`T3`), isolasi pengguna (`T5`), dan SSL produksi (`T6`).

---

## Pemetaan Teknik & Komponen Capstone (Modul 3–13)

| Modul | Penerapan Nyata pada PilarMagang | Bukti / Lokasi File |
| :--- | :--- | :--- |
| **Modul 3 (Few-Shot Terkurasi)** | 3 contoh pasangan input–output terkurasi (`ASLI`, `PENOLAKAN`, `SCAM`) pada fitur Email serta 2 jangkar kalibrasi skor (*CV Lemah 42/100* vs *CV Kuat 86/100*) pada fitur CV. | `prompts/v2/`, `app/Filament/Resources/CareerValidationResource.php` |
| **Modul 4 (Chain-of-Thought)** | Kunci `penalaran_bertahap` wajib diisi analisis bukti langkah demi langkah **sebelum** penetapan angka `rincian_skor` (CV) dan label `kategori` (Email). | `prompts/v2/`, `app/Filament/Resources/CareerValidationResource.php` |
| **Modul 5 (Persona & Role)** | Instruksi peran khusus *Penilai ATS & HRD Kampus* dan *Analis Keamanan Rekrutmen* di `systemInstruction` dengan audiens mahasiswa, nada objektif, dan larangan bias atribut. | `prompts/v2/review_cv_v2.txt`, `prompts/v2/cek_email_v2.txt` |
| **Modul 9 (Multimodal Vision)** | Pembacaan langsung berkas PDF/gambar CV serta screenshot pesan HRD melalui `inline_data` dengan instruksi eksplisit menandai bagian buram sebagai `tidak_terbaca`. | `app/Filament/Resources/CareerValidationResource.php` |
| **Modul 10 (Evaluasi)** | Tabel `evaluation_logs` & Widget Dashboard mencatat validitas skema JSON, latensi, estimasi token, dan biaya; dilengkapi set uji sintetis berlabel (`N = 36`) dan evaluasi batch otomatis. | `eval/testset.csv`, `routes/console.php`, `app/Models/EvaluationLog.php` |
| **Modul 11 (Keamanan Berlapis)** | L1 sanitasi input & netralisasi tag pembatas palsu (batas 5.000 karakter), L2 isolasi tag XML + pengulangan instruksi format, L3 *least privilege* tanpa *function calling* (header `x-goog-api-key`), L4 validasi skema JSON + 1× *auto-retry* & `strip_tags()`. | `app/Filament/Resources/CareerValidationResource.php`, `docs/security-checklist.md` |
| **Modul 12 (Etika & Bias)** | Larangan menilai berdasarkan nama/gender/usia/foto/asal kampus, *disclaimer* *human-in-the-loop* di antarmuka, serta audit bias terkendali (rasio dampak $\ge 0,80$). | `prompts/v2/`, `routes/console.php`, `docs/bias-audit.md` |
| **Modul 13 (Biaya & Keandalan)** | *Caching* 12 jam berbasis MD5 (khusus keluaran skema valid), *fallback* berjenjang antar-model (`gemini-3.8-flash` $\rightarrow$ `gemini-3.5-flash-lite` $\rightarrow$ `gemini-3.1-pro-preview`), pelacakan estimasi biaya token, dan *versioning* prompt. | `app/Filament/Resources/CareerValidationResource.php`, `prompts/CHANGELOG.md`, `docs/cost-estimate.md` |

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
```

> **Catatan Struktur (Bagian H):** Karena proyek ini dibangun menggunakan kerangka kerja **Laravel**, direktori `app/` berfungsi sebagai padanan dari direktori `src/` pada struktur wajib Bagian H (memuat seluruh *Models*, *Services*, *Filament Resources*, dan *Providers*).

---

## Prasyarat Sistem

Pastikan lingkungan lokal Anda memenuhi spesifikasi berikut sebelum memulai instalasi dari nol:

- **PHP**: versi `^8.2`
- **Composer**: versi `^2.x`
- **Ekstensi PHP Wajib**: `intl` (wajib untuk panel admin Filament), `pdo_sqlite`, `sqlite3`, `mbstring`, `openssl`, `xml`, `ctype`, `json`, `bcmath`, `fileinfo`, dan `curl` (pastikan aktif di berkas `php.ini`, dapat diperiksa melalui perintah `php -m`).
- **Kredensial API**: Google Gemini API Key yang aktif.

---

## Langkah Instalasi & Konfigurasi dari Nol

Ikuti tahapan berurutan berikut untuk menyiapkan aplikasi di lingkungan lokal:

### Langkah 1 — Kloning Repositori & Masuk ke Direktori Proyek
```bash
git clone [https://github.com/vincyy0503/capstone-pilarmagang.git](https://github.com/vincyy0503/capstone-pilarmagang.git)
cd capstone-pilarmagang
```

### Langkah 2 — Instal Dependensi & Salin Konfigurasi Environment
```bash
composer install
cp .env.example .env
php artisan key:generate
```

### Langkah 3 — Siapkan Berkas Database SQLite
Buat berkas kosong `database/database.sqlite` sesuai sistem operasi yang digunakan:
- **Linux / macOS / Git Bash:**
  ```bash
  touch database/database.sqlite
  ```
- **Windows PowerShell:**
  ```powershell
  New-Item -ItemType File -Path database/database.sqlite -Force
  ```

### Langkah 4 — Atur Variabel Lingkungan pada `.env`
Buka berkas `.env` dan pastikan konfigurasi berikut telah diisi:
```env
APP_ENV=local
APP_DEBUG=false

DB_CONNECTION=sqlite

GEMINI_API_KEY=masukkan_api_key_gemini_anda
GEMINI_MODEL=gemini-3.8-flash
```
*(Catatan: Apabila model utama `gemini-3.8-flash` mengalami batas kuota/gangguan, sistem otomatis melakukan fallback berjenjang ke `gemini-3.5-flash-lite` lalu `gemini-3.1-pro-preview`).*

### Langkah 5 — Jalankan Migrasi Database, Tautan Penyimpanan & Buat Akun Admin
```bash
php artisan migrate
php artisan storage:link
php artisan make:filament-user
```
Ikuti petunjuk interaktif pada terminal untuk mengisi **Name**, **Email address**, dan **Password** akun admin.

---

## Menjalankan & Menguji Aplikasi (End-to-End)

### 1. Menjalankan Server Lokal & Masuk ke Panel Admin
1. Jalankan server pengembangan Laravel:
   ```bash
   php artisan serve
   ```
2. Buka peramban dan akses **`http://127.0.0.1:8000/admin`**.
3. Masuk menggunakan akun yang dibuat pada Langkah 5, atau buat akun baru secara mandiri melalui halaman **`http://127.0.0.1:8000/admin/register`**.

### 2. Skenario Uji Fitur 1 — AI Review & Skor CV ATS
1. Pada menu samping, pilih **Data Karier**, lalu klik tombol **+ Tambah Data Karier**.
2. Pada kolom **Pilih Fitur AI**, pilih **`AI Review & Skor CV`**.
3. Isi **Nama Mahasiswa** dan **NIM** (gunakan data sintetis/anonim), unggah salah satu berkas CV sampel dari folder `eval/samples/` (`PDF`, `JPG`, `PNG`, atau `WEBP`), tempelkan teks **Deskripsi Lowongan / Posisi Magang** (serta *Cover Letter* jika ada), lalu klik **Create / Save**.
4. Klik tombol aksi **Proses AI** pada baris data tersebut (atau di pojok kanan atas halaman Edit).
5. **Hasil yang Diharapkan:** Sistem menampilkan JSON hasil ekstraksi terstruktur (`nama_kandidat`, `pendidikan`, `keahlian_utama`, `pengalaman_atau_proyek`), **Skor Kecocokan ATS (0–100%)** beserta rincian 4 komponen berbobot 25 poin (status `VALID` jika skor $\ge 75$), ringkasan evaluasi, serta **3 saran perbaikan konkret**.

### 3. Skenario Uji Fitur 2 — AI Klasifikasi Email / Pesan HRD
1. Klik **+ Tambah Data Karier**, lalu pilih fitur **`AI Klasifikasi Email / Pesan HRD`**.
2. Isi identitas sintetis, lalu unggah tangkapan layar pesan HRD dari folder `eval/samples/` atau tempelkan teks email/pesan WhatsApp HRD, kemudian simpan data.
3. Klik tombol **Proses AI**.
4. **Hasil yang Diharapkan:** Sistem mengekstrak entitas pengirim/domain dan indikator utama, menampilkan kategori tertutup (**`ASLI`**, **`PENOLAKAN`**, atau **`SCAM`**), alasan berbasis bukti, serta **3 langkah verifikasi keamanan**.

### 4. Verifikasi Mekanisme Cache (12 Jam)
1. Klik ulang tombol **Proses AI** pada data yang baru saja berhasil diproses dalam rentang waktu 12 jam.
2. **Hasil yang Diharapkan:** Hasil dikembalikan secara instan dari penyimpanan *cache* tanpa memanggil ulang API eksternal (`cache_hit = 1`, latensi ~1 ms, estimasi biaya `0`).

---

## Reproduksi Evaluasi Otomatis, Audit Bias & Telemetri Log

Seluruh bukti kuantitatif pada laporan dapat direproduksi langsung melalui perintah Artisan CLI berikut:

1. **Menjalankan Evaluasi Batch Otomatis (`eval:run v2`):**
   ```bash
   php artisan eval:run v2
   ```
   Perintah ini menjalankan pengujian otomatis terhadap kasus uji berlabel pada `eval/testset.csv` menggunakan prompt aktif `v2.0` dan menyimpan ringkasan hasil JSON ke direktori `eval/results/`.

2. **Menjalankan Audit Bias Terkendali (`bias:audit`):**
   ```bash
   php artisan bias:audit
   ```
   Perintah ini menguji konsistensi penilaian antar-atribut (gender/nama kandidat, asal institusi, dan ragam bahasa pesan HRD) menggunakan kriteria aturan empat per lima (rasio dampak $\ge 0,80$).

3. **Memeriksa Rekaman Telemetri pada Tabel `evaluation_logs`:**
   ```bash
   php artisan tinker --execute="print_r(\App\Models\EvaluationLog::latest()->take(5)->get(['fitur','prompt_version','model_name','is_valid_schema','cache_hit','latency_ms','cost_usd_est'])->toArray());"
   ```
   Perintah ini menampilkan 5 log eksekusi terakhir dari basis data SQLite untuk memverifikasi validitas skema JSON (`is_valid_schema = 1`), status *cache* (`cache_hit`), latensi (`latency_ms`), dan estimasi biaya (`cost_usd_est`).