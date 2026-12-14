@extends('layouts.app')

@section('title', 'Rekap Pengajuan Klaim — Alkes, Ambulans, Darah, Obat')
@section('page-title', 'Rekap Pengajuan Klaim (Alkes, Ambulans, Darah & Obat)')
@section('page-subtitle', 'Agregasi komponen pengajuan Alkes/BMHP, Ambulans/Rujukan, Pelayanan Darah, dan Obat-obatan beserta tren multi-bulan')

@section('content')
@include('claim-recap._nav')

@php $t = $data['totals']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Alkes &amp; BMHP (+ Sewa Alat)</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($t['alkes_amt'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($t['alkes_cases']) }} klaim tercatat</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Ambulans / Kasus Rujukan</div>
            <div class="fs-5 fw-bold text-warning-emphasis mt-1">Rp {{ number_format($t['ambulance_amt'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($t['ambulance_cases']) }} klaim terdeteksi rujukan/ambulans</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Pelayanan Darah (Transfusi)</div>
            <div class="fs-5 fw-bold text-danger mt-1">Rp {{ number_format($t['blood_amt'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($t['blood_cases']) }} klaim | {{ number_format($t['blood_bags']) }} kantong darah</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Obat-Obatan (Reguler, Kronis, Kemo)</div>
            <div class="fs-5 fw-bold text-success mt-1">Rp {{ number_format($t['drug_amt'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($t['drug_cases']) }} klaim | Kronis/Kemo: Rp {{ number_format($t['drug_chronic_amt'] + $t['drug_chemo_amt'], 0, ',', '.') }}</small>
        </div>
    </div>
</div>

<div class="card card-exec p-3 mb-4">
    <h6 class="fw-bold mb-3"><i class="bi bi-graph-up text-primary me-2"></i>Tren Multi-Bulan Pengajuan Alkes, Darah &amp; Obat</h6>
    <div style="height:250px;"><canvas id="resourceTrendChart"></canvas></div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-table text-primary me-2"></i>Rincian Pengajuan Alkes, Ambulans, Darah &amp; Obat per SEP</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th class="text-end">Alkes &amp; BMHP</th>
                    <th class="text-end">Ambulans / Rujukan</th>
                    <th class="text-end">Pelayanan Darah</th>
                    <th class="text-end">Obat-Obatan</th>
                    <th class="text-end">Total 4 Komponen</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['rows'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <small class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</small>
                        </td>
                        <td class="text-end">Rp {{ number_format($row['alkes_amt'], 0, ',', '.') }}</td>
                        <td class="text-end">
                            @if($row['ambulance_amt'] > 0)
                                Rp {{ number_format($row['ambulance_amt'], 0, ',', '.') }}
                            @elseif($row['ambulance_flag'])
                                <span class="badge bg-warning text-dark">Rujuk/Indikasi</span>
                            @else
                                Rp 0
                            @endif
                        </td>
                        <td class="text-end">
                            Rp {{ number_format($row['blood_amt'], 0, ',', '.') }}
                            @if($row['blood_bags'] > 0)
                                <div class="text-muted" style="font-size:0.74rem;">{{ $row['blood_bags'] }} kantong</div>
                            @endif
                        </td>
                        <td class="text-end">Rp {{ number_format($row['drug_amt'], 0, ',', '.') }}</td>
                        <td class="text-end fw-bold text-primary">Rp {{ number_format($row['total_resource_amt'], 0, ',', '.') }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const resMonthly = @json($data['monthly_resources']);
    new Chart(document.getElementById('resourceTrendChart'), {
        type: 'line',
        data: {
            labels: resMonthly.map(r => r.ym),
            datasets: [
                { label: 'Obat-Obatan (Rp)', data: resMonthly.map(r => r.drug), borderColor: '#16a34a', tension: 0.3 },
                { label: 'Alkes & BMHP (Rp)', data: resMonthly.map(r => r.alkes), borderColor: '#2563eb', tension: 0.3 },
                { label: 'Pelayanan Darah (Rp)', data: resMonthly.map(r => r.blood), borderColor: '#dc2626', tension: 0.3 },
                { label: 'Ambulans (Rp)', data: resMonthly.map(r => r.ambulance), borderColor: '#d97706', tension: 0.3 }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
