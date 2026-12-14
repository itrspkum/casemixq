@extends('layouts.app')

@section('title', 'Rawat Inap Satu Hari & Sesi Terapi')
@section('page-title', 'Analisis Kunjungan & LOS — Rawat Inap Satu Hari & Sesi Terapi')
@section('page-subtitle', 'Skrining klaim Rawat Inap 1 hari (risiko ODC/Rawat Jalan) serta pemantauan sesi terapi serial (HD, Kemoterapi, Radioterapi, Rehab, Transfusi)')

@section('content')
@include('visit-los._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Rawat Inap Satu Hari (LOS &le; 1)</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['one_day_count']) }}</div>
            <small class="text-muted">Perlu justifikasi RI: {{ $s['one_day_needs_justification'] }} SEP</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Nilai Klaim Ranap 1 Hari</div>
            <div class="fs-5 fw-bold text-danger mt-1">Rp {{ number_format($s['one_day_value'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Total Sesi Terapi Terdeteksi</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['therapy_total_sessions']) }}</div>
            <small class="text-muted">{{ number_format($s['therapy_unique_patients']) }} pasien unik</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Nilai Klaim Sesi Terapi</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($s['therapy_value'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart text-info me-2"></i>Distribusi Jenis Sesi Terapi</h6>
            <div style="height:220px;"><canvas id="therapyChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-clipboard2-check text-warning me-2"></i>Kaidah Verifikasi Rawat Inap 1 Hari &amp; Sesi Terapi</h6>
            <ul class="small text-muted mb-0">
                <li><strong>Rawat Inap 1 Hari:</strong> Verifikator BPJS sering memeriksa apakah kasus cukup ditangani sebagai Rawat Jalan / ODC. Dokumentasikan alasan rawat inap (kegawatdaruratan, tindakan operasi/anestesi, rujuk, atau meninggal).</li>
                <li><strong>Sesi Terapi Serial:</strong> Hemodialisis (<code>39.95</code>), Kemoterapi (<code>99.25</code>/<code>Z51.1</code>), Radioterapi, dan Rehabilitasi Medik wajib melampirkan jadwal protokol sesi dan bukti tindakan per kunjungan.</li>
            </ul>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Daftar Rawat Inap Satu Hari</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>DPJP &amp; ICD-10</th><th>Status &amp; Catatan</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['one_day_inpatient'] as $row)
                            <tr>
                                <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                                <td>
                                    <div class="fw-semibold">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                                    <small class="text-muted">{{ $row['claim']->primary_icd10 }} | Rp {{ number_format($row['claim']->tarif_inacbg, 0, ',', '.') }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $row['status'] === 'TERINDIKASI_WAJAR' ? 'success' : 'warning text-dark' }}">{{ $row['status'] }}</span>
                                    <div class="text-muted mt-1">{{ $row['note'] }}</div>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Daftar Sesi Terapi (HD, Kemo, Radioterapi, Rehab, Transfusi)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>Jenis Terapi</th><th>Layanan &amp; ICD</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['therapy_rows'] as $row)
                            <tr>
                                <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                                <td><span class="badge bg-info-subtle text-info-emphasis">{{ $row['therapy_type'] }}</span></td>
                                <td>
                                    <span>{{ $row['claim']->jenis_pelayanan }}</span> |
                                    <strong>{{ $row['claim']->primary_icd10 }}</strong>
                                    @if(!empty($row['claim']->icd9cm_list))
                                        <small class="text-muted">({{ implode(', ', $row['claim']->icd9cm_list) }})</small>
                                    @endif
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const therapyData = @json($data['therapy_counts']);
    new Chart(document.getElementById('therapyChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(therapyData),
            datasets: [{ data: Object.values(therapyData), backgroundColor: ['#0ea5e9', '#8b5cf6', '#ec4899', '#10b981', '#ef4444'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
