@extends('layouts.app')

@section('title', 'Prediksi Risiko Pending')
@section('page-title', 'Mesin Prediksi Potensi Pending Klaim BPJS')
@section('page-subtitle', 'Membedakan secara tegas antara Prediksi AI berbasis struktur TXT dengan Pending Aktual — wajib verifikasi rekam medis')

@section('content')
<div class="alert alert-info border-0 shadow-sm small mb-4">
    <i class="bi bi-info-circle-fill me-2"></i>
    <strong>Catatan Kepatuhan Casemix:</strong> Prediksi AI tidak menyatakan klaim pasti pending. Jika berkas rekam medis belum diunggah/diverifikasi, sistem menampilkan status <strong>PERLU VERIFIKASI REKAM MEDIS</strong>.
</div>

<!-- 4 Risk Tiers -->
<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card kpi-card p-3 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">RISIKO RENDAH (0-30)</div>
            <div class="fs-3 fw-bold text-success">{{ $tierCounts['RENDAH'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">RISIKO SEDANG (31-60)</div>
            <div class="fs-3 fw-bold text-warning-emphasis">{{ $tierCounts['SEDANG'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 border-start border-4 border-orange" style="border-left-color:#f97316!important;">
            <div class="small text-muted fw-semibold">RISIKO TINGGI (61-80)</div>
            <div class="fs-3 fw-bold" style="color:#c2410c;">{{ $tierCounts['TINGGI'] ?? 0 }}</div>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">SANGAT TINGGI (81-100)</div>
            <div class="fs-3 fw-bold text-danger">{{ $tierCounts['SANGAT_TINGGI'] ?? 0 }}</div>
            <small class="text-muted">Pending Aktual TXT: {{ $actualCount }} klaim</small>
        </div>
    </div>
</div>

<!-- Filter & 12-Category Breakdown -->
<div class="row g-3 mb-4">
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Sebaran 12 Kategori Risiko Pending</h6>
            <div class="list-group list-group-flush small">
                @forelse($categoryBreakdown as $cat)
                    <div class="list-group-item px-0 d-flex justify-content-between align-items-center">
                        <span>{{ $categoryLabels[$cat->primary_pending_type] ?? $cat->primary_pending_type }}</span>
                        <span class="badge bg-primary-subtle text-primary">{{ $cat->total }} klaim (avg {{ round($cat->avg_score) }})</span>
                    </div>
                @empty
                    <div class="text-muted">Belum ada data.</div>
                @endforelse
            </div>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-exec p-3 h-100">
            <form method="GET" class="row g-2 mb-3">
                <div class="col-md-5">
                    <select name="risk_category" class="form-select form-select-sm">
                        <option value="">Semua Kategori Risiko</option>
                        @foreach(['SANGAT_TINGGI', 'TINGGI', 'SEDANG', 'RENDAH'] as $rc)
                            <option value="{{ $rc }}" {{ request('risk_category') === $rc ? 'selected' : '' }}>{{ $rc }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-5">
                    <select name="mode" class="form-select form-select-sm">
                        <option value="">Prediksi AI & Aktual</option>
                        <option value="actual" {{ request('mode') === 'actual' ? 'selected' : '' }}>Hanya Pending Aktual</option>
                        <option value="predicted" {{ request('mode') === 'predicted' ? 'selected' : '' }}>Hanya Prediksi AI</option>
                    </select>
                </div>
                <div class="col-md-2">
                    <button class="btn btn-primary btn-sm w-100">Filter</button>
                </div>
            </form>

            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>Skor & Kategori</th>
                            <th>Jenis Sumber</th>
                            <th>Penyebab & Dokumen Diperiksa</th>
                            <th>Prioritas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($assessments as $item)
                            <tr>
                                <td>
                                    <a href="{{ route('analysis.show', $item->claim_id) }}" class="fw-bold text-decoration-none">{{ optional($item->claim)->no_sep }}</a>
                                    <div class="small fw-semibold">{{ optional($item->claim)->patient_name_masked ?: '-' }} <span class="text-muted fw-normal">({{ optional($item->claim)->jenis_pelayanan ?: '-' }})</span></div>
                                    <div class="text-muted">{{ optional($item->claim)->primary_icd10 }} | {{ optional($item->claim)->inacbg_code }} | {{ optional($item->claim)->dpjp_name ?: '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge badge-risk-{{ $item->risk_category }}">{{ $item->pending_risk_score }}/100 ({{ $item->risk_category }})</span>
                                    <div class="small text-danger mt-1" style="font-size:0.7rem;">{{ $item->verification_label }}</div>
                                </td>
                                <td>
                                    @if($item->is_actual_pending)
                                        <span class="badge bg-danger">PENDING AKTUAL</span>
                                    @else
                                        <span class="badge bg-info-subtle text-info-emphasis">PREDIKSI AI</span>
                                    @endif
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $categoryLabels[$item->primary_pending_type] ?? $item->primary_pending_type }}</div>
                                    <div class="text-muted">{{ implode(' ', array_slice($item->risk_factors ?? [], 0, 2)) }}</div>
                                    <div class="text-primary mt-1">Dokumen: {{ implode(', ', array_slice($item->required_documents ?? [], 0, 3)) }}</div>
                                </td>
                                <td><span class="badge bg-dark">{{ $item->priority }}</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-4">Belum ada penilaian risiko.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $assessments->links() }}
        </div>
    </div>
</div>
@endsection
