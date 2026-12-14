@extends('layouts.app')

@section('title', 'Analisis Eksekutif — Analisis Pola LOS')
@section('page-title', 'Analisis Eksekutif — Analisis Pola Length of Stay (LOS)')
@section('page-subtitle', 'Distribusi lama rawat inap, korelasi LOS terhadap Cost Recovery Rate (CRR), keparahan (Severity Level), dan kelompok CMG')

@section('content')
@include('executive._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus Rawat Inap</div>
            <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($s['ri_count']) }} SEP</div>
            <small class="text-muted">Total {{ number_format($s['total_days']) }} hari rawat</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Rata-rata Lama Rawat (ALOS)</div>
            <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ $s['alos'] }} hari</div>
            <small class="text-muted">Berdasarkan tanggal masuk–keluar/LOS tervalidasi</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">LOS Maksimum</div>
            <div class="fs-4 fw-bold text-warning-emphasis mt-1">{{ number_format($s['max_los']) }} hari</div>
            <small class="text-muted">Durasi perawatan rawat inap terpanjang</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Kasus LOS Panjang (&gt; 7 Hari)</div>
            <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($s['gt_7_count']) }} SEP</div>
            <small class="text-muted">Prioritas evaluasi efisiensi &amp; potensi defisit RS</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-line text-primary me-2"></i>Distribusi Kasus &amp; CRR per Kelompok LOS</h6>
            <div style="height:260px;"><canvas id="losBucketChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-layers text-info me-2"></i>Kinerja LOS per Tingkat Keparahan (Severity)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Severity Level</th>
                            <th class="text-center">Kasus</th>
                            <th class="text-center">Rata LOS</th>
                            <th class="text-center">Min–Max</th>
                            <th class="text-end">Margin Netto</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['by_severity'] as $sev)
                            <tr>
                                <td class="fw-semibold">{{ $sev['severity'] }}</td>
                                <td class="text-center">{{ number_format($sev['count']) }}</td>
                                <td class="text-center fw-bold">{{ $sev['avg_los'] }} hr</td>
                                <td class="text-center">{{ $sev['min_los'] }}–{{ $sev['max_los'] }} hr</td>
                                <td class="text-end fw-bold {{ $sev['margin'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $sev['margin'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sev['margin']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data rawat inap pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-clock-history text-primary me-2"></i>Rincian Rentang LOS Terhadap Margin</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Rentang LOS</th>
                            <th class="text-center">Kasus</th>
                            <th class="text-end">INA-CBG</th>
                            <th class="text-end">Tarif RS</th>
                            <th class="text-end">Margin</th>
                            <th class="text-center">CRR</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['los_buckets'] as $b)
                            <tr>
                                <td class="fw-semibold">{{ $b['bucket'] }}</td>
                                <td class="text-center">{{ number_format($b['count']) }}</td>
                                <td class="text-end">Rp {{ number_format($b['total_inacbg'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($b['total_rs'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold {{ $b['margin'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $b['margin'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($b['margin']), 0, ',', '.') }}
                                </td>
                                <td class="text-center">
                                    <span class="badge {{ $b['crr'] >= 100 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $b['crr'] }}%</span>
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
            <h6 class="fw-bold mb-3"><i class="bi bi-diagram-3 text-info me-2"></i>Top Kelompok CMG berdasarkan Total Hari Rawat</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Kelompok CMG</th>
                            <th class="text-center">Kasus RI</th>
                            <th class="text-center">Total Hari Rawat</th>
                            <th class="text-center">Rata LOS</th>
                            <th class="text-end">Max LOS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['by_cmg'] as $c)
                            <tr>
                                <td class="fw-bold">{{ $c['cmg'] }}</td>
                                <td class="text-center">{{ number_format($c['count']) }}</td>
                                <td class="text-center fw-semibold">{{ number_format($c['total_days']) }} hr</td>
                                <td class="text-center">{{ $c['avg_los'] }} hr</td>
                                <td class="text-end">{{ $c['max_los'] }} hr</td>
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
    const buckets = @json($data['los_buckets']);
    new Chart(document.getElementById('losBucketChart'), {
        type: 'bar',
        data: {
            labels: buckets.map(b => b.bucket),
            datasets: [
                { label: 'Jumlah Kasus', data: buckets.map(b => Number(b.count)), backgroundColor: 'rgba(37,99,235,0.8)', yAxisID: 'y' },
                { label: 'CRR (%)', data: buckets.map(b => Number(b.crr)), type: 'line', borderColor: '#dc2626', backgroundColor: 'rgba(220,38,38,0.2)', yAxisID: 'y1' }
            ]
        },
        options: {
            responsive: true,
            maintainAspectRatio: false,
            scales: {
                y: { position: 'left', beginAtZero: true },
                y1: { position: 'right', beginAtZero: true, grid: { drawOnChartArea: false } }
            }
        }
    });
</script>
@endpush
