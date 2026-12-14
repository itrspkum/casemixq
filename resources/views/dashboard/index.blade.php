@extends('layouts.app')

@section('title', 'Dashboard Eksekutif Direksi')
@section('page-title', 'Dashboard Eksekutif Casemix & Direksi')
@section('page-subtitle', 'Ringkasan performa klaim BPJS, prediksi risiko pending, dan potensi optimalisasi pendapatan')

@section('content')
@if(isset($fragmentationUnreadNotifications) && $fragmentationUnreadNotifications->isNotEmpty())
    @foreach($fragmentationUnreadNotifications as $notif)
        <div class="alert alert-danger border-0 border-start border-4 border-danger shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-3 mb-4" role="alert">
            <div>
                <div class="fw-bold text-danger"><i class="bi bi-exclamation-octagon-fill me-2"></i>{{ $notif->title }}</div>
                <div class="small mt-1">{{ $notif->message }}</div>
                <div class="small text-muted mt-1">
                    Terdeteksi <strong>{{ $notif->indicated_patients_count }}</strong> episode/pasien ({{ $notif->indicated_visits_count }} kunjungan ≤ 7 hari)
                    @if($notif->verification_needed_count > 0)
                        dan <strong>{{ $notif->verification_needed_count }}</strong> kunjungan perlu verifikasi.
                    @endif
                </div>
            </div>
            <div class="d-flex gap-2 flex-shrink-0">
                <a href="{{ route('fragmentation.index') }}" class="btn btn-danger btn-sm">
                    <i class="bi bi-search me-1"></i>Periksa Klaim Fragmentasi
                </a>
                @if(auth()->user()->hasRole(['admin', 'casemix', 'coder', 'verifikator']))
                <form method="POST" action="{{ route('fragmentation.notification.read', $notif) }}">
                    @csrf
                    <button type="submit" class="btn btn-outline-danger btn-sm">Tandai Dibaca</button>
                </form>
                @endif
            </div>
        </div>
    @endforeach
@elseif(($fragmentationRedCount ?? 0) > 0)
    <div class="alert alert-warning border-0 border-start border-4 border-warning shadow-sm d-flex flex-column flex-md-row align-items-md-center justify-content-between gap-2 mb-4">
        <div class="small">
            <strong><i class="bi bi-exclamation-triangle-fill me-1"></i>Skrining Klaim Fragmentasi BPJS:</strong>
            Terdapat <strong>{{ $fragmentationRedCount }}</strong> kunjungan Rawat Jalan yang masuk indikasi fragmentasi ≤ 7 hari.
        </div>
        <a href="{{ route('fragmentation.index') }}" class="btn btn-warning btn-sm fw-semibold">Lihat Modul Fragmentasi</a>
    </div>
@endif

@if($activeImport)
<div class="alert alert-light border shadow-sm d-flex flex-wrap justify-content-between align-items-center gap-2 mb-4 py-2 small">
    <div>
        <i class="bi bi-file-earmark-text text-primary me-1"></i>
        <strong>Data TXT Aktif:</strong> {{ $activeFilenames ?: $activeImport->original_filename }}
        <span class="text-muted ms-2">({{ number_format($totalClaims) }} klaim — diupload {{ $activeImport->created_at->format('d/m/Y H:i') }})</span>
    </div>
    @if(auth()->user()->hasRole(['admin', 'casemix', 'coder']))
        <a href="{{ route('upload.index') }}" class="btn btn-outline-primary btn-sm"><i class="bi bi-arrow-repeat me-1"></i>Ganti File TXT</a>
    @endif
</div>
@endif

@if($totalClaims === 0)
<div class="card card-exec p-5 text-center mb-4">
    <i class="bi bi-cloud-upload text-primary display-4 mb-3"></i>
    <h5 class="fw-bold">Belum Ada Data Klaim Dianalisis</h5>
    <p class="text-muted mb-3">Upload file TXT hasil ekspor E-Klaim/INA-CBG untuk langsung melihat seluruh analisis AI, prediksi pending, dan proyeksi pendapatan.</p>
    <div>
        <a href="{{ route('upload.index') }}" class="btn btn-primary"><i class="bi bi-upload me-1"></i>Upload File TXT Sekarang</a>
    </div>
