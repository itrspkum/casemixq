@extends('layouts.app')

@section('title', 'Metrik Keuangan — ARPP & ARPV')
@section('page-title', 'Metrik Keuangan — ARPP & ARPV')
@section('page-subtitle', 'Average Revenue Per Patient (ARPP) dan Average Revenue Per Visit (ARPV) keseluruhan, Rawat Inap, Rawat Jalan, per Poli & DPJP')

@section('content')
@include('financial-metrics._nav')

@php
    $ov = $arppArpv['overall'];
    $ri = $arppArpv['ri'];
    $rj = $arppArpv['rj'];
@endphp

<div class="row g-3 mb-4">
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">ARPP Keseluruhan (Per Pasien)</div>
            <div class="fs-4 fw-bold text-primary mt-1">Rp {{ number_format($ov['arpp'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($ov['patients']) }} pasien unik ({{ $ov['visit_per_patient'] }} kunjungan/pasien)</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">ARPV Keseluruhan (Per Kunjungan)</div>
            <div class="fs-4 fw-bold text-info-emphasis mt-1">Rp {{ number_format($ov['arpv'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($ov['visits']) }} total kunjungan | Biaya RS: Rp {{ number_format($ov['avg_cost_per_visit'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">ARPP / ARPV Rawat Inap (RI)</div>
            <div class="small fw-bold text-primary mt-1">ARPP RI: Rp {{ number_format($ri['arpp'], 0, ',', '.') }}</div>
            <div class="small fw-bold text-success">ARPV RI: Rp {{ number_format($ri['arpv'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($ri['patients']) }} pasien / {{ number_format($ri['visits']) }} SEP RI</small>
        </div>
    </div>
    <div class="col-md-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">ARPP / ARPV Rawat Jalan (RJ)</div>
            <div class="small fw-bold text-primary mt-1">ARPP RJ: Rp {{ number_format($rj['arpp'], 0, ',', '.') }}</div>
            <div class="small fw-bold text-warning-emphasis">ARPV RJ: Rp {{ number_format($rj['arpv'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($rj['patients']) }} pasien / {{ number_format($rj['visits']) }} SEP RJ</small>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-hospital text-primary me-2"></i>ARPP &amp; ARPV per Poli / Unit</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Poli / Unit</th>
                            <th class="text-center">Pasien / SEP</th>
                            <th class="text-end">ARPP (Rp)</th>
                            <th class="text-end">ARPV (Rp)</th>
                            <th class="text-end">Margin / Visit</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($arppArpv['by_poli'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['poli'] }}</td>
                                <td class="text-center">{{ $row['patients'] }} / {{ $row['visits'] }}</td>
                                <td class="text-end fw-semibold text-primary">Rp {{ number_format($row['arpp'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($row['arpv'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold {{ $row['margin_per_visit'] >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $row['margin_per_visit'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['margin_per_visit']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-person-badge text-success me-2"></i>ARPP &amp; ARPV per Dokter DPJP</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Dokter DPJP</th>
                            <th class="text-center">Pasien / SEP</th>
                            <th class="text-end">ARPP (Rp)</th>
                            <th class="text-end">ARPV (Rp)</th>
                            <th class="text-end">Total Revenue</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($arppArpv['by_dpjp'] as $row)
                            <tr>
                                <td class="fw-semibold">{{ $row['dpjp'] }}</td>
                                <td class="text-center">{{ $row['patients'] }} / {{ $row['visits'] }}</td>
                                <td class="text-end fw-semibold text-primary">Rp {{ number_format($row['arpp'], 0, ',', '.') }}</td>
                                <td class="text-end">Rp {{ number_format($row['arpv'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold">Rp {{ number_format($row['total_revenue'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
