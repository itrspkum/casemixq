@extends('layouts.app')

@section('title', 'Metrik Keuangan — Potensi Top Up, Outlier & Sanding')
@section('page-title', 'Komponen Biaya, Potensi Top Up, Outlier, Naik Kelas & Sanding Sebelum–Sesudah')
@section('page-subtitle', 'Bedah rincian komponen billing RS, Special CMG / potensi top up legal, klaim outlier, naik kelas, dan perbandingan sebelum–sesudah')

@section('content')
@include('financial-metrics._nav')

@php
    $topup = $deepMetrics['topup_summary'];
    $out = $deepMetrics['outlier_summary'];
    $nk = $deepMetrics['naik_kelas_summary'];
    $sand = $deepMetrics['sanding'];
@endphp

{{-- KPI Ringkas --}}
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Potensi Top Up Legal (Setelah Verifikasi)</div>
            <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($topup['potential_legal_opt'], 0, ',', '.') }}</div>
            <small class="text-muted">Special CMG Aktual TXT: Rp {{ number_format($topup['actual_sp_sr_si_sd'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Klaim Outlier (Biaya / LOS)</div>
            <div class="fs-4 fw-bold text-danger mt-1">{{ number_format($out['total']) }} SEP</div>
            <small class="text-muted">{{ $out['cost_outliers'] }} outlier biaya | {{ $out['los_outliers'] }} outlier LOS (&ge;14 hr)</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Naik Kelas &amp; Poli Eksekutif</div>
            <div class="fs-4 fw-bold text-info-emphasis mt-1">{{ number_format($nk['count']) }} SEP</div>
            <small class="text-muted">Selisih biaya naik kelas: Rp {{ number_format($nk['total_selisih_naik_kelas'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Komponen Billing Terdeteksi</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($deepMetrics['total_billing_captured'], 0, ',', '.') }}</div>
            <small class="text-muted">Rincian 18 pos biaya E-Klaim</small>
        </div>
    </div>
</div>

{{-- Sanding Sebelum–Sesudah & Komponen Biaya --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-left-right text-primary me-2"></i>Sanding Sebelum – Sesudah (Optimalisasi &amp; Selisih Klaim)</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-3">
                    <thead class="table-light">
                        <tr>
                            <th>Skenario Sanding</th>
                            <th class="text-end">Nilai Klaim / INA-CBG</th>
                            <th class="text-end">Tarif RS</th>
                            <th class="text-end">Selisih Klaim</th>
                        </tr>
                    </thead>
                    <tbody>
                        <tr>
                            <td class="fw-semibold">Sebelum Verifikasi (Baseline TXT)</td>
                            <td class="text-end">Rp {{ number_format($sand['before_claim'], 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sand['total_tarif_rs'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold {{ $sand['before_gap'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $sand['before_gap'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sand['before_gap']), 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Sesudah Verifikasi — Konservatif</td>
                            <td class="text-end text-success fw-semibold">Rp {{ number_format($sand['after_conservative'], 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sand['total_tarif_rs'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold {{ $sand['after_conservative_gap'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $sand['after_conservative_gap'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sand['after_conservative_gap']), 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr>
                            <td class="fw-semibold">Sesudah Verifikasi — Moderat</td>
                            <td class="text-end text-primary fw-semibold">Rp {{ number_format($sand['after_moderate'], 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sand['total_tarif_rs'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold {{ $sand['after_moderate_gap'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $sand['after_moderate_gap'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sand['after_moderate_gap']), 0, ',', '.') }}
                            </td>
                        </tr>
                        <tr class="table-success">
                            <td class="fw-bold">Sesudah Verifikasi — Potensi Maksimal Legal</td>
                            <td class="text-end fw-bold">Rp {{ number_format($sand['after_potential'], 0, ',', '.') }}</td>
                            <td class="text-end">Rp {{ number_format($sand['total_tarif_rs'], 0, ',', '.') }}</td>
                            <td class="text-end fw-bold {{ $sand['after_potential_gap'] >= 0 ? 'text-success' : 'text-danger' }}">
                                {{ $sand['after_potential_gap'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sand['after_potential_gap']), 0, ',', '.') }}
                            </td>
                        </tr>
                    </tbody>
                </table>
            </div>

            @if($sand['idrg_count'] > 0)
                <div class="alert alert-light border small mb-0">
                    <div class="fw-bold mb-1"><i class="bi bi-diagram-3 text-info me-1"></i>Sanding Tarif INA-CBG vs iDRG ({{ $sand['idrg_count'] }} SEP memiliki data iDRG):</div>
                    <div class="d-flex justify-content-between">
                        <span>Total INA-CBG: <strong>Rp {{ number_format($sand['idrg_inacbg_total'], 0, ',', '.') }}</strong></span>
                        <span>Total iDRG: <strong class="text-primary">Rp {{ number_format($sand['idrg_total'], 0, ',', '.') }}</strong></span>
                        <span class="fw-bold {{ $sand['idrg_diff'] >= 0 ? 'text-success' : 'text-danger' }}">
                            Selisih: {{ $sand['idrg_diff'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($sand['idrg_diff']), 0, ',', '.') }}
                        </span>
                    </div>
                </div>
            @endif
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart text-warning me-2"></i>Rincian Komponen Biaya RS (Billing Group E-Klaim)</h6>
            <div style="max-height:290px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr><th>Komponen Biaya</th><th class="text-end">Total Nominal</th><th class="text-end">Porsi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($deepMetrics['component_totals'] as $comp)
                            @php
                                $pct = $deepMetrics['total_billing_captured'] > 0
                                    ? round(($comp['amount'] / $deepMetrics['total_billing_captured']) * 100, 1)
                                    : 0;
                            @endphp
                            @if($comp['amount'] > 0)
                            <tr>
                                <td class="fw-semibold">{{ $comp['label'] }}</td>
                                <td class="text-end">Rp {{ number_format($comp['amount'], 0, ',', '.') }}</td>
                                <td class="text-end"><span class="badge bg-light text-dark border">{{ $pct }}%</span></td>
                            </tr>
                            @endif
                        @endforeach
                        @if($deepMetrics['total_billing_captured'] <= 0)
                            <tr><td colspan="3" class="text-center text-muted py-3">Rincian komponen billing_group tidak tersedia pada file TXT aktif.</td></tr>
                        @endif
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Potensi Top Up & Outlier --}}
<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-up-right-circle text-success me-2"></i>Daftar Klaim dengan Potensi Top Up / Special CMG</h6>
            <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>DPJP &amp; INA-CBG</th>
                            <th class="text-end">Sebelum</th>
                            <th class="text-end">Top Up</th>
                            <th class="text-end">Sesudah</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deepMetrics['topup_rows'] as $row)
                            <tr>
                                <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                                <td>
                                    <div class="fw-semibold">{{ $row['dpjp'] }}</div>
                                    <small class="text-muted">{{ $row['inacbg_code'] }}</small>
                                </td>
                                <td class="text-end">Rp {{ number_format($row['claim_value'], 0, ',', '.') }}</td>
                                <td class="text-end text-success fw-bold">+Rp {{ number_format($row['potential_topup_opt'] + $row['topup_actual_total'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-primary">Rp {{ number_format($row['after_opt_potential'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Tidak ada klaim dengan potensi top up terbuka.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle text-danger me-2"></i>Daftar Klaim Outlier (Biaya &ge; 1.5x / Defisit &ge; 5 Jt / LOS &ge; 14 Hr)</h6>
            <div class="table-responsive" style="max-height:360px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>DPJP &amp; LOS</th>
                            <th class="text-end">INA-CBG</th>
                            <th class="text-end">Tarif RS</th>
                            <th class="text-end">Selisih</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($deepMetrics['outliers'] as $row)
                            <tr>
                                <td>
                                    <a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a>
                                    <div>
                                        @if($row['is_cost_outlier'])<span class="badge bg-danger">Biaya {{ $row['cost_ratio'] }}x</span>@endif
                                        @if($row['is_los_outlier'])<span class="badge bg-warning text-dark">LOS {{ $row['claim']->los_days }} hr</span>@endif
                                    </div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $row['dpjp'] }}</div>
                                    <small class="text-muted">{{ $row['inacbg_code'] }}</small>
                                </td>
                                <td class="text-end">Rp {{ number_format($row['tarif_inacbg'], 0, ',', '.') }}</td>
                                <td class="text-end fw-semibold">Rp {{ number_format($row['tarif_rs'], 0, ',', '.') }}</td>
                                <td class="text-end fw-bold text-danger">
                                    {{ $row['selisih_klaim'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($row['selisih_klaim']), 0, ',', '.') }}
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Tidak ditemukan klaim outlier pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

{{-- Naik Kelas --}}
<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-award text-info me-2"></i>Daftar Klaim Naik Kelas / VIP / Poli Eksekutif</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small mb-0">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>DPJP &amp; Layanan</th>
                    <th>Keterangan Naik Kelas</th>
                    <th class="text-end">Tarif INA-CBG</th>
                    <th class="text-end">Tarif RS</th>
                    <th class="text-end">Selisih Naik Kelas</th>
                </tr>
            </thead>
            <tbody>
                @forelse($deepMetrics['naik_kelas_rows'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>{{ $row['dpjp'] }} ({{ $row['jenis_pelayanan'] }})</td>
                        <td><span class="badge bg-info-subtle text-info-emphasis">{{ $row['naik_kelas_label'] }}</span></td>
                        <td class="text-end">Rp {{ number_format($row['tarif_inacbg'], 0, ',', '.') }}</td>
                        <td class="text-end">Rp {{ number_format($row['tarif_rs'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold">Rp {{ number_format($row['naik_kelas_nominal'], 0, ',', '.') }}</td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-3">Tidak ada klaim naik kelas / poli eksekutif pada data aktif.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</div>
@endsection
