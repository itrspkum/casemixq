@extends('layouts.app')

@section('title', 'Rekap & Ringkasan Klaim — Pasien per Kasus CMG')
@section('page-title', 'Rekap & Ringkasan Klaim — Pasien per Kasus CMG')
@section('page-subtitle', 'Distribusi pasien unik, volume kunjungan, rata-rata LOS, dan tarif per kelompok Case-Mix Group (CMG A–Q)')

@section('content')
@include('claim-recap._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Jumlah Kelompok CMG Aktif</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total_cmg_groups']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Total Pasien Unik</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['total_patients']) }}</div>
            <small class="text-muted">{{ number_format($s['total_visits']) }} kunjungan (SEP)</small>
        </div>
    </div>
    <div class="col-sm-12 col-xl-6">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Kasus CMG Terbanyak</div>
            @if($s['top_cmg'])
                <div class="fs-5 fw-bold text-success mt-1">{{ $s['top_cmg']['cmg_label'] }}</div>
                <small class="text-muted">{{ number_format($s['top_cmg']['patients']) }} pasien / {{ number_format($s['top_cmg']['visits']) }} SEP — INA-CBG: Rp {{ number_format($s['top_cmg']['total_inacbg'], 0, ',', '.') }}</small>
            @else
                <div class="text-muted mt-1">Belum ada data CMG.</div>
            @endif
        </div>
    </div>
</div>

<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Grafik Pasien &amp; Kunjungan per Kelompok CMG</h6>
    <div style="height:260px;"><canvas id="cmgPatientChart"></canvas></div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-table text-primary me-2"></i>Rekapitulasi Pasien per Kasus CMG</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>Kelompok CMG</th>
                    <th class="text-center">Pasien Unik</th>
                    <th class="text-center">Kunjungan (SEP)</th>
                    <th class="text-center">RI / RJ</th>
                    <th class="text-center">Rata LOS</th>
                    <th class="text-end">Total INA-CBG</th>
                    <th class="text-end">Total Tarif RS</th>
                    <th class="text-end">Selisih</th>
                    <th>Top Kode INA-CBG</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['rows'] as $row)
                    <tr>
                        <td class="fw-bold">{{ $row['cmg_label'] }}</td>
                        <td class="text-center fw-bold text-primary">{{ number_format($row['patients']) }}</td>
                        <td class="text-center">{{ number_format($row['visits']) }}</td>
                        <td class="text-center">{{ $row['ri_count'] }} / {{ $row['rj_count'] }}</td>
                        <td class="text-center">{{ $row['avg_los'] }} hr</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($row['total_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['total_rs'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['selisih']), 0, ',', '.') }}
                        </td>
                        <td><small class="text-muted">{{ $row['top_inacbg'] ?: '-' }}</small></td>
                        <td>
                            <a href="{{ route('claim-recap.explore', ['cmg_code' => $row['cmg_code'] !== 'UNGROUPED' ? $row['cmg_code'] : '']) }}" class="btn btn-outline-primary btn-sm">Jelajahi</a>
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
    const cmgRows = @json($data['rows']);
    new Chart(document.getElementById('cmgPatientChart'), {
        type: 'bar',
        data: {
            labels: cmgRows.map(r => r.cmg_code),
            datasets: [
                { label: 'Pasien Unik', data: cmgRows.map(r => r.patients), backgroundColor: '#2563eb' },
                { label: 'Total Kunjungan (SEP)', data: cmgRows.map(r => r.visits), backgroundColor: '#0d9488' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
