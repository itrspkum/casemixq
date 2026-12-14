@if(($connectivityStats['total_claims'] ?? 0) > 0)
<div class="card card-exec p-4 mt-4 border-start border-4 border-success">
    <div class="d-flex flex-wrap justify-content-between align-items-center gap-2 mb-3">
        <div>
            <h6 class="fw-bold mb-0 text-success"><i class="bi bi-diagram-3-fill me-2"></i>Peta Keterhubungan Data TXT ke Seluruh Menu Aplikasi</h6>
            <small class="text-muted">Seluruh {{ number_format($connectivityStats['total_claims']) }} SEP dari file TXT aktif otomatis tersambung ke seluruh modul di bawah ini — klik untuk melihat detail.</small>
        </div>
        <span class="badge bg-success-subtle text-success">RI: {{ number_format($connectivityStats['ri_count']) }} SEP | RJ: {{ number_format($connectivityStats['rj_count']) }} SEP</span>
    </div>
    <div class="row g-2 small">
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('dashboard') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-primary"><i class="bi bi-speedometer2 me-1"></i>Dashboard Casemix</div>
                <div class="text-muted">{{ number_format($connectivityStats['total_claims']) }} SEP | Rp {{ number_format($connectivityStats['total_inacbg'], 0, ',', '.') }}</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('analysis.index') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-primary"><i class="bi bi-cpu me-1"></i>Analisis Klaim</div>
                <div class="text-muted">{{ number_format($connectivityStats['total_claims']) }} SEP | {{ number_format($connectivityStats['recommendations_count']) }} temuan AI</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('pending.index') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-warning-emphasis"><i class="bi bi-shield-exclamation me-1"></i>Deteksi Pending</div>
                <div class="text-muted">{{ number_format($connectivityStats['risk_high_count']) }} SEP risiko tinggi/sangat tinggi</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('revenue.index') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-success"><i class="bi bi-graph-up-arrow me-1"></i>Analisis Untung/Rugi</div>
                <div class="text-muted">Selisih: {{ $connectivityStats['net_diff'] >= 0 ? '+' : '-' }}Rp {{ number_format(abs($connectivityStats['net_diff']), 0, ',', '.') }}</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('fragmentation.index') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-danger"><i class="bi bi-layers-half me-1"></i>Klaim Fragmentasi BPJS</div>
                <div class="text-muted">{{ number_format($connectivityStats['frag_red_count']) }} indikasi &le; 7 hari ({{ number_format($connectivityStats['rj_count']) }} RJ)</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('purification.index') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-warning-emphasis"><i class="bi bi-funnel-fill me-1"></i>Purifikasi &amp; Libur</div>
                <div class="text-muted">{{ number_format($connectivityStats['purif_issues']) }} isu berkas | {{ number_format($connectivityStats['purif_holidays']) }} SEP libur</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('financial-metrics.dpjp') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-primary"><i class="bi bi-person-vcard me-1"></i>Metrik Keuangan</div>
                <div class="text-muted">{{ number_format($connectivityStats['dpjp_count']) }} DPJP | ARPP, ARPV &amp; Top-Up</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('clinical-conditions.dm-amputation') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-info-emphasis"><i class="bi bi-activity me-1"></i>Kondisi Spesifik</div>
                <div class="text-muted">Ulkus DM, Neuropati, HAI, Apendisitis</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('tariff-coding.icd10') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-dark"><i class="bi bi-file-earmark-medical me-1"></i>Kesesuaian Tarif &amp; Koding</div>
                <div class="text-muted">Audit ICD-10, Bedah, Darah &amp; Cross-Check</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('visit-los.radar') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-dark"><i class="bi bi-radar me-1"></i>Kunjungan &amp; LOS</div>
                <div class="text-muted">Radar Berisiko, Readmisi, PRB, LOS</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('claim-recap.summary') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-primary"><i class="bi bi-pie-chart-fill me-1"></i>Rekap &amp; Jelajah Data</div>
                <div class="text-muted">{{ number_format($connectivityStats['total_claims']) }} SEP | CMG, Alkes/Darah/Obat</div>
            </a>
        </div>
        <div class="col-sm-6 col-md-4 col-lg-3">
            <a href="{{ route('executive.opportunities-risks') }}" class="d-block p-2 rounded border bg-white text-decoration-none text-dark h-100">
                <div class="fw-bold text-success"><i class="bi bi-bullseye me-1"></i>Analisis Eksekutif</div>
                <div class="text-muted">Peluang &amp; Risiko Rp, BOR, Pola LOS/Dx</div>
            </a>
        </div>
    </div>
</div>
@endif
