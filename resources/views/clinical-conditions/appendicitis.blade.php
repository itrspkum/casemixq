@extends('layouts.app')

@section('title', 'Apendisitis: Apendektomi vs Laparotomi (K35–K37)')
@section('page-title', 'Visualisasi Kondisi Spesifik — Apendisitis: Apendektomi vs Laparotomi (K35–K37)')
@section('page-subtitle', 'Perbandingan jalur tindakan bedah (47.0x vs 54.1x/47.2), LOS, biaya RS, dan kesesuaian kode K35–K37')

@section('content')
@include('clinical-conditions._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus K35–K37</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Apendektomi (47.0x)</div>
            <div class="fs-3 fw-bold text-success mt-1">{{ number_format($s['appendectomy_count']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Laparotomi / Drainase (54.1x)</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['laparotomy_count']) }}</div>
            <small class="text-muted">Kombinasi keduanya: {{ $s['combined_count'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Konservatif / No Px</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['conservative_count']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-dark">
            <div class="small text-muted fw-semibold">Kasus Perlu Review Koding</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['review_count']) }}</div>
            <small class="text-muted">K37 unspecified / cek laporan operasi</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Perbandingan Tarif Rata-rata: Apendektomi vs Laparotomi</h6>
            <div style="height:240px;"><canvas id="appendicitisChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-table text-info me-2"></i>Ringkasan Perbandingan Jalur Tindakan</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jalur Tindakan</th>
                            <th class="text-center">Kasus</th>
                            <th class="text-center">Rata LOS</th>
                            <th class="text-end">Rata INA-CBG</th>
                            <th class="text-end">Rata RS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['comparison'] as $cmp)
                            <tr>
                                <td class="fw-semibold">{{ $cmp['pathway'] }}</td>
                                <td class="text-center fw-bold">{{ $cmp['count'] }}</td>
                                <td class="text-center">{{ $cmp['avg_los'] }} hr</td>
                                <td class="text-end text-primary">Rp {{ number_format($cmp['avg_inacbg'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($cmp['avg_rs'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Kasus Apendisitis (K35–K37)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>DPJP &amp; LOS</th>
                    <th>Jalur Tindakan</th>
                    <th>ICD-10 &amp; ICD-9-CM</th>
                    <th class="text-end">INA-CBG vs RS</th>
                    <th>Status Audit</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['cases'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <div class="fw-semibold">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                            <small class="text-muted">LOS: {{ $row['claim']->los_days }} hr</small>
                        </td>
                        <td><span class="badge bg-primary-subtle text-primary">{{ $row['pathway'] }}</span></td>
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
    const cmpData = @json($data['comparison']);
    new Chart(document.getElementById('appendicitisChart'), {
        type: 'bar',
        data: {
            labels: cmpData.map(r => r.pathway),
            datasets: [
                { label: 'Rata Tarif INA-CBG (Rp)', data: cmpData.map(r => r.avg_inacbg), backgroundColor: '#2563eb' },
                { label: 'Rata Tarif RS (Rp)', data: cmpData.map(r => r.avg_rs), backgroundColor: '#64748b' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
