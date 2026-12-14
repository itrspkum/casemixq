@extends('layouts.app')

@section('title', 'Metrik Keuangan — Tarif per DPJP')
@section('page-title', 'Metrik Keuangan — Tarif per DPJP')
@section('page-subtitle', 'Analisis tarif INA-CBG, billing RS, selisih klaim (untung/rugi), dan potensi top up per dokter DPJP')

@section('content')
@include('financial-metrics._nav')

<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Jumlah DPJP</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($summary['total_doctors']) }}</div>
            <small class="text-muted">{{ number_format($summary['total_visits']) }} total SEP</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Total Tarif INA-CBG</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($summary['total_inacbg'], 0, ',', '.') }}</div>
            <small class="text-muted">Rata-rata: Rp {{ number_format($summary['total_visits'] > 0 ? $summary['total_inacbg'] / $summary['total_visits'] : 0, 0, ',', '.') }}/SEP</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-secondary">
            <div class="small text-muted fw-semibold">Total Billing / Tarif RS</div>
            <div class="fs-5 fw-bold mt-1">Rp {{ number_format($summary['total_rs'], 0, ',', '.') }}</div>
            <small class="text-muted">Rata-rata: Rp {{ number_format($summary['total_visits'] > 0 ? $summary['total_rs'] / $summary['total_visits'] : 0, 0, ',', '.') }}/SEP</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-{{ $summary['total_diff'] >= 0 ? 'success' : 'danger' }}">
            <div class="small text-muted fw-semibold">Selisih Klaim Bersih</div>
            <div class="fs-6 fw-bold mt-1 {{ $summary['total_diff'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $summary['total_diff'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($summary['total_diff']), 0, ',', '.') }}
            </div>
            <small class="text-muted">INA-CBG minus RS</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-2">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Potensi Top Up Legal</div>
            <div class="fs-6 fw-bold text-success mt-1">Rp {{ number_format($summary['total_topup'], 0, ',', '.') }}</div>
            <small class="text-muted">Setelah verifikasi RM</small>
        </div>
    </div>
</div>

<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Top 12 Dokter DPJP: Tarif INA-CBG vs Tarif RS</h6>
    <div style="height:280px;"><canvas id="dpjpBarChart"></canvas></div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-table text-primary me-2"></i>Rincian Tarif &amp; Performa Klaim per DPJP</h6>
    <div class="table-responsive">
        <table class="table table-hover table-sm align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>Dokter DPJP</th>
                    <th class="text-center">RI / RJ</th>
                    <th class="text-center">Pasien / SEP</th>
                    <th class="text-center">Rata LOS</th>
                    <th class="text-end">Total Tarif INA-CBG</th>
                    <th class="text-end">Total Tarif RS</th>
                    <th class="text-end">Rata INA-CBG / SEP</th>
                    <th class="text-end">Selisih Klaim</th>
                    <th class="text-end">Potensi Top Up</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @foreach($dpjpRows as $r)
                    <tr>
                        <td class="fw-bold">{{ $r['dpjp'] }}</td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary">{{ $r['ri_count'] }} RI</span>
                            <span class="badge bg-info-subtle text-info-emphasis">{{ $r['rj_count'] }} RJ</span>
                        </td>
                        <td class="text-center">{{ $r['unique_patients'] }} / <strong>{{ $r['visits'] }}</strong></td>
                        <td class="text-center">{{ $r['avg_los'] }} hr</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($r['total_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($r['total_rs'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($r['avg_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $r['selisih_klaim'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $r['selisih_klaim'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($r['selisih_klaim']), 0, ',', '.') }}
                            <div class="text-muted fw-normal" style="font-size:0.74rem;">{{ $r['profit_count'] }} untung / {{ $r['loss_count'] }} rugi</div>
                        </td>
                        <td class="text-end text-primary fw-semibold">Rp {{ number_format($r['potential_topup'], 0, ',', '.') }}</td>
                        <td>
                            <a href="{{ route('revenue.index', ['dpjp_name' => $r['dpjp'] === 'Tanpa DPJP' ? '__EMPTY__' : $r['dpjp']]) }}" class="btn btn-outline-primary btn-sm">Detail SEP</a>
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
    const dpjpTop = @json($dpjpRows->take(12)->values());
    new Chart(document.getElementById('dpjpBarChart'), {
        type: 'bar',
        data: {
            labels: dpjpTop.map(r => r.dpjp.length > 26 ? r.dpjp.substring(0, 26) + '...' : r.dpjp),
            datasets: [
                { label: 'Total Tarif INA-CBG (Rp)', data: dpjpTop.map(r => r.total_inacbg), backgroundColor: 'rgba(37,99,235,0.8)' },
                { label: 'Total Tarif RS (Rp)', data: dpjpTop.map(r => r.total_rs), backgroundColor: 'rgba(100,116,139,0.65)' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
