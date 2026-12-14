@extends('layouts.app')

@section('title', 'Amputasi pada Ulkus DM')
@section('page-title', 'Visualisasi Kondisi Spesifik — Amputasi pada Ulkus DM')
@section('page-subtitle', 'Audit klinis dan koding kasus ulkus/gangren diabetes melitus (E10–E14) terhadap tindakan amputasi (84.1x) dan debridemen (86.2x)')

@section('content')
@include('clinical-conditions._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus Ulkus / Gangren DM</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total']) }}</div>
            <small class="text-muted">Rata-rata LOS: {{ $s['avg_los'] }} hari</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Tindakan Amputasi (84.1x)</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['amputation_count']) }}</div>
            <small class="text-muted">Debridemen (86.2x): {{ $s['debridement_count'] }} kasus</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Tanpa Kode Tindakan / Perlu Review</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['review_count']) }}</div>
            <small class="text-muted">Ulkus tanpa kode tindakan: {{ $s['no_proc_count'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Total INA-CBG vs Billing RS</div>
            <div class="small fw-bold text-primary mt-1">INA-CBG: Rp {{ number_format($s['total_inacbg'], 0, ',', '.') }}</div>
            <div class="small fw-bold">RS: Rp {{ number_format($s['total_rs'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart text-primary me-2"></i>Sebaran Jalur Tindakan Ulkus DM</h6>
            <div style="height:240px;"><canvas id="dmAmpChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-clipboard2-check text-success me-2"></i>Kaidah Audit Casemix Ulkus &amp; Amputasi DM</h6>
            <ul class="small text-muted mb-0">
                <li><strong>Spesifisitas Diagnosis:</strong> Gunakan sub-kategori komplikasi vaskular perifer (<code>E10.5</code>/<code>E11.5</code>) bila terdapat gangren atau amputasi akibat iskemia diabetik.</li>
                <li><strong>Kelengkapan Kode Prosedur:</strong> Pastikan tindakan amputasi minor (<code>84.11</code>/<code>84.12</code>) maupun mayor (<code>84.15</code>/<code>84.17</code>) serta debridemen (<code>86.22</code>/<code>86.28</code>) tercatat di E-Klaim sesuai Laporan Operasi.</li>
                <li><strong>Dokumen Wajib:</strong> Laporan operasi, klasifikasi derajat luka (Wagner/PEDIS), hasil kultur &amp; antibiotik, dan persetujuan tindakan medis.</li>
            </ul>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Kasus Ulkus DM &amp; Amputasi</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th>Kategori Tindakan</th>
                    <th>ICD-10 &amp; ICD-9-CM</th>
                    <th class="text-end">INA-CBG vs RS</th>
                    <th>Status &amp; Catatan Audit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['cases'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <span>{{ $row['claim']->los_days }} hr</span>
                            <div class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                        </td>
                        <td><span class="badge bg-dark-subtle text-dark">{{ $row['category'] }}</span></td>
                        <td>
                            <div><strong>DX:</strong> {{ implode(', ', $row['icd10']) }}</div>
                            <div class="text-muted"><strong>PX:</strong> {{ !empty($row['icd9']) ? implode(', ', $row['icd9']) : 'Tidak ada' }}</div>
                        </td>
                        <td class="text-end">
                            <div>Rp {{ number_format($row['claim']->tarif_inacbg, 0, ',', '.') }}</div>
                            <small class="text-muted">RS: Rp {{ number_format($row['claim']->tarif_rs, 0, ',', '.') }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['audit_status'] === 'SESUAI' ? 'success' : 'warning text-dark' }}">{{ $row['audit_status'] }}</span>
                            <div class="text-muted mt-1">{{ $row['audit_notes'] }}</div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const dmAmpData = @json($data['breakdown']);
    new Chart(document.getElementById('dmAmpChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(dmAmpData),
            datasets: [{ data: Object.values(dmAmpData), backgroundColor: ['#dc2626', '#f97316', '#2563eb', '#eab308'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
