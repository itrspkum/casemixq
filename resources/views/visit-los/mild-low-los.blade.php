@extends('layouts.app')

@section('title', 'Keparahan Ringan, LOS Rendah & Keparahan Berat')
@section('page-title', 'Analisis Kunjungan & LOS — Keparahan Ringan vs LOS Rendah & Keparahan Berat')
@section('page-subtitle', 'Deteksi anomali Severity Ringan dengan LOS panjang (undercoding) serta LOS Rendah dengan Keparahan Berat (risiko audit)')

@section('content')
@include('visit-los._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Rawat Inap</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total_ri']) }}</div>
            <small class="text-muted">Keparahan Ringan (Sev 1): {{ $s['mild_count'] }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Keparahan Ringan + LOS Panjang (&ge;5 hr)</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['mild_long_los_count']) }}</div>
            <small class="text-muted">Potensi pemulihan: Rp {{ number_format($s['potential_undercoding_gain'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">LOS Rendah RI (&le; 2 Hari)</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['low_los_count']) }}</div>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">LOS Rendah + Keparahan Berat (Sev II/III)</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['low_los_severe_count']) }}</div>
            <small class="text-muted">Wajib bukti kegawatdaruratan / rujuk / meninggal</small>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-up-circle text-warning me-2"></i>Keparahan Ringan (Sev 1) dengan LOS Panjang (&ge; 5 Hari)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>DPJP &amp; ICD-10</th><th class="text-center">LOS</th><th>Catatan Potensi Undercoding</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['mild_long_los'] as $row)
                            <tr>
                                <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                                <td>{{ $row['claim']->dpjp_name ?: '-' }} <span class="badge bg-dark-subtle text-dark">{{ $row['claim']->primary_icd10 }}</span></td>
                                <td class="text-center fw-bold">{{ $row['claim']->los_days }} hr</td>
                                <td class="text-muted">{{ $row['issue'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-octagon text-danger me-2"></i>LOS Rendah (&le; 2 Hari) dengan Keparahan Berat (Sev II / III)</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr><th>No. SEP</th><th>DPJP &amp; Sev</th><th class="text-center">LOS</th><th>Catatan Risiko Verifikasi</th></tr>
                    </thead>
                    <tbody>
                        @foreach($data['low_los_severe'] as $row)
                            <tr>
                                <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                                <td>{{ $row['claim']->dpjp_name ?: '-' }} <span class="badge bg-danger">Sev {{ $row['claim']->severity_level }}</span></td>
                                <td class="text-center fw-bold text-danger">{{ $row['claim']->los_days }} hr</td>
                                <td class="text-muted">{{ $row['issue'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
