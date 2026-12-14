<?php

namespace App\Exports;

use App\Models\ClaimPurification;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class PurificationReportExport implements FromCollection, WithHeadings, WithTitle
{
    protected array $filters;

    public function __construct(array $filters = [])
    {
        $this->filters = $filters;
    }

    public function title(): string
    {
        return 'Purifikasi Klaim BPJS';
    }

    public function headings(): array
    {
        return [
            'No. SEP',
            'Tanggal Terbit SEP',
            'Jenis Pelayanan',
            'Poli / Unit',
            'Dokter DPJP',
            'ICD-10 Utama',
            'Skor Kebersihan (0-100)',
            'Status Purifikasi',
            'Duplikasi?',
            'Tidak Lengkap?',
            'SEP Hari Libur?',
            'Keterangan Hari Libur',
            'Rincian Temuan Kebersihan',
            'Rekomendasi Perbaikan',
            'Status Tindak Lanjut',
            'Petugas Pemeriksa',
            'Catatan Verifikator',
        ];
    }

    public function collection(): Collection
    {
        $query = ClaimPurification::with('claim')
            ->orderBy('cleanliness_score')
            ->orderBy('id');

        if (! empty($this->filters['issue_category'])) {
            switch ($this->filters['issue_category']) {
                case 'duplicate':
                    $query->where('is_duplicate', true);
                    break;
                case 'incomplete':
                    $query->where('is_incomplete', true);
                    break;
                case 'holiday':
                    $query->where('is_holiday_sep', true);
                    break;
                case 'clean':
                    $query->where('purification_status', 'BERSIH');
                    break;
            }
        }
        if (! empty($this->filters['purification_status'])) {
            $query->where('purification_status', $this->filters['purification_status']);
        }
        if (! empty($this->filters['followup_status'])) {
            $query->where('followup_status', $this->filters['followup_status']);
        }

        return $query->get()->map(function (ClaimPurification $p) {
            return [
                $p->no_sep,
                optional($p->sep_issue_date)->format('Y-m-d') ?? '-',
                optional($p->claim)->jenis_pelayanan ?? '-',
                optional($p->claim)->poli_name ?? '-',
                optional($p->claim)->dpjp_name ?? '-',
                optional($p->claim)->primary_icd10 ?? '-',
                $p->cleanliness_score,
                ClaimPurification::STATUSES[$p->purification_status] ?? $p->purification_status,
                $p->is_duplicate ? 'YA ('.($p->duplicate_type ?? 'duplikat').')' : 'TIDAK',
                $p->is_incomplete ? 'YA' : 'TIDAK',
                $p->is_holiday_sep ? 'YA' : 'TIDAK',
                $p->holiday_name ?: '-',
                implode(' | ', $p->issues ?? []),
                implode(' | ', $p->recommendations ?? []),
                $p->followup_status_label,
                $p->verifier_name ?: '-',
                $p->verifier_notes ?: '-',
            ];
        });
    }
}
