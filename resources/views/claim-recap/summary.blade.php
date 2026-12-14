@extends('layouts.app')

@section('title', 'Rekap & Ringkasan Klaim — Ringkasan Data')
@section('page-title', 'Rekap & Ringkasan Klaim — Ringkasan Berkas & Tren Multi-Bulan')
@section('page-subtitle', 'Ringkasan komprehensif berkas TXT aktif, komposisi layanan/kelas/status, kebersihan purifikasi, dan tren multi-bulan')

@section('content')
@include('claim-recap._nav')

@php $o = $data['overview']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Berkas Klaim &amp; Pasien</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($o['total_claims']) }} SEP</div>
            <small class="text-muted">{{ number_format($o['unique_patients']) }} pasien unik | Rata LOS: {{ $o['avg_los'] }} hr</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Komposisi Layanan</div>
            <div class="small fw-bold text-primary mt-1">Rawat Inap (RI): {{ number_format($o['ri_count']) }} SEP</div>
            <div class="small fw-bold text-info-emphasis">Rawat Jalan (RJ): {{ number_format($o['rj_count']) }} SEP</div>
            <small class="text-muted">File aktif: {{ optional($data['active_import'])->original_filename ?? '-' }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Total Tarif INA-CBG vs Tarif RS</div>
            <div class="small fw-bold text-primary mt-1">INA-CBG: Rp {{ number_format($o['total_inacbg'], 0, ',', '.') }}</div>
            <div class="small fw-bold">Tarif RS: Rp {{ number_format($o['total_rs'], 0, ',', '.') }}</div>
            <small class="fw-bold {{ $o['net_diff'] >= 0 ? 'text-success' : 'text-danger' }}">
                Selisih: {{ $o['net_diff'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($o['net_diff']), 0, ',', '.') }}
            </small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Status Kebersihan Berkas (Purifikasi)</div>
            <div class="small fw-bold text-success mt-1">Bersih: {{ number_format($data['purification_counts']['BERSIH'] ?? 0) }}</div>
            <div class="small fw-bold text-warning-emphasis">Perlu Perbaikan: {{ number_format($data['purification_counts']['PERLU_PERBAIKAN'] ?? 0) }}</div>
            <div class="small fw-bold text-danger">Risiko Tinggi: {{ number_format($data['purification_counts']['TIDAK_LAYAK_AJU'] ?? 0) }}</div>
        </div>
    </div>
</div>

{{-- Tren Multi-Bulan --}}
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-graph-up-arrow text-primary me-2"></i>Tren Multi-Bulan Nilai Klaim INA-CBG vs Tarif RS</h6>
            <div style="height:260px;"><canvas id="multiMonthTrendChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-calendar3 text-info me-2"></i>Tabel Tren Multi-Bulan</h6>
            <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Bulan</th><th class="text-center">RI / RJ</th><th class="text-end">INA-CBG</th><th class="text-end">Tarif RS</th></tr>
                    </thead>
                    <tbody>
                        @forelse($data['monthly_trend'] as $m)
                            <tr>
                                <td class="fw-bold">{{ $m->ym }}</td>
                                <td class="text-center">{{ $m->ri_visits }} / {{ $m->rj_visits }}</td>
                                <td class="text-end text-primary fw-semibold">Rp {{ number_format($m->total_inacbg, 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($m->total_rs, 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Ringkasan Kelas Rawat & Status Klaim --}}
<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Rekapitulasi per Kelas Rawat</h6>
            <table class="table table-sm align-middle small mb-0">
                <thead class="table-light"><tr><th>Kelas Rawat</th><th class="text-center">Jumlah SEP</th><th class="text-end">Total Tarif INA-CBG</th></tr></thead>
                <tbody>
                    @foreach($data['by_class'] as $c)
                        <tr>
                            <td class="fw-semibold">Kelas {{ $c->kelas_rawat ?: '-' }}</td>
                            <td class="text-center fw-bold">{{ number_format($c->total) }}</td>
                            <td class="text-end">Rp {{ number_format($c->total_inacbg, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3">Rekapitulasi per Status Klaim</h6>
            <table class="table table-sm align-middle small mb-0">
                <thead class="table-light"><tr><th>Status Klaim</th><th class="text-center">Jumlah SEP</th><th class="text-end">Nilai Klaim</th></tr></thead>
                <tbody>
                    @foreach($data['by_status'] as $st)
                        <tr>
                            <td><span class="badge bg-secondary">{{ strtoupper($st->claim_status) }}</span></td>
                            <td class="text-center fw-bold">{{ number_format($st->total) }}</td>
                            <td class="text-end">Rp {{ number_format($st->total_value, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const trendData = @json($data['monthly_trend']);
    new Chart(document.getElementById('multiMonthTrendChart'), {
        type: 'bar',
        data: {
            labels: trendData.map(r => r.ym),
            datasets: [
                { label: 'Total Tarif INA-CBG (Rp)', data: trendData.map(r => Number(r.total_inacbg)), backgroundColor: 'rgba(37,99,235,0.8)' },
                { label: 'Total Tarif RS (Rp)', data: trendData.map(r => Number(r.total_rs)), backgroundColor: 'rgba(100,116,139,0.65)' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
