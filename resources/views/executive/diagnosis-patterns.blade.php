@extends('layouts.app')

@section('title', 'Analisis Eksekutif — Analisis Pola Diagnosis & Prosedur')
@section('page-title', 'Analisis Eksekutif — Pola Diagnosis (ICD-10) &amp; Prosedur (ICD-9-CM)')
@section('page-subtitle', 'Pemetaan volume kasus diagnosis utama tertinggi, komorbid/sekunder terbanyak, dan profil margin per diagnosis &amp; tindakan medis')

@section('content')
@include('executive._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Variasi Diagnosis Utama (ICD-10)</div>
            <div class="fs-4 fw-bold text-primary mt-1">{{ number_format($s['unique_primary_dx']) }} kode unik</div>
            <small class="text-muted">Diagnosis terbanyak: {{ $s['top_dx_code'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Volume Diagnosis Teratas</div>
            <div class="fs-4 fw-bold text-success mt-1">{{ number_format($s['top_dx_count']) }} kasus</div>
            <small class="text-muted">Kode {{ $s['top_dx_code'] }} pada filter aktif</small>
        </div>
    </div>
    <div class="col-sm-12 col-xl-4">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Variasi Prosedur / Tindakan (ICD-9-CM)</div>
            <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($s['unique_procedures']) }} kode unik</div>
            <small class="text-muted">Terekam pada berkas TXT aktif</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill text-primary me-2"></i>10 Besar Diagnosis Utama (ICD-10)</h6>
            <div style="height:260px;"><canvas id="topDxChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-tags text-warning me-2"></i>15 Besar Diagnosis Sekunder / Komorbid</h6>
            <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Kode ICD-10 Sekunder</th><th class="text-end">Frekuensi</th></tr>
                    </thead>
                    <tbody>
                        @forelse($data['top_secondary'] as $sec)
                            <tr>
                                <td class="fw-semibold">{{ $sec['code'] }}</td>
                                <td class="text-end"><span class="badge bg-secondary-subtle text-dark">{{ number_format($sec['count']) }} kasus</span></td>
                            </tr>
                        @empty
                            <tr><td colspan="2" class="text-center text-muted py-3">Belum ada diagnosis sekunder terekam.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-clipboard2-pulse text-primary me-2"></i>Pola Diagnosis Utama (ICD-10) Terhadap Tarif &amp; Margin</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Kode</th>
                            <th>Deskripsi</th>
                            <th class="text-center">Kasus</th>
                            <th class="text-center">Rata LOS</th>
                            <th class="text-end">Total INA-CBG</th>
                            <th class="text-end">Margin</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['top_diagnoses'] as $d)
                            <tr>
                                <td class="fw-bold text-primary">{{ $d['code'] }}</td>
                                <td>{{ $d['desc'] }}</td>
                                <td class="text-center">{{ number_format($d['count']) }}</td>
                                <td class="text-center">{{ $d['avg_los'] }} hr</td>
                                <td class="text-end">Rp {{ number_format($d['total_inacbg'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold {{ $d['margin'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $d['margin'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($d['margin']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-tools text-info me-2"></i>Top Prosedur / Tindakan Medis (ICD-9-CM)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>Kode Prosedur</th>
                            <th class="text-center">Frekuensi</th>
                            <th class="text-end">Total INA-CBG</th>
                            <th class="text-end">Total Tarif RS</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['top_procedures'] as $p)
                            <tr>
                                <td class="fw-bold">{{ $p['code'] }}</td>
                                <td class="text-center">{{ number_format($p['count']) }}</td>
                                <td class="text-end text-primary fw-semibold">Rp {{ number_format($p['total_inacbg'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($p['total_rs'], 0, ',', '.') }}</td>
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
    const topDx = @json($data['top_diagnoses']->take(10)->values());
    new Chart(document.getElementById('topDxChart'), {
        type: 'bar',
        data: {
            labels: topDx.map(d => d.code),
            datasets: [{
                label: 'Jumlah Kasus',
                data: topDx.map(d => Number(d.count)),
                backgroundColor: 'rgba(37,99,235,0.82)'
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
