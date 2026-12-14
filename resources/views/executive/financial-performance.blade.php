@extends('layouts.app')

@section('title', 'Analisis Eksekutif — Kinerja Keuangan, DPJP & Okupansi')
@section('page-title', 'Analisis Eksekutif — Kinerja Keuangan, DPJP &amp; Okupansi')
@section('page-subtitle', 'Evaluasi Cost Recovery Rate (CRR), margin netto INA-CBG terhadap tarif RS, performa DPJP, dan estimasi okupansi (BOR) rawat inap')

@section('content')
@include('executive._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">INA-CBG vs Tarif RS &amp; CRR</div>
            <div class="fs-4 fw-bold text-primary mt-1">{{ $s['crr'] }}% CRR</div>
            <small class="text-muted">INA-CBG: Rp {{ number_format($s['total_inacbg'], 0, ',', '.') }}</small>
            <small class="text-muted d-block">Tarif RS: Rp {{ number_format($s['total_rs'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 {{ $s['net_margin'] >= 0 ? 'border-success' : 'border-danger' }}">
            <div class="small text-muted fw-semibold">Margin Netto Klaim</div>
            <div class="fs-5 fw-bold mt-1 {{ $s['net_margin'] >= 0 ? 'text-success' : 'text-danger' }}">
                {{ $s['net_margin'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($s['net_margin']), 0, ',', '.') }}
            </div>
            <small class="text-muted">Untung: {{ number_format($s['profit_count']) }} SEP | Rugi: {{ number_format($s['loss_count']) }} SEP</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Okupansi Rawat Inap (Estimasi BOR)</div>
            <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ $s['estimated_bor'] }}%</div>
            <small class="text-muted">{{ number_format($s['total_inpatient_days']) }} hari rawat / {{ $s['period_days'] }} hr kalender</small>
            <small class="text-muted d-block">ALOS RI: {{ $s['alos'] }} hari ({{ number_format($s['ri_visits']) }} kunjungan RI)</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-secondary">
            <div class="small text-muted fw-semibold mb-1">Kapasitas Tempat Tidur (TT)</div>
            <div class="fs-5 fw-bold mb-2">{{ number_format($s['bed_capacity']) }} TT</div>
            @if(auth()->user()->hasRole('casemix', 'coder', 'verifikator', 'direksi', 'admin'))
                <form method="POST" action="{{ route('executive.bed-capacity.update') }}" class="d-flex gap-1">
                    @csrf
                    <input type="number" name="bed_capacity" value="{{ $s['bed_capacity'] }}" min="1" max="10000" class="form-control form-control-sm" required>
                    <button type="submit" class="btn btn-dark btn-sm text-nowrap">Simpan TT</button>
                </form>
            @endif
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-calendar3 text-primary me-2"></i>Tren Kinerja Keuangan Bulanan</h6>
            <div style="height:260px;"><canvas id="monthlyPerfChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-hospital text-info me-2"></i>Okupansi &amp; Porsi Hari Rawat per Kelas</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kelas Rawat</th>
                            <th class="text-center">SEP</th>
                            <th class="text-center">Hari Rawat</th>
                            <th class="text-center">Porsi</th>
                            <th class="text-end">Rata LOS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['occupancy_by_class'] as $cls)
                            <tr>
                                <td class="fw-semibold">{{ $cls['kelas'] }}</td>
                                <td class="text-center">{{ number_format($cls['visits']) }}</td>
                                <td class="text-center fw-bold">{{ number_format($cls['inpatient_days']) }}</td>
                                <td class="text-center"><span class="badge bg-info-subtle text-info-emphasis">{{ $cls['share_pct'] }}%</span></td>
                                <td class="text-end">{{ $cls['avg_los'] }} hr</td>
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

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-person-badge text-primary me-2"></i>Kinerja Keuangan &amp; Utilisasi per Dokter DPJP</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>Dokter DPJP</th>
                    <th class="text-center">Kunjungan</th>
                    <th class="text-center">Hari Rawat</th>
                    <th class="text-center">Rata LOS</th>
                    <th class="text-end">Total INA-CBG</th>
                    <th class="text-end">Total Tarif RS</th>
                    <th class="text-end">Margin Netto</th>
                    <th class="text-center">CRR</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['dpjp_performance'] as $row)
                    <tr>
                        <td class="fw-semibold">{{ $row['dpjp'] }}</td>
                        <td class="text-center">{{ number_format($row['visits']) }}</td>
                        <td class="text-center">{{ number_format($row['inpatient_days']) }}</td>
                        <td class="text-center">{{ $row['avg_los'] }} hr</td>
                        <td class="text-end text-primary fw-semibold">Rp {{ number_format($row['total_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['total_rs'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $row['margin'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['margin'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['margin']), 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            <span class="badge {{ $row['crr'] >= 100 ? 'bg-success-subtle text-success' : 'bg-danger-subtle text-danger' }}">{{ $row['crr'] }}%</span>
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
    const monthlyPerf = @json($data['monthly_performance']);
    new Chart(document.getElementById('monthlyPerfChart'), {
        type: 'bar',
        data: {
            labels: monthlyPerf.map(r => r.ym),
            datasets: [
                { label: 'Total INA-CBG (Rp)', data: monthlyPerf.map(r => Number(r.total_inacbg)), backgroundColor: 'rgba(37,99,235,0.8)' },
                { label: 'Total Tarif RS (Rp)', data: monthlyPerf.map(r => Number(r.total_rs)), backgroundColor: 'rgba(100,116,139,0.65)' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
