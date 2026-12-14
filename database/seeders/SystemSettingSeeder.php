<?php

namespace Database\Seeders;

use App\Models\SystemSetting;
use Illuminate\Database\Seeder;

class SystemSettingSeeder extends Seeder
{
    public function run(): void
    {
        $defaults = [
            ['hospital_name', 'RSUD Harapan Nusantara', 'hospital', false, 'Nama resmi rumah sakit pada laporan'],
            ['hospital_code', '3171001', 'hospital', false, 'Kode Faskes BPJS / Kemenkes'],
            ['hospital_class', 'C', 'hospital', false, 'Kelas Rumah Sakit (A/B/C/D)'],
            ['hospital_regional', '1', 'hospital', false, 'Regional Tarif INA-CBG (1-5)'],
            ['ai_mode', 'hybrid_local', 'ai', false, 'Mode AI: rule_based, ollama, hybrid_local, external_api'],
            ['ollama_endpoint', 'http://127.0.0.1:11434', 'ai', false, 'URL server Ollama lokal rumah sakit'],
            ['ollama_model', 'llama3.1:8b', 'ai', false, 'Model Ollama lokal yang digunakan'],
            ['ollama_timeout', '25', 'ai', false, 'Batas waktu koneksi Ollama (detik)'],
            ['external_ai_enabled', '0', 'ai', false, 'Aktifkan API AI eksternal opsional'],
            ['external_ai_endpoint', '', 'ai', false, 'Endpoint API AI eksternal (OpenAI-compatible)'],
            ['external_ai_model', 'gpt-4o-mini', 'ai', false, 'Model AI eksternal'],
            ['external_ai_api_key', '', 'ai', true, 'API Key terenkripsi untuk AI eksternal'],
            ['anonymize_before_external_ai', '1', 'security', false, 'Wajib samarkan identitas pasien (SEP/Nama/No Kartu) sebelum kirim ke AI eksternal'],
            ['auto_backup_enabled', '1', 'security', false, 'Backup database otomatis sebelum proses besar'],
            ['purification_saturday_holiday', '0', 'purification', false, 'Anggap hari Sabtu sebagai hari libur layanan poliklinik pada modul Purifikasi'],
        ];

        foreach ($defaults as [$key, $value, $group, $encrypt, $desc]) {
            if (! SystemSetting::where('key', $key)->exists()) {
                SystemSetting::setValue($key, $value, $group, $encrypt, $desc);
            }
        }
    }
}
