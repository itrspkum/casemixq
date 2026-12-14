<?php

namespace App\Exports;

use App\Models\FragmentationEpisode;
use App\Models\FragmentationVisit;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class FragmentationReportExport implements WithMultipleSheets
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function sheets(): array
    {
        return [
            new FragmentationSummarySheet($this->filters),
            new FragmentationEpisodesSheet($this->filters),
            new FragmentationVisitsSheet($this->filters),
        ];
    }
}

class FragmentationSummarySheet implements FromCollection, WithHeadings, WithTitle
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function title(): string
    {
        return 'Ringkasan Pemeriksaan';
    }

    public function headings(): array
    {
        return ['Metrik Pemeriksaan Klaim Fragmentasi BPJS', 'Nilai'];
    }

    public function collection(): Collection
    {
        $visitQuery = FragmentationVisit::query()->where('jenis_pelayanan', 'RJ');
        if (! empty($this->filters['date_from'])) {
            $visitQuery->whereDate('service_date', '>=', $this->filters['date_from']);
        }
        if (! empty($this->filters['date_to'])) {
            $visitQuery->whereDate('service_date', '<=', $this->filters['date_to']);
        }

        $visits = $visitQuery->get();
        $periode = (! empty($this->filters['date_from']) || ! empty($this->filters['date_to']))
            ? ($this->filters['date_from'] ?? 'Awal').' s/d '.($this->filters['date_to'] ?? 'Sekarang')
            : 'Seluruh Periode';

        return collect([
            ['Periode Pemeriksaan', $periode],
            ['Tanggal Cetak Laporan', now()->format('d-m-Y H:i:s')],
            ['Jumlah Pasien Diperiksa', $visits->pluck('patient_identity_key')->unique()->count()],
            ['Total Kunjungan Rawat Jalan', $visits->count()],
            ['Jumlah Kunjungan Berulang (Episode >= 2)', $visits->whereNotNull('days_since_previous')->where('days_since_previous', '<=', 7)->count()],
            ['Jumlah Indikasi Fragmentasi <= 7 Hari (Kunjungan Merah)', $visits->where('status_color', 'red')->count()],
            ['Indikasi Fragmentasi 0-3 Hari', $visits->where('detection_category', 'indikasi_kuat_1_3')->whereNotNull('days_since_previous')->count()],
            ['Indikasi Fragmentasi 4-7 Hari', $visits->where('detection_category', 'indikasi_kuat_4_7')->whereNotNull('days_since_previous')->count()],
            ['Kunjungan Memerlukan Verifikasi (Kuning)', $visits->where('status_color', 'yellow')->count()],
            ['Potensi Nilai Klaim Terindikasi (Rp)', (float) $visits->where('status_color', 'red')->sum('claim_value')],
        ]);
    }
}

