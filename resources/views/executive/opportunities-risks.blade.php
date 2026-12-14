@extends('layouts.app')

@section('title', 'Analisis Eksekutif — Ikhtisar Peluang & Risiko (Rp)')
@section('page-title', 'Analisis Eksekutif — Ikhtisar Peluang & Risiko (Rupiah)')
@section('page-subtitle', 'Pemetaan nilai potensi optimasi pendapatan INA-CBG dan paparan risiko finansial pending, fragmentasi, serta selisih negatif dalam Rupiah')

@section('content')
@include('executive._nav')

@php $s = $data['summary']; @endphp
<div class="row g-3 mb-4">
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-primary">
            <div class="small text-muted fw-semibold">Total Nilai Klaim INA-CBG</div>
            <div class="fs-5 fw-bold text-primary mt-1">Rp {{ number_format($s['total_inacbg'], 0, ',', '.') }}</div>
            <small class="text-muted">{{ number_format($s['total_claims']) }} SEP | Tarif RS: Rp {{ number_format($s['total_rs'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-success">
            <div class="small text-muted fw-semibold">Peluang Optimasi Maksimal</div>
            <div class="fs-5 fw-bold text-success mt-1">+Rp {{ number_format($s['potential_gain'], 0, ',', '.') }}</div>
            <small class="text-muted">Konservatif: Rp {{ number_format($s['conservative_gain'], 0, ',', '.') }} | Moderat: Rp {{ number_format($s['moderate_gain'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-danger">
            <div class="small text-muted fw-semibold">Paparan Risiko Pending &amp; Ditolak</div>
            <div class="fs-5 fw-bold text-danger mt-1">Rp {{ number_format($s['total_risk_exposure'], 0, ',', '.') }}</div>
            <small class="text-muted">Pending: Rp {{ number_format($s['actual_pending_val'], 0, ',', '.') }} | AI Tinggi: Rp {{ number_format($s['high_risk_ai_val'], 0, ',', '.') }}</small>
        </div>
    </div>
    <div class="col-sm-6 col-xl-3">
        <div class="card kpi-card p-3 h-100 border-start border-4 border-warning">
            <div class="small text-muted fw-semibold">Risiko Fragmentasi, Purifikasi &amp; Defisit</div>
            <div class="small fw-bold text-danger mt-1">Defisit Tarif RS: Rp {{ number_format($s['loss_deficit_val'], 0, ',', '.') }}</div>
            <small class="text-muted d-block">Fragmentasi &le;7hr: Rp {{ number_format($s['fragmentation_val'], 0, ',', '.') }}</small>
            <small class="text-muted">Purifikasi Berisiko: Rp {{ number_format($s['purification_risk_val'], 0, ',', '.') }}</small>
        </div>
    </div>
</div>

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart-fill text-primary me-2"></i>Peta Peluang vs Risiko Finansial (Rp)</h6>
            <div style="height:260px;"><canvas id="oppRiskBarChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-lightbulb text-success me-2"></i>Rincian Peluang Optimasi per Jenis Temuan AI</h6>
            <div class="table-responsive" style="max-height:260px; overflow-y:auto;">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Kategori Temuan</th>
                            <th class="text-center">Jumlah</th>
                            <th class="text-end">Estimasi Dampak (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($data['rec_buckets'] as $b)
                            <tr>
                                <td class="fw-semibold">{{ $b['label'] }}</td>
                                <td class="text-center"><span class="badge bg-primary-subtle text-primary">{{ number_format($b['count']) }}</span></td>
                                <td class="text-end fw-bold text-success">+Rp {{ number_format($b['impact'], 0, ',', '.') }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="text-center text-muted py-3">Belum ada temuan peluang optimasi pada filter ini.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-arrow-up-right-circle text-success me-2"></i>Top 15 Berkas Peluang Optimasi Terbesar</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>Pasien / DPJP</th>
                            <th>ICD-10 / INA-CBG</th>
                            <th class="text-end">Potensi (Rp)</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['top_opportunities'] as $claim)
                            <tr>
                                <td>
                                    <a href="{{ route('analysis.show', $claim->id) }}" class="fw-semibold text-decoration-none">{{ $claim->no_sep }}</a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $claim->patient_name ?: '-' }}</div>
                                    <small class="text-muted">{{ $claim->dpjp_name ?: '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-light text-dark border">{{ $claim->primary_icd10 ?: '-' }}</span>
                                    <small class="d-block text-muted">{{ $claim->inacbg_code ?: '-' }}</small>
                                </td>
                                <td class="text-end fw-bold text-success">+Rp {{ number_format((float) (optional($claim->financialAnalysis)->potential_after_verification ?? 0), 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-octagon text-danger me-2"></i>Top 15 Berkas Risiko Pending &amp; Defisit Tertinggi</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small datatable">
                    <thead class="table-light">
                        <tr>
                            <th>No. SEP</th>
                            <th>Pasien / DPJP</th>
                            <th>Skor / Status</th>
                            <th class="text-end">Selisih Tarif</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['top_risks'] as $claim)
                            @php $diff = (float) $claim->tarif_inacbg - (float) $claim->tarif_rs; @endphp
                            <tr>
                                <td>
                                    <a href="{{ route('analysis.show', $claim->id) }}" class="fw-semibold text-decoration-none">{{ $claim->no_sep }}</a>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $claim->patient_name ?: '-' }}</div>
                                    <small class="text-muted">{{ $claim->dpjp_name ?: '-' }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-danger-subtle text-danger">Skor {{ optional($claim->riskAssessment)->pending_risk_score ?? 0 }}</span>
                                    <small class="d-block text-muted">{{ strtoupper($claim->claim_status) }}</small>
                                </td>
                                <td class="text-end fw-bold {{ $diff >= 0 ? 'text-success' : 'text-danger' }}">
                                    {{ $diff >= 0 ? '+' : '-' }}Rp {{ number_format(abs($diff), 0, ',', '.') }}
                                </td>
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
    const s = @json($data['summary']);
    new Chart(document.getElementById('oppRiskBarChart'), {
        type: 'bar',
        data: {
            labels: ['Konservatif', 'Moderat', 'Potensi Maks', 'Pending Aktual', 'AI Risiko Tinggi', 'Fragmentasi', 'Purifikasi', 'Defisit RS'],
            datasets: [{
                label: 'Nilai (Rp)',
                data: [
                    Number(s.conservative_gain),
                    Number(s.moderate_gain),
                    Number(s.potential_gain),
                    Number(s.actual_pending_val),
                    Number(s.high_risk_ai_val),
                    Number(s.fragmentation_val),
                    Number(s.purification_risk_val),
                    Number(s.loss_deficit_val)
                ],
                backgroundColor: [
                    'rgba(16,185,129,0.75)',
                    'rgba(5,150,105,0.8)',
                    'rgba(4,120,87,0.9)',
                    'rgba(220,38,38,0.85)',
                    'rgba(239,68,68,0.75)',
                    'rgba(245,158,11,0.8)',
                    'rgba(234,179,8,0.75)',
                    'rgba(153,27,27,0.85)'
                ]
            }]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
