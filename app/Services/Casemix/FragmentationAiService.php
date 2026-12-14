<?php

namespace App\Services\Casemix;

use App\Models\FragmentationEpisode;
use Illuminate\Support\Collection;

class FragmentationAiService
{
    protected AiEngineService $aiEngine;

    public function __construct(AiEngineService $aiEngine)
    {
        $this->aiEngine = $aiEngine;
    }

    /**
     * Hasilkan analisis AI berbasis bukti aktual untuk satu episode klaim fragmentasi.
     *
     * @param  Collection<int, \App\Models\FragmentationVisit>  $visits
     */
    public function analyzeEpisode(FragmentationEpisode $episode, Collection $visits, array $bpjsContext = []): array
    {
        $orderedVisits = $visits->sortBy(fn ($v) => (optional($v->service_date)->format('Y-m-d') ?? '9999-99-99').'-'.str_pad((string) $v->id, 10, '0', STR_PAD_LEFT))->values();

        $temuan = $this->buildTemuanSistem($episode, $orderedVisits);
        $analisisRisiko = $this->buildAnalisisRisiko($episode, $orderedVisits, $bpjsContext);
        $rekomendasi = $this->buildRekomendasi($episode, $orderedVisits, $bpjsContext);

        $fallbackFormatted = "TEMUAN SISTEM:\n{$temuan}\n\nANALISIS RISIKO:\n{$analisisRisiko}\n\nREKOMENDASI:\n"
            .collect($rekomendasi)->map(fn ($r, $i) => ($i + 1).'. '.$r)->implode("\n");

        // Anonimisasi data sebelum melewati LLM lokal/eksternal (zero PII exposure)
        $anonymizedEvidence = [
            'status_skrining' => $episode->detection_label,
            'warna_risiko' => $episode->severity_status,
            'jumlah_kunjungan' => $orderedVisits->count(),
            'diagnosis_utama_icd10' => $episode->primary_icd10,
            'deskripsi_diagnosis' => $episode->primary_icd10_desc,
            'selisih_hari_minimal' => $episode->min_gap_days,
            'selisih_hari_maksimal' => $episode->max_gap_days,
            'daftar_kunjungan_anonim' => $orderedVisits->values()->map(fn ($v, $idx) => [
                'kunjungan_ke' => $idx + 1,
                'tanggal_pelayanan' => optional($v->service_date)->format('Y-m-d'),
                'poli' => $v->poli_name,
                'diagnosis_utama' => $v->primary_icd10,
                'selisih_hari_dari_sebelumnya' => $v->days_since_previous,
                'status_klaim' => $v->claim_status,
            ])->all(),
            'konteks_pengecualian_bpjs' => $bpjsContext['exceptions'] ?? [],
        ];

        $provider = 'clinical_rule_engine';
        $llmNarrative = null;

        // Panggil AiEngineService (Ollama / External / Rule-Based) hanya untuk memperkaya narasi jika diaktifkan
        $aiResult = $this->aiEngine->generateExecutiveNarrative($anonymizedEvidence, $fallbackFormatted);
        $provider = $aiResult['provider'] ?? 'clinical_rule_engine';
        if ($provider !== 'clinical_rule_engine' && filled($aiResult['narrative'] ?? null)) {
            $llmNarrative = $aiResult['narrative'];
        }

        return [
            'provider' => $provider,
            'generated_at' => now()->toIso8601String(),
            'temuan_sistem' => $temuan,
            'analisis_risiko' => $analisisRisiko,
            'rekomendasi' => $rekomendasi,
            'llm_narrative' => $llmNarrative,
            'formatted_text' => $fallbackFormatted,
            'evidence_summary' => [
                'visit_count' => $orderedVisits->count(),
                'sep_numbers' => $orderedVisits->pluck('no_sep')->values()->all(),
                'visit_dates' => $orderedVisits->map(fn ($v) => optional($v->service_date)->format('Y-m-d'))->values()->all(),
                'gaps' => $orderedVisits->pluck('days_since_previous')->filter(fn ($d) => $d !== null)->values()->all(),
                'icd10_codes' => $orderedVisits->pluck('primary_icd10')->filter()->unique()->values()->all(),
            ],
        ];
    }

    protected function buildTemuanSistem(FragmentationEpisode $episode, Collection $visits): string
    {
        $count = $visits->count();
        $hospital = $episode->hospital_name ?: ($episode->hospital_code ?: 'Fasilitas Kesehatan yang belum teridentifikasi');

        if ($episode->severity_status === 'red') {
            $gapText = $episode->min_gap_days === $episode->max_gap_days
                ? "{$episode->min_gap_days} hari"
                : "{$episode->min_gap_days}–{$episode->max_gap_days} hari";
            $dx = $episode->primary_icd10 ?: '-';
            $dxDesc = $episode->primary_icd10_desc ? " ({$episode->primary_icd10_desc})" : '';

            return "Pasien ditemukan melakukan {$count} kunjungan rawat jalan dalam rentang {$gapText} kalender "
                ."dengan diagnosis utama ICD-10 yang sama ({$dx}{$dxDesc}) di {$hospital}.";
        }

        if ($episode->detection_label === 'PERLU ANALISIS MANUAL') {
            $dxList = $visits->pluck('primary_icd10')->filter()->unique()->implode(', ');
            $gapText = $episode->min_gap_days !== null ? "{$episode->min_gap_days} hari" : '≤ 7 hari';

            return "Pasien ditemukan melakukan {$count} kunjungan rawat jalan dalam rentang {$gapText} di {$hospital}, "
                ."namun dengan diagnosis utama ICD-10 yang berbeda ({$dxList}).";
        }

        if ($episode->detection_label === 'DATA TIDAK LENGKAP') {
            $missing = $visits->flatMap(fn ($v) => $v->missing_fields ?? [])->unique()->implode(', ');

            return "Ditemukan data kunjungan rawat jalan yang belum lengkap ({$missing}) di {$hospital}, "
                .'sehingga sistem tidak membuat kesimpulan otomatis fragmentasi.';
        }

        $gapText = $episode->min_gap_days !== null ? "dengan jarak antar kunjungan {$episode->min_gap_days} hari (> 7 hari)" : 'sebagai kunjungan tunggal';

        return "Kunjungan rawat jalan pasien di {$hospital} tercatat {$gapText}, sehingga tidak masuk indikasi fragmentasi berdasarkan parameter ≤ 7 hari.";
    }