class FragmentationEpisodesSheet implements FromCollection, WithHeadings, WithTitle
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function title(): string
    {
        return 'Daftar Episode & Tindak Lanjut';
    }

    public function headings(): array
    {
        return [
            'Kode Episode',
            'Pasien (Masked)',
            'No. Kartu BPJS (Masked)',
            'No. RM (Masked)',
            'Rumah Sakit',
            'Diagnosis Utama (ICD-10)',
            'Tanggal Awal',
            'Tanggal Akhir',
            'Jumlah Kunjungan',
            'Selisih Min (Hari)',
            'Status Deteksi',
            'Status Verifikasi',
            'Hasil Verifikasi',
            'Nama Petugas',
            'Tanggal Pemeriksaan',
            'Catatan Verifikator',
            'Rekomendasi Sistem',
        ];
    }

    public function collection(): Collection
    {
        $query = FragmentationEpisode::query()->with('visits')->orderByRaw("FIELD(severity_status, 'red', 'yellow', 'green')")->latest('last_visit_date');

        if (! empty($this->filters['date_from'])) {
            $query->whereDate('last_visit_date', '>=', $this->filters['date_from']);
        }
        if (! empty($this->filters['date_to'])) {
            $query->whereDate('first_visit_date', '<=', $this->filters['date_to']);
        }
        if (! empty($this->filters['status_color'])) {
            $query->where('severity_status', $this->filters['status_color']);
        }

        return $query->get()->map(function (FragmentationEpisode $ep) {
            $recs = $ep->ai_analysis['rekomendasi'] ?? [];

            return [
                $ep->episode_code,
                $ep->patient_name_masked ?: '-',
                $ep->no_peserta_masked ?: '-',
                $ep->patient_mrn_masked ?: '-',
                $ep->hospital_name ?: ($ep->hospital_code ?: '-'),
                $ep->primary_icd10 ?: '-',
                optional($ep->first_visit_date)->format('Y-m-d') ?? '-',
                optional($ep->last_visit_date)->format('Y-m-d') ?? '-',
                $ep->visit_count,
                $ep->min_gap_days ?? '-',
                $ep->detection_label,
                $ep->verification_status_label,
                $ep->verification_result ?: '-',
                $ep->verifier_name ?: '-',
                optional($ep->verified_at)->format('Y-m-d H:i') ?? '-',
                $ep->verifier_notes ?: '-',
                is_array($recs) ? implode(' | ', $recs) : (string) $recs,
            ];
        });
    }
}

class FragmentationVisitsSheet implements FromCollection, WithHeadings, WithTitle
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function title(): string
    {
        return 'Rincian Kunjungan SEP';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'Pasien (Masked)',
            'No. BPJS (Masked)',
            'No. RM (Masked)',
            'Rumah Sakit',
            'Tanggal Kunjungan',
            'Poli',
            'Dokter (DPJP)',
            'Diagnosis Utama',
            'Diagnosis Sekunder',
            'SEP Sebelumnya',
            'Selisih Hari',
            'Warna Status',
            'Kategori Deteksi',
            'Status Verifikasi Episode',
            'Hasil Verifikasi',
            'Keterangan / Rekomendasi',
        ];
    }

    public function collection(): Collection
    {
        $query = FragmentationVisit::with('episode')
            ->orderByRaw("FIELD(status_color, 'red', 'yellow', 'green')")
            ->orderByDesc('service_date');

        if (! empty($this->filters['date_from'])) {
            $query->whereDate('service_date', '>=', $this->filters['date_from']);
        }
        if (! empty($this->filters['date_to'])) {
            $query->whereDate('service_date', '<=', $this->filters['date_to']);
        }
        if (! empty($this->filters['status_color'])) {
            $query->where('status_color', $this->filters['status_color']);
        }
        if (! empty($this->filters['diagnosis'])) {
            $query->where('primary_icd10', 'like', '%'.$this->filters['diagnosis'].'%');
        }
        if (! empty($this->filters['poli'])) {
            $query->where('poli_name', $this->filters['poli']);
        }

        return $query->get()->map(function (FragmentationVisit $v) {
            return [
                $v->no_sep,
                $v->patient_name_masked ?: '-',
                $v->no_peserta_masked ?: '-',
                $v->patient_mrn_masked ?: '-',
                $v->hospital_name ?: ($v->hospital_code ?: '-'),
                optional($v->service_date)->format('Y-m-d') ?? '-',
                $v->poli_name ?: '-',
                $v->dpjp_name ?: '-',
                $v->primary_icd10 ?: '-',
                implode('; ', $v->secondary_icd10_list ?? []),
                $v->previous_no_sep ?: '-',
                $v->days_since_previous !== null ? $v->days_since_previous.' hari' : '-',
                strtoupper($v->status_color),
                $v->detection_category,
                optional($v->episode)->verification_status_label ?? '-',
                optional($v->episode)->verification_result ?: '-',
                $v->detection_reason ?: '-',
            ];
        });
    }
}
