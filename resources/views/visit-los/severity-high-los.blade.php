@extends('layouts.app')

@section('title', 'Tingkat Keparahan 3 (Berat) & LOS Tinggi')
@section('page-title', 'Analisis Kunjungan & LOS — Tingkat Keparahan 3 (Berat) & LOS Tinggi')
@section('page-subtitle', 'Evaluasi klaim Severity Level III (Berat) dan Rawat Inap berlama rawat tinggi (LOS ≥ 10 hari)')

@section('content')
@include('visit-los._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Tingkat Keparahan 3 (Berat)</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['sev3_count']) }}</div>
            <small class="text-muted">Rata-rata LOS Sev 3: {{ $s['avg_los_sev3'] }} hari</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">LOS Tinggi (RI &ge; 10 Hari)</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['high_los_count']) }}</div>
            <small class="text-muted">Keduanya (Sev 3 + LOS Tinggi): {{ $s['both_count'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total INA-CBG (Keparahan 3)</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($s['total_inacbg_sev3'], 0, ',', '.') }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-secondary">
            <div class="small text-muted fw-semibold">Total Billing RS (Keparahan 3)</div>
            <div class="fs-5 fw-bold mt-1">Rp {{ number_format($s['total_rs_sev3'], 0, ',', '.') }}</div>
        </div>
    </div>
</div>

<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Distribusi Tingkat Keparahan (Severity Level 0–III)</h6>
    <div style="height:220px;"><canvas id="sevDistChart"></canvas></div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Klaim Tingkat Keparahan 3 (Berat) &amp; LOS Tinggi</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>DPJP &amp; ICD-10</th>
                    <th>INA-CBG &amp; Sev</th>
                    <th class="text-center">LOS (Hari)</th>
                    <th class="text-end">Tarif INA-CBG</th>
                    <th class="text-end">Tarif RS</th>
                    <th>Penanda</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['rows'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <div class="fw-semibold">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                            <small class="text-muted">{{ $row['claim']->primary_icd10 ?: '-' }}</small>
                        </td>
                        <td>{{ $row['claim']->inacbg_code ?: '-' }} <span class="badge bg-dark">Sev {{ $row['claim']->severity_level }}</span></td>
                        <td class="text-center fw-bold">{{ $row['claim']->los_days }} hr</td>
                        <td class="text-end">Rp {{ number_format($row['claim']->tarif_inacbg, 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['claim']->tarif_rs, 0, ',', '.') }}</td>
                        <td>
                            @foreach($row['tags'] as $t)
                                <span class="badge bg-{{ str_contains($t, 'Severity 3') ? 'danger' : 'warning text-dark' }} me-1">{{ $t }}</span>
                            @endforeach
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
    const sevDist = @json($data['severity_dist']);
    new Chart(document.getElementById('sevDistChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(sevDist),
            datasets: [{ label: 'Jumlah SEP', data: Object.values(sevDist), backgroundColor: ['#0ea5e9', '#16a34a', '#eab308', '#dc2626'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
