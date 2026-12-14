@extends('layouts.app')

@section('title', 'Analisis INA-CBG & Severity')
@section('page-title', 'Analisis Grouping INA-CBG & Severity Level')
@section('page-subtitle', 'Distribusi Case-Mix Group (CMG), severity level I-III, dan deteksi kebutuhan re-grouping')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Distribusi Severity Level</h6>
            <table class="table table-sm small mb-0">
                <thead class="table-light">
                    <tr><th>Severity</th><th class="text-end">Jumlah</th><th class="text-end">Rata LOS</th><th class="text-end">Total Nilai</th></tr>
                </thead>
                <tbody>
                    @forelse($severitySummary as $s)
                        <tr>
                            <td class="fw-bold">Level {{ $s->severity_level }}</td>
                            <td class="text-end">{{ $s->total }}</td>
                            <td class="text-end">{{ number_format($s->avg_los, 1) }} hr</td>
                            <td class="text-end">Rp {{ number_format($s->total_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Distribusi Case-Mix Group (CMG)</h6>
            <table class="table table-sm small mb-0">
                <thead class="table-light">
                    <tr><th>CMG</th><th>Deskripsi Kelompok</th><th class="text-end">Klaim</th><th class="text-end">Total Nilai (Rp)</th></tr>
                </thead>
                <tbody>
                    @forelse($cmgSummary as $c)
                        <tr>
                            <td><span class="badge bg-dark">{{ $c->cmg_code ?: '-' }}</span></td>
                            <td>{{ $c->cmg_desc ?: 'Lainnya' }}</td>
                            <td class="text-end">{{ $c->total }}</td>
                            <td class="text-end fw-semibold">{{ number_format($c->total_value, 0, ',', '.') }}</td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada data.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Klaim Perlu Review / Re-Grouping INA-CBG</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover small align-middle">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>INA-CBG Saat Ini</th>
                    <th>Saran Review</th>
                    <th>Status</th>
                    <th>Catatan Grouper</th>
                    <th class="text-end">Potensi Selisih</th>
                </tr>
            </thead>
            <tbody>
                @forelse($groupingReviews as $g)
                    <tr>
                        <td>
                            <a href="{{ route('analysis.show', $g->claim_id) }}" class="fw-bold text-decoration-none">{{ optional($g->claim)->no_sep }}</a>
                            <div class="text-muted">{{ optional($g->claim)->patient_name_masked ?: '-' }} | {{ optional($g->claim)->dpjp_name ?: '-' }}</div>
                        </td>
                        <td>{{ $g->inacbg_code ?: 'UNGROUPED' }} (Sev {{ $g->severity_level }})</td>
                        <td class="text-primary fw-bold">{{ $g->suggested_inacbg_code ?: '-' }} @if($g->suggested_severity_level) (Sev {{ $g->suggested_severity_level }}) @endif</td>
                        <td><span class="badge bg-warning text-dark">{{ strtoupper($g->grouping_match_status) }}</span></td>
                        <td>{{ $g->grouper_notes }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format(optional(optional($g->claim)->financialAnalysis)->potential_after_verification ?? 0, 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Semua grouping telah sesuai atau belum ada data.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $groupingReviews->links() }}
</div>
@endsection
