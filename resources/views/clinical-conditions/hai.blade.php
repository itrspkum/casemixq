@extends('layouts.app')

@section('title', 'Infeksi Nosokomial (HAI)')
@section('page-title', 'Visualisasi Kondisi Spesifik — Infeksi Nosokomial (Hospital-Acquired Infection)')
@section('page-subtitle', 'Deteksi kode HAI eksplisit (Y95, T81.4, T83.5, T80.2) serta skrining suspek VAP/ISK/Sepsis sekunder pada rawat inap')

@section('content')
@include('clinical-conditions._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Kasus Terdeteksi / Suspek HAI</div>
            <div class="fs-3 fw-bold mt-1">{{ number_format($s['total']) }}</div>
            <small class="text-muted">Rata-rata LOS: {{ $s['avg_los'] }} hari</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">HAI Terkode Eksplisit</div>
            <div class="fs-3 fw-bold text-danger mt-1">{{ number_format($s['explicit_count']) }}</div>
            <small class="text-muted">Y95 / T81.4 (SSI) / T83.5 (CAUTI) / T80.2</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Suspek VAP (Ventilator + Pneumonia)</div>
            <div class="fs-3 fw-bold text-warning-emphasis mt-1">{{ number_format($s['vap_suspect_count']) }}</div>
            <small class="text-muted">Perlu klarifikasi PPI &amp; POA</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-info">
            <div class="small text-muted fw-semibold">Suspek Infeksi Sekunder Rawat Lama</div>
            <div class="fs-3 fw-bold text-info-emphasis mt-1">{{ number_format($s['secondary_suspect_count']) }}</div>
            <small class="text-muted">LOS &ge; 5 hr dengan Sepsis/ISK/Pneumonia</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-pie-chart text-danger me-2"></i>Distribusi Kategori Infeksi Nosokomial (HAI)</h6>
            <div style="height:230px;"><canvas id="haiChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-2"><i class="bi bi-shield-exclamation text-warning me-2"></i>Panduan Klarifikasi PPI &amp; Status POA (Present on Admission)</h6>
            <ul class="small text-muted mb-0">
                <li><strong>Bedakan POA vs Nosokomial:</strong> Infeksi yang sudah ada saat pasien masuk (<em>community-acquired</em>) bukan HAI. Jika muncul &ge; 48 jam pasca masuk RS atau pasca tindakan, koordinasikan dengan Komite PPI.</li>
                <li><strong>Kode Spesifik HAI:</strong> Infeksi luka operasi gunakan <code>T81.4</code>, infeksi saluran kemih akibat kateter <code>T83.5</code>, infeksi infus <code>T80.2</code>, serta penanda nosokomial <code>Y95</code>.</li>
                <li><strong>Dampak Klaim &amp; Mutu:</strong> Verifikasi kelengkapan kultur, antibiotik definitif, dan catatan infeksi di CPPT agar tidak menimbulkan sengketa klaim.</li>
            </ul>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Daftar Kasus HAI &amp; Suspek Infeksi Nosokomial</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>DPJP &amp; LOS</th>
                    <th>Kategori HAI</th>
                    <th>Kode Terkait</th>
                    <th>Rekomendasi PPI &amp; Casemix</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['cases'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td>
                            <div class="fw-semibold">{{ $row['claim']->dpjp_name ?: '-' }}</div>
                            <small class="text-muted">LOS: {{ $row['claim']->los_days }} hr | {{ $row['claim']->poli_name ?: '-' }}</small>
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['is_explicit_hai'] ? 'danger' : 'warning text-dark' }}">{{ $row['risk_label'] }}</span>
                            <div class="small text-muted mt-1">{{ $row['category'] }}</div>
                        </td>
                        <td>
                            <div><strong>DX:</strong> {{ implode(', ', $row['matched_codes']) }}</div>
                            @if(!empty($row['icd9']))
                                <div class="text-muted"><strong>PX:</strong> {{ implode(', ', $row['icd9']) }}</div>
                            @endif
                        </td>
                        <td class="text-muted">{{ $row['notes'] }}</td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
</div>
@endsection

@push('scripts')
<script>
    const haiData = @json($data['breakdown']);
    new Chart(document.getElementById('haiChart'), {
        type: 'doughnut',
        data: {
            labels: Object.keys(haiData),
            datasets: [{ data: Object.values(haiData), backgroundColor: ['#dc2626', '#f97316', '#eab308'] }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