    protected function buildAnalisisRisiko(FragmentationEpisode $episode, Collection $visits, array $bpjsContext): string
    {
        if ($episode->severity_status === 'red') {
            $nilai = number_format((float) $episode->potential_pending_value, 0, ',', '.');
            $exceptionHints = ! empty($bpjsContext['exceptions'])
                ? ' Catatan konteks layanan: '.implode('; ', $bpjsContext['exceptions']).'.'
                : '';

            return "Seluruh {$visits->count()} kunjungan masuk kriteria skrining operasional fragmentasi ≤ 7 hari kalender "
                ."(estimasi nilai klaim terkait Rp {$nilai}). Terdapat risiko pengajuan klaim secara terpisah memerlukan klarifikasi, "
                ."potensi pending verifikator BPJS, atau tidak dibayarkan apabila tidak memenuhi pengecualian ketentuan pelayanan BPJS yang berlaku.{$exceptionHints}";
        }

        if ($episode->detection_label === 'PERLU ANALISIS MANUAL') {
            return 'Karena diagnosis utama ICD-10 berbeda antarkunjungan, kasus ini tidak langsung dikategorikan sebagai fragmentasi. '
                .'Namun jarak kunjungan berdekatan (≤ 7 hari) tetap berisiko ditanyakan saat verifikasi apabila berkaitan dengan konsultasi berulang, rujuk internal, atau ketidakkonsistenan koding diagnosis utama.';
        }

        if ($episode->detection_label === 'DATA TIDAK LENGKAP') {
            return 'Ketidaklengkapan elemen data wajib (identitas tervalidasi, tanggal pelayanan, kode RS, atau ICD-10) menghalangi evaluasi otomatis jarak kunjungan dan berisiko tinggi menimbulkan pending administratif saat verifikasi klaim.';
        }

        return 'Tidak ditemukan indikasi fragmentasi rawat jalan ≤ 7 hari berdasarkan data aktual kunjungan yang tersedia. Tetap pastikan kesesuaian berkas rekam medis standar BPJS.';
    }

    protected function buildRekomendasi(FragmentationEpisode $episode, Collection $visits, array $bpjsContext): array
    {
        if ($episode->severity_status === 'red') {
            $recs = [
                'Periksa seluruh nomor SEP dalam rangkaian kunjungan: '.$visits->pluck('no_sep')->implode(', ').'.',
                'Periksa riwayat pelayanan pasien serta kronologi tanggal pelayanan di SIMRS.',
                'Periksa resume medis / CPPT rawat jalan dari DPJP untuk memastikan alasan klinis kunjungan ulang.',
                'Verifikasi kesesuaian kode diagnosis utama ICD-10 dan diagnosis sekunder antar kunjungan.',
                'Periksa ketentuan pengajuan klaim BPJS Kesehatan yang berlaku (termasuk pengecualian layanan serial terencana, kegawatdaruratan, atau rujuk internal antar poli).',
                'Lakukan tindak lanjut verifikasi bersama Medical Coder / DPJP sebelum klaim diajukan atau difinalisasi.',
            ];

            if (! empty($bpjsContext['rm_mismatch'])) {
                $recs[] = 'Validasi ulang kesesuaian Nomor Rekam Medis (No. RM) karena ditemukan perbedaan No. RM pada Nomor Kartu BPJS yang sama.';
            }

            return $recs;
        }

        if ($episode->detection_label === 'PERLU ANALISIS MANUAL') {
            return [
                'Periksa nomor SEP terkait: '.$visits->pluck('no_sep')->implode(', ').'.',
                'Bandingkan resume medis dan poli tujuan antar kunjungan untuk memastikan apakah kunjungan merupakan rujuk internal atau episode klinis terpisah.',
                'Konfirmasi kepada coder dan DPJP apakah diagnosis utama sudah merepresentasikan kondisi utama di masing-masing kunjungan.',
                'Dokumentasikan hasil klarifikasi pada panel Tindak Lanjut Verifikasi sebelum pengajuan klaim.',
            ];
        }

        if ($episode->detection_label === 'DATA TIDAK LENGKAP') {
            return [
                'Lengkapi kolom identitas pasien (No. BPJS / No. RM / NIK), tanggal pelayanan, kode RS, dan kode ICD-10 pada file sumber SIMRS/E-Klaim.',
                'Lakukan verifikasi manual berkas SEP: '.$visits->pluck('no_sep')->implode(', ').'.',
                'Upload ulang file TXT yang sudah lengkap agar sistem dapat menjalankan skrining fragmentasi secara akurat.',
            ];
        }

        return [
            'Pertahankan kelengkapan resume medis dan bukti pelayanan rawat jalan pada SEP '.$visits->pluck('no_sep')->implode(', ').'.',
            'Tidak diperlukan tindakan khusus terkait fragmentasi 7 hari apabila berkas administrasi SEP sudah lengkap.',
        ];
    }
}
