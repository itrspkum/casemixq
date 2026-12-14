@extends('layouts.app')

@section('title', 'Neuropati DM — Kesesuaian PNPK')
@section('page-title', 'Visualisasi Kondisi Spesifik — Neuropati DM (Kesesuaian PNPK)')
@section('page-subtitle', 'Audit kepatuhan pairing Dagger-Asterisk (E1x.4 + G63.2/G59.0) serta kesesuaian PNPK Diabetes Melitus')

@section('content')
@include('clinical-conditions._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus Neuropati DM</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total']) }}</div>
            <small class="text-muted">{{ $s['ri_count'] }} RI | {{ $s['rj_count'] }} RJ</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Sesuai PNPK &amp; Dagger-Asterisk</div>
            <div class="fs-3 fw-bold text-success mt-1">{{ number_format($s['compliant_count']) }}</div>
            <small class="text-muted">E1x.4 berpasangan G63.2 / G59.0</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Perlu Lengkapi Kode Pasangan</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['pairing_issue_count']) }}</div>
            <small class="text-muted">Kaidah Dagger-Asterisk belum lengkap</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Perlu Justifikasi Rawat Inap</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['ri_justification_count']) }}</div>
            <small class="text-muted">RI tanpa komorbiditas/tindakan penyerta</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-5">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Kepatuhan PNPK &amp; Pairing Koding</h6>
            <div style="height:230px;"><canvas id="dmNeuroChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-journal-medical text-info me-2"></i>Checklist Kesesuaian PNPK Neuropati Diabetikum</h6>
            <ul class="small text-muted mb-0">
                <li><strong>Aturan Dagger–Asterisk ICD-10:</strong> Diagnosis DM komplikasi neurologis (<code>E10.4–E14.4</code>&#8224;) wajib dipasangkan dengan manifestasi polineuropati diabetik (<code>G63.2*</code>) atau mononeuropati (<code>G59.0*</code>).</li>
                <li><strong>Kriteria Rawat Jalan vs Rawat Inap:</strong> Sesuai PNPK DM, neuropati diabetikum umumnya ditatalaksana di Rawat Jalan; Rawat Inap memerlukan bukti klinis kuat (nyeri neuropatik berat refrakter, krisis hiperglikemia, atau komplikasi akut lain).</li>
                <li><strong>Bukti Penunjang:</strong> Dokumentasikan pemeriksaan sensorik (tes monofilamen/refleks), HbA1c, dan terapi simptomatik pada CPPT/Resume Medis.</li>
            </ul>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Kasus Neuropati DM</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Layanan &amp; DPJP</th>
                    <th>Kode ICD-10</th>
                    <th>Checklist PNPK</th>
                    <th>Status &amp; Catatan PNPK</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['cases'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <span class="badge bg-{{ $row['claim']->jenis_pelayanan === 'RI' ? 'primary' : 'info' }}">{{ $row['claim']->jenis_pelayanan }}</span>
                            <div class="text-muted">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                        </td>
                        <td><strong>{{ implode(', ', $row['icd10']) }}</strong></td>
                        <td>
                            <span class="badge bg-{{ $row['checklist']['kode_dagger_asterisk'] ? 'success' : 'warning text-dark' }}">
                                {{ $row['checklist']['kode_dagger_asterisk'] ? 'Pairing Lengkap' : 'Pairing Kurang' }}
                            </span>
                            <span class="badge bg-{{ $row['checklist']['layanan_sesuai_pnpk'] ? 'success' : 'danger' }}">
                                {{ $row['checklist']['layanan_sesuai_pnpk'] ? 'Layanan Sesuai' : 'Cek Indikasi RI' }}
                            </span>
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['pnpk_status'] === 'SESUAI_PNPK' ? 'success' : 'warning text-dark' }}">{{ $row['category'] }}</span>
                            <div class="text-muted mt-1">{{ $row['notes'] }}</div>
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
    const neuroData = @json($data['breakdown']);
    new Chart(document.getElementById('dmNeuroChart'), {
        type: 'bar',
        data: {
            labels: Object.keys(neuroData),
            datasets: [{ label: 'Jumlah Kasus', data: Object.values(neuroData), backgroundColor: ['#16a34a', '#eab308', '#dc2626'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
