@extends('layouts.app')

@section('title', 'Metrik Keuangan — Kunjungan & Biaya per INA-CBG')
@section('page-title', 'Metrik Keuangan — Kunjungan & Biaya per INA-CBG (Rajal / Ranap)')
@section('page-subtitle', 'Distribusi volume kunjungan, biaya RS aktual, tarif INA-CBG, selisih klaim, dan deteksi outlier per kelompok INA-CBG')

@section('content')
@include('financial-metrics._nav')

@php $sum = $inacbgMetrics['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-md-6">
        <div class="card kpi-card p-3 border-start border-4 border-primary">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold">Rawat Inap (Ranap / RI)</div>
                    <div class="fs-4 fw-bold">{{ number_format($sum['ri_visits']) }} Kunjungan</div>
                </div>
                <div class="text-end small">
                    <div>INA-CBG: <strong class="text-primary">Rp {{ number_format($sum['ri_inacbg'], 0, ',', '.') }}</strong></div>
                    <div>Biaya RS: <strong>Rp {{ number_format($sum['ri_rs'], 0, ',', '.') }}</strong></div>
                    @php $riDiff = $sum['ri_inacbg'] - $sum['ri_rs']; @endphp
                    <div class="fw-bold {{ $riDiff >= 0 ? 'text-success' : 'text-danger' }}">
                        Selisih: {{ $riDiff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($riDiff), 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
    <div class="col-md-6">
        <div class="card kpi-card p-3 border-start border-4 border-info">
            <div class="d-flex justify-content-between">
                <div>
                    <div class="small text-muted fw-semibold">Rawat Jalan (Rajal / RJ)</div>
                    <div class="fs-4 fw-bold">{{ number_format($sum['rj_visits']) }} Kunjungan</div>
                </div>
                <div class="text-end small">
                    <div>INA-CBG: <strong class="text-primary">Rp {{ number_format($sum['rj_inacbg'], 0, ',', '.') }}</strong></div>
                    <div>Biaya RS: <strong>Rp {{ number_format($sum['rj_rs'], 0, ',', '.') }}</strong></div>
                    @php $rjDiff = $sum['rj_inacbg'] - $sum['rj_rs']; @endphp
                    <div class="fw-bold {{ $rjDiff >= 0 ? 'text-success' : 'text-danger' }}">
                        Selisih: {{ $rjDiff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($rjDiff), 0, ',', '.') }}
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-hospital text-primary me-2"></i>Kunjungan &amp; Biaya per Kode INA-CBG — Rawat Inap (Ranap)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>Kode INA-CBG</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Kunjungan</th>
                    <th class="text-center">Rata LOS</th>
                    <th class="text-end">Total INA-CBG</th>
                    <th class="text-end">Total Biaya RS</th>
                    <th class="text-end">Rata Biaya RS</th>
                    <th class="text-end">Selisih</th>
                    <th class="text-center">Outlier</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inacbgMetrics['ri'] as $row)
                    <tr>
                        <td><span class="badge bg-primary-subtle text-primary fw-bold">{{ $row['inacbg_code'] }}</span></td>
                        <td>{{ $row['inacbg_desc'] }}</td>
                        <td class="text-center fw-bold">{{ $row['visits'] }}</td>
                        <td class="text-center">{{ $row['avg_los'] }} hr</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($row['total_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['total_rs'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['avg_rs'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['selisih']), 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($row['outlier_count'] > 0)
                                <span class="badge bg-danger">{{ $row['outlier_count'] }}</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-person-walking text-info me-2"></i>Kunjungan &amp; Biaya per Kode INA-CBG — Rawat Jalan (Rajal)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>Kode INA-CBG</th>
                    <th>Deskripsi</th>
                    <th class="text-center">Kunjungan</th>
                    <th class="text-end">Total INA-CBG</th>
                    <th class="text-end">Total Biaya RS</th>
                    <th class="text-end">Rata INA-CBG</th>
                    <th class="text-end">Rata Biaya RS</th>
                    <th class="text-end">Selisih</th>
                    <th class="text-center">Outlier</th>
                </tr>
            </thead>
            <tbody>
                @foreach($inacbgMetrics['rj'] as $row)
                    <tr>
                        <td><span class="badge bg-info-subtle text-info-emphasis fw-bold">{{ $row['inacbg_code'] }}</span></td>
                        <td>{{ $row['inacbg_desc'] }}</td>
                        <td class="text-center fw-bold">{{ $row['visits'] }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($row['total_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['total_rs'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['avg_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['avg_rs'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold {{ $row['selisih'] >= 0 ? 'text-success' : 'text-danger' }}">
                            {{ $row['selisih'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['selisih']), 0, ',', '.') }}
                        </td>
                        <td class="text-center">
                            @if($row['outlier_count'] > 0)
                                <span class="badge bg-danger">{{ $row['outlier_count'] }}</span>
                            @else
                                <span class="text-muted">0</span>
                            @endif
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection
