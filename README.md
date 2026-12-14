# AI Casemix Intelligence
**BPJS Claim Analysis, Pending Prediction & Revenue Optimization System**

Aplikasi web berbasis Laravel 12 untuk membantu Tim Casemix, Medical Coder, Verifikator Internal, dan Direksi Rumah Sakit menganalisis klaim BPJS secara otomatis dari file TXT ekspor E-Klaim / INA-CBG.

## Fitur Utama
1. **Smart TXT Parser INA-CBG**: Deteksi encoding (UTF-8, BOM, Windows-1252), delimiter (`Tab`, `|`, `;`, `,`), struktur, versi, preview isi file, pencegahan duplikasi SHA-256, dan *Manual Column Mapping Wizard* jika format belum dikenal.
2. **AI Claim Analyzer (14 Dimensi)**: Audit diagnosis utama/sekunder, potensi komorbiditas/komplikasi, prosedur belum terkode, kesesuaian ICD-10/ICD-9-CM, grouping INA-CBG, severity, undercoding, overcoding, dan tarif.
3. **Pending Prediction Engine (12 Kategori)**: Skor risiko 0-100 (`RENDAH`, `SEDANG`, `TINGGI`, `SANGAT_TINGGI`) dengan pemisahan tegas antara **Prediksi AI** vs **Pending Aktual** serta status **PERLU VERIFIKASI REKAM MEDIS**.
4. **Revenue Optimization & 3 Skenario Legal**: Perhitungan skenario Konservatif, Moderat, dan Potensial Setelah Verifikasi berbasis tarif resmi dan grouper tanpa manipulasi klaim.
5. **Claim Optimization Strategy (10 Dimensi)** & **Casemix Improvement Plan (Action Plan)**.
6. **Generate AI Casemix Report**: Laporan otomatis **PDF 12 Halaman** untuk Direksi RS dan **Excel Multi-Sheet (.xlsx)**.
7. **AI Engine Modular**: Mendukung **Ollama lokal** (direkomendasikan untuk privasi RS), API AI eksternal opsional dengan penyamaran identitas pasien, dan *fallback* otomatis ke Rule Engine Klinis lokal.

## Menjalankan di Server Lokal Windows (XAMPP PHP 8.3)
1. Pastikan MySQL/MariaDB aktif di XAMPP Control Panel.
2. Jalankan migrasi & seeder (bila belum):
   ```powershell
   C:\xampp\php83\php.exe artisan migrate --seed
   ```
3. Jalankan `start-casemix.bat` atau:
   ```powershell
   C:\xampp\php83\php.exe artisan serve --host=0.0.0.0 --port=8090
   ```
4. Buka browser ke `http://127.0.0.1:8090`.
5. File contoh TXT siap uji tersedia di `storage/app/samples/sample_eklaim_v5_tab.txt` dan `storage/app/samples/sample_simrs_pipe.txt`.

## Akun Operasional Bawaan (Password: `password123`)
- **Casemix**: `casemix@casemix.rs`
- **Coder**: `coder@casemix.rs`
- **Verifikator**: `verifikator@casemix.rs`
- **Direksi**: `direksi@casemix.rs`
- **Admin**: `admin@casemix.rs`
