@extends('layouts.app')

@section('title', 'Validasi Frekuensi Prosedur')
@section('page-title', 'Visualisasi Kondisi Spesifik — Validasi Frekuensi Prosedur (ICD-9-CM)')
@section('page-subtitle', 'Audit pengulangan prosedur dalam 1 SEP, pengulangan prosedur lintas kunjungan pasien, dan validasi kesesuaian prosedur kritis')

@section('content')
@include('clinical-conditions._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Klaim dengan Prosedur ICD-9-CM</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['claims_with_procedures']) }}</div>
            <small class="text-muted">{{ number_format($s['unique_procedure_codes']) }} kode prosedur unik</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Prosedur Ganda Dalam 1 SEP</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['intra_sep_dup_count']) }}</div>
            <small class="text-muted">Kode ICD-9-CM berulang pada satu klaim</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Pengulangan Prosedur Lintas SEP</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['cross_visit_repeat_count']) }}</div>
            <small class="text-muted">Prosedur sama berulang pada pasien sama</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Alert Validasi Klinis Prosedur</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['validation_alert_count']) }}</div>
            <small class="text-muted">Ventilator / HD tanpa kode diagnosis pasangan</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Top 12 Frekuensi Kode Prosedur ICD-9-CM</h6>
            <div style="height:250px;"><canvas id="procTopChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-diamond text-danger me-2"></i>Prosedur Tercatat Ganda Dalam 1 SEP</h6>
            <div class="table-responsive" style="max-height:250px; overflow-y:auto;">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>Kode</th><th>Frekuensi</th><th>Keterangan</th></tr>
                    </thead>
                    <tbody>
                        @forelse($data['intra_sep_duplicates'] as $dup)
                            <tr>
                                <td><a href="{{ route('analysis.show', $dup['claim']->id) }}" class="fw-bold text-decoration-none">{{ $dup['claim']->no_sep }}</a></td>
                                <td><span class="badge bg-dark">{{ $dup['code'] }}</span></td>
                                <td><span class="badge bg-{{ $dup['severity'] === 'TINGGI' ? 'danger' : 'warning text-dark' }}">{{ $dup['qty'] }}x</span></td>
                                <td class="text-muted">{{ $dup['note'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Tidak ada kode prosedur ganda dalam satu SEP.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-repeat text-warning me-2"></i>Pengulangan Prosedur Lintas SEP per Pasien</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Prosedur</th>
                            <th>Pasien (Masked)</th>
                            <th class="text-center">Frekuensi</th>
                            <th>Tanggal &amp; SEP</th>
                            <th>Klasifikasi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['cross_visit_repeats'] as $rep)
                            <tr>
                                <td><span class="badge bg-primary">{{ $rep['code'] }}</span></td>
                                <td>
                                    <div class="fw-semibold">{{ $rep['patient_masked'] }}</div>
                                    <small class="text-muted">{{ $rep['no_peserta_masked'] }}</small>
                                </td>
                                <td class="text-center fw-bold">{{ $rep['count'] }}x</td>
                                <td>
                                    <div>{{ $rep['dates'] }}</div>
                                    <small class="text-muted">{{ $rep['seps'] }}</small>
                                </td>
                                <td><span class="badge bg-{{ str_contains($rep['category'], 'Serial') ? 'info-subtle text-info-emphasis' : 'warning text-dark' }}">{{ $rep['category'] }}</span></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-shield-check text-info me-2"></i>Alert Validasi Diagnosis vs Prosedur</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>Aturan Validasi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($data['validation_alerts'] as $al)
                            <tr>
                                <td><a href="{{ route('analysis.show', $al['claim']->id) }}" class="fw-bold text-decoration-none">{{ $al['claim']->no_sep }}</a></td>
                                <td>
                                    <div class="fw-semibold text-danger">{{ $al['rule'] }}</div>
                                    <div class="text-muted">{{ $al['note'] }}</div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Tidak ditemukan inkonsistensi prosedur kritis.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const topProc = @json($data['top_procedures']);
    new Chart(document.getElementById('procTopChart'), {
        type: 'bar',
        data: {
            labels: topProc.map(r => r.code),
            datasets: [{ label: 'Jumlah Klaim', data: topProc.map(r => r.count), backgroundColor: '#0d9488' }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