</div>
@endif

<!-- KPI Cards (1-8) -->
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="text-muted small fw-semibold">1. Total Klaim</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($totalClaims) }}</div>
            <small class="text-muted">Rata-rata: Rp {{ number_format($avgClaimValue, 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="text-muted small fw-semibold">2. Total Nilai Klaim</div>
            <div class="fs-4 fw-bold mt-1 text-primary">Rp {{ number_format($totalClaimValue, 0, ',', '.') }}</div>
            <small class="text-muted">3. Rata-rata per SEP: Rp {{ number_format($avgClaimValue, 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="text-muted small fw-semibold">4-5. Klaim Risiko Pending (AI)</div>
            <div class="fs-3 fw-bold mt-1 text-warning-emphasis">{{ number_format($highRiskCount) }} <span class="fs-6">({{ $riskPercent }}%)</span></div>
            <small class="text-muted">6. Pending Aktual: {{ $actualPendingCount }} klaim (Rp {{ number_format($actualPendingValue, 0, ',', '.') }})</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="text-muted small fw-semibold">7-8. Potensi Optimalisasi & Eksposur</div>
            <div class="fs-4 fw-bold mt-1 text-success">Rp {{ number_format($potentialOptModerate, 0, ',', '.') }}</div>
            <small class="text-danger">Potensi Kehilangan: Rp {{ number_format($potentialLoss, 0, ',', '.') }}</small>
        </div>
    </div>
</div>

<!-- Charts Row 1 -->
<div class="row g-3 mb-4">
    <div class="col-lg-8">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-graph-up me-1 text-primary"></i>10 & 12. Tren Nilai Klaim & Performa per Bulan</h6>
            <canvas id="monthlyTrendChart" height="120"></canvas>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart me-1 text-warning"></i>11. Distribusi Prediksi Risiko Pending</h6>
            <canvas id="pendingRiskChart" height="200"></canvas>
        </div>
    </div>
</div>

<!-- Charts Row 2: Top 10 INA-CBG & RI vs RJ -->
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart me-1 text-info"></i>9. Top 10 Kelompok INA-CBG (Berdasarkan Nilai Klaim)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kode INA-CBG</th>
                            <th>Deskripsi</th>
                            <th class="text-end">Jumlah</th>
                            <th class="text-end">Total Nilai (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topInacbg as $row)
                            <tr>
                                <td><span class="badge bg-dark-subtle text-dark fw-semibold">{{ $row->inacbg_code }}</span></td>
                                <td class="small">{{ $row->inacbg_desc ?: '-' }}</td>
                                <td class="text-end">{{ number_format($row->total) }}</td>
                                <td class="text-end fw-semibold">{{ number_format($row->total_value, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data INA-CBG.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-hospital me-1 text-success"></i>13. Perbandingan Rawat Inap vs Rawat Jalan</h6>
            @php
                $ri = $serviceComparison->get('RI');
                $rj = $serviceComparison->get('RJ');
            @endphp
            <div class="row g-2 mb-3">
                <div class="col-6">
                    <div class="p-3 rounded-3 bg-light border">
                        <div class="small text-muted fw-semibold">Rawat Inap (RI)</div>
                        <div class="fs-5 fw-bold">{{ number_format($ri->total ?? 0) }} klaim</div>
                        <div class="small text-primary fw-semibold">Rp {{ number_format($ri->total_value ?? 0, 0, ',', '.') }}</div>
                        <div class="small text-muted">Rata LOS: {{ number_format($ri->avg_los ?? 0, 1) }} hari</div>
                    </div>
                </div>
                <div class="col-6">
                    <div class="p-3 rounded-3 bg-light border">
                        <div class="small text-muted fw-semibold">Rawat Jalan (RJ)</div>
                        <div class="fs-5 fw-bold">{{ number_format($rj->total ?? 0) }} klaim</div>
                        <div class="small text-success fw-semibold">Rp {{ number_format($rj->total_value ?? 0, 0, ',', '.') }}</div>
                        <div class="small text-muted">Kunjungan Poliklinik</div>
                    </div>
                </div>
            </div>
            <canvas id="serviceCompareChart" height="135"></canvas>
        </div>
    </div>
</div>

<!-- Row 3: Top Issues & Executive Priority Recommendations -->
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-diamond me-1 text-danger"></i>14. Daftar Masalah Terbesar</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Jenis Masalah</th>
                            <th class="text-end">Kasus</th>
                            <th class="text-end">Dampak Finansial</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($topIssues as $issue)
                            <tr>
                                <td class="small fw-semibold">{{ strtoupper(str_replace('_', ' ', $issue->issue_type)) }}</td>
                                <td class="text-end"><span class="badge bg-danger-subtle text-danger">{{ $issue->total }}</span></td>
                                <td class="text-end">Rp {{ number_format($issue->impact, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada temuan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-stars me-1 text-primary"></i>15. Rekomendasi Prioritas Direksi</h6>
                <a href="{{ route('reports.index') }}" class="btn btn-outline-primary btn-sm">Buka Laporan 12 Halaman</a>
            </div>
            <div class="list-group list-group-flush">
                @forelse($priorityStrategies as $st)
                    <div class="list-group-item px-0">
                        <div class="d-flex justify-content-between align-items-start">
                            <div class="fw-semibold small">{{ $st->title }}</div>
                            <span class="badge bg-{{ $st->priority === 'KRITIS' ? 'danger' : ($st->priority === 'TINGGI' ? 'warning text-dark' : 'info') }}">{{ $st->priority }}</span>
                        </div>
                        <div class="text-muted small mt-1">{{ $st->recommendation }}</div>
                        <div class="small text-primary mt-1">PIC: {{ $st->responsible_unit }} | Target: {{ $st->target_days }} hari</div>
                    </div>
                @empty
                    <div class="text-center text-muted py-3">Rekomendasi otomatis akan muncul setelah file TXT dianalisis.</div>
                @endforelse
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const trendLabels = @json($monthlyTrend->pluck('ym'));
    const trendValues = @json($monthlyTrend->pluck('total_value'));
    const trendPending = @json($monthlyTrend->pluck('pending_value'));

    new Chart(document.getElementById('monthlyTrendChart'), {
        type: 'bar',
        data: {
            labels: trendLabels.length ? trendLabels : ['Belum Ada Data'],
            datasets: [
                {
                    label: 'Total Nilai Klaim (Rp)',
                    data: trendValues.length ? trendValues : [0],
                    backgroundColor: 'rgba(37, 99, 235, 0.8)',
                    borderRadius: 6
                },
                {
                    label: 'Nilai Pending Aktual (Rp)',
                    data: trendPending.length ? trendPending : [0],
                    backgroundColor: 'rgba(239, 68, 68, 0.8)',
                    borderRadius: 6
                }
            ]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('pendingRiskChart'), {
        type: 'doughnut',
        data: {
            labels: ['Rendah (0-30)', 'Sedang (31-60)', 'Tinggi (61-80)', 'Sangat Tinggi (81-100)'],
            datasets: [{
                data: [
                    {{ $riskDistribution['RENDAH'] ?? 0 }},
                    {{ $riskDistribution['SEDANG'] ?? 0 }},
                    {{ $riskDistribution['TINGGI'] ?? 0 }},
                    {{ $riskDistribution['SANGAT_TINGGI'] ?? 0 }}
                ],
                backgroundColor: ['#22c55e', '#eab308', '#f97316', '#ef4444']
            }]
        },
        options: { responsive: true, plugins: { legend: { position: 'bottom' } } }
    });

    new Chart(document.getElementById('serviceCompareChart'), {
        type: 'bar',
        data: {
            labels: ['Rawat Inap (RI)', 'Rawat Jalan (RJ)'],
            datasets: [{
                label: 'Total Nilai Klaim (Rp)',
                data: [{{ $ri->total_value ?? 0 }}, {{ $rj->total_value ?? 0 }}],
                backgroundColor: ['#2563eb', '#0d9488'],
                borderRadius: 6
            }]
        },
        options: { responsive: true, plugins: { legend: { display: false } } }
    });
</script>
@endpush
