<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>AI Casemix Executive Report</title>
    <style>
        @page { margin: 18mm 16mm 18mm 16mm; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 9.5pt; color: #1e293b; line-height: 1.45; }
        .page-break { page-break-after: always; }
        .header-bar { background: #0f172a; color: #ffffff; padding: 12px 16px; border-radius: 6px; margin-bottom: 14px; }
        .header-bar h1 { margin: 0; font-size: 14pt; }
        .header-bar p { margin: 3px 0 0; font-size: 8.5pt; color: #93c5fd; }
        .page-tag { font-size: 8pt; font-weight: bold; color: #0d9488; text-transform: uppercase; letter-spacing: 0.08em; margin-bottom: 4px; }
        h2 { font-size: 13pt; color: #0f172a; border-bottom: 2px solid #0d9488; padding-bottom: 4px; margin: 0 0 10px; }
        table { width: 100%; border-collapse: collapse; margin-bottom: 12px; font-size: 8.5pt; }
        th, td { border: 1px solid #cbd5e1; padding: 5px 7px; vertical-align: top; }
        th { background: #f1f5f9; color: #0f172a; text-align: left; font-weight: bold; }
        .text-end { text-align: right; }
        .kpi-grid { width: 100%; margin-bottom: 12px; }
        .kpi-box { background: #f8fafc; border: 1px solid #cbd5e1; border-left: 4px solid #2563eb; padding: 8px 10px; }
        .kpi-val { font-size: 12pt; font-weight: bold; color: #0f172a; }
        .bar-wrap { background: #e2e8f0; height: 10px; width: 100%; border-radius: 3px; }
        .bar-fill { background: #2563eb; height: 10px; border-radius: 3px; }
        .box-info { background: #f0fdfa; border: 1px solid #99f6e4; padding: 10px; border-radius: 4px; margin-bottom: 10px; }
        .box-warn { background: #fffbeb; border: 1px solid #fde68a; padding: 10px; border-radius: 4px; margin-bottom: 10px; }
        .footer-note { font-size: 7.5pt; color: #64748b; margin-top: 12px; border-top: 1px solid #e2e8f0; padding-top: 4px; }
    </style>
</head>
<body>
@php
    $d = $reportData;
    $f = $d['financialTotals'];
    $maxRiskCount = max(1, max($d['riskBreakdown']));
@endphp

<!-- HALAMAN 1: EXECUTIVE SUMMARY -->
<div class="page-break">
    <div class="header-bar">
        <h1>AI CASEMIX RS PKU Muhammadiyah Pamotan — LAPORAN EKSEKUTIF DIREKSI</h1>
        <p>{{ $d['hospitalName'] }} (Kode Faskes: {{ $d['hospitalCode'] }} | Kelas {{ $d['hospitalClass'] }}) | Batch: {{ optional($selectedImport)->batch_code ?? 'Agregat' }} | Tanggal: {{ now()->format('d/m/Y H:i') }}</p>
    </div>
    <div class="page-tag">HALAMAN 1 dari 12</div>
    <h2>Executive Summary</h2>
    <table class="kpi-grid">
        <tr>
            <td style="width:25%" class="kpi-box"><div>Total Klaim Dianalisis</div><div class="kpi-val">{{ number_format($d['totalClaims']) }} SEP</div></td>
            <td style="width:25%" class="kpi-box"><div>Total Nilai Klaim</div><div class="kpi-val">Rp {{ number_format($f['current_claim_value'], 0, ',', '.') }}</div></td>
            <td style="width:25%" class="kpi-box" style="border-left-color:#ef4444;"><div>Potensi Kehilangan</div><div class="kpi-val">Rp {{ number_format($f['potential_loss'], 0, ',', '.') }}</div></td>
            <td style="width:25%" class="kpi-box" style="border-left-color:#0d9488;"><div>Optimalisasi Moderat</div><div class="kpi-val">Rp {{ number_format($f['moderate'], 0, ',', '.') }}</div></td>
        </tr>
    </table>
    <div class="box-info">
        <strong>Ringkasan Narasi AI ({{ strtoupper($d['provider']) }}):</strong>
        <p style="white-space:pre-line; margin:6px 0 0;">{{ $d['narrative'] }}</p>
    </div>
    <div class="box-warn">
        <strong>Kepatuhan & Tata Kelola Medis:</strong> Seluruh temuan berasal dari analisis otomatis file TXT E-Klaim dan bersifat indikatif. Klaim yang belum melampirkan berkas rekam medis diberi status <strong>PERLU VERIFIKASI REKAM MEDIS</strong>. Sistem melarang segala bentuk upcoding atau manipulasi diagnosis.
    </div>
    <div class="footer-note">Halaman 1 — Executive Summary | {{ $d['hospitalName'] }}</div>
</div>

<!-- HALAMAN 2: RINGKASAN KONDISI KLAIM BPJS -->
<div class="page-break">
    <div class="page-tag">HALAMAN 2 dari 12</div>
    <h2>Ringkasan Kondisi Klaim BPJS</h2>
    <table>
        <thead><tr><th>Kategori Status Klaim</th><th class="text-end">Jumlah SEP</th><th class="text-end">Total Nilai (Rp)</th></tr></thead>
        <tbody>
            <tr><td>Total Klaim Tercatat</td><td class="text-end">{{ number_format($d['totalClaims']) }}</td><td class="text-end">{{ number_format($f['current_claim_value'], 0, ',', '.') }}</td></tr>
            <tr><td>Klaim Disetujui (Approved)</td><td class="text-end">{{ number_format($d['approvedClaims']->count()) }}</td><td class="text-end">{{ number_format($f['approved_value'], 0, ',', '.') }}</td></tr>
            <tr><td>Klaim Pending Aktual (dari TXT)</td><td class="text-end">{{ number_format($d['pendingActualClaims']->count()) }}</td><td class="text-end">{{ number_format($f['actual_pending_value'], 0, ',', '.') }}</td></tr>
            <tr><td>Klaim Ditolak (Rejected)</td><td class="text-end">{{ number_format($d['rejectedClaims']->count()) }}</td><td class="text-end">{{ number_format($f['rejected_value'], 0, ',', '.') }}</td></tr>
        </tbody>
    </table>
    <p>Distribusi di atas memisahkan secara tegas klaim berstatus pending aktual dari klaim yang masih dalam tahap pengajuan maupun yang berpotensi pending menurut prediksi AI.</p>
    <div class="footer-note">Halaman 2 — Ringkasan Kondisi Klaim BPJS</div>
</div>

<!-- HALAMAN 3: ANALISIS NILAI KLAIM RUMAH SAKIT -->
<div class="page-break">
    <div class="page-tag">HALAMAN 3 dari 12</div>
    <h2>Analisis Nilai Klaim Rumah Sakit</h2>
    <table>
        <thead><tr><th>Indikator Finansial</th><th class="text-end">Nilai (Rp)</th><th>Keterangan</th></tr></thead>
        <tbody>
            <tr><td>Total Tarif INA-CBG</td><td class="text-end">{{ number_format($d['totalTarifInacbg'], 0, ',', '.') }}</td><td>Nilai paket klaim sesuai hasil grouper E-Klaim</td></tr>
            <tr><td>Total Billing / Tarif RS</td><td class="text-end">{{ number_format($d['totalTarifRs'], 0, ',', '.') }}</td><td>Total biaya pelayanan aktual versi SIMRS/billing</td></tr>
            <tr><td>Selisih Tarif (INA-CBG - RS)</td><td class="text-end">{{ number_format($f['tariff_gap'], 0, ',', '.') }}</td><td>Indikator efisiensi kendali biaya vs kompleksitas kasus</td></tr>
            <tr><td>Rata-Rata Nilai Klaim per SEP</td><td class="text-end">{{ number_format($d['totalClaims'] > 0 ? $f['current_claim_value'] / $d['totalClaims'] : 0, 0, ',', '.') }}</td><td>Rata-rata keseluruhan RI & RJ</td></tr>
        </tbody>
    </table>
    <div class="footer-note">Halaman 3 — Analisis Nilai Klaim Rumah Sakit</div>
</div>

<!-- HALAMAN 4: PREDIKSI RISIKO PENDING -->
<div class="page-break">
    <div class="page-tag">HALAMAN 4 dari 12</div>
    <h2>Prediksi Risiko Pending (Berbasis AI & 12 Dimensi Aturan BPJS)</h2>
    <table>
        <thead><tr><th>Kategori Risiko (Skor 0-100)</th><th class="text-end">Jumlah Klaim</th><th style="width:45%;">Visualisasi Proporsi</th></tr></thead>
        <tbody>
            @foreach(['RENDAH' => '0-30 (Risiko Rendah)', 'SEDANG' => '31-60 (Risiko Sedang)', 'TINGGI' => '61-80 (Risiko Tinggi)', 'SANGAT_TINGGI' => '81-100 (Risiko Sangat Tinggi)'] as $k => $lbl)
                @php $cnt = $d['riskBreakdown'][$k] ?? 0; $w = round(($cnt / $maxRiskCount) * 100); @endphp
                <tr>
                    <td>{{ $lbl }}</td>
                    <td class="text-end">{{ $cnt }}</td>
                    <td><div class="bar-wrap"><div class="bar-fill" style="width:{{ $w }}%;"></div></div></td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="box-info">Prediksi ini membantu unit Verifikator Internal dan Casemix memprioritaskan pemeriksaan berkas sebelum pengajuan atau penyelesaian klaim.</div>
    <div class="footer-note">Halaman 4 — Prediksi Risiko Pending</div>
</div>

<!-- HALAMAN 5: DAFTAR KLAIM BERISIKO TINGGI -->
<div class="page-break">
    <div class="page-tag">HALAMAN 5 dari 12</div>
    <h2>Daftar Klaim Berisiko Tinggi (Top 20 Prioritas Verifikasi)</h2>
    <table>
        <thead><tr><th>No. SEP</th><th>Skor</th><th>Status</th><th>Penyebab Utama & Dokumen Wajib</th></tr></thead>
        <tbody>
            @forelse($d['highRiskClaims'] as $hc)
                <tr>
                    <td>{{ $hc->no_sep }}<br><small>{{ $hc->primary_icd10 }} | {{ $hc->inacbg_code }}</small></td>
                    <td class="text-end"><strong>{{ optional($hc->riskAssessment)->pending_risk_score }}</strong> ({{ optional($hc->riskAssessment)->risk_category }})</td>
                    <td>{{ optional($hc->riskAssessment)->is_actual_pending ? 'PENDING AKTUAL' : 'PREDIKSI AI' }}<br><small>{{ optional($hc->riskAssessment)->verification_label }}</small></td>
                    <td>{{ implode('; ', array_slice(optional($hc->riskAssessment)->risk_factors ?? [], 0, 2)) }}<br><strong>Dok:</strong> {{ implode(', ', array_slice(optional($hc->riskAssessment)->required_documents ?? [], 0, 3)) }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ada klaim dengan skor risiko tinggi (&ge; 61).</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer-note">Halaman 5 — Daftar Klaim Berisiko Tinggi</div>
</div>

<!-- HALAMAN 6: ANALISIS DIAGNOSIS DAN PROSEDUR -->
<div class="page-break">
    <div class="page-tag">HALAMAN 6 dari 12</div>
    <h2>Analisis Diagnosis (ICD-10) dan Prosedur (ICD-9-CM)</h2>
    <table>
        <thead><tr><th>Kode ICD-10</th><th>Deskripsi</th><th class="text-end">Jumlah Kasus</th><th class="text-end">Total Nilai (Rp)</th></tr></thead>
        <tbody>
            @foreach($d['topDiagnoses'] as $diag)
                <tr><td>{{ $diag['code'] }}</td><td>{{ $diag['desc'] }}</td><td class="text-end">{{ $diag['count'] }}</td><td class="text-end">{{ number_format($diag['value'], 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <table>
        <thead><tr><th>Kode Prosedur ICD-9-CM Terbanyak</th><th class="text-end">Frekuensi</th></tr></thead>
        <tbody>
            @forelse($d['topProcedures'] as $pCode => $pCount)
                <tr><td>{{ $pCode }}</td><td class="text-end">{{ $pCount }}</td></tr>
            @empty
                <tr><td colspan="2">Tidak ada prosedur ICD-9-CM tercatat pada batch ini.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer-note">Halaman 6 — Analisis Diagnosis dan Prosedur</div>
</div>

<!-- HALAMAN 7: ANALISIS INA-CBG DAN SEVERITY -->
<div class="page-break">
    <div class="page-tag">HALAMAN 7 dari 12</div>
    <h2>Analisis Kelompok INA-CBG dan Severity Level</h2>
    <table>
        <thead><tr><th>Severity Level</th><th class="text-end">Jumlah Klaim</th><th class="text-end">Rata-rata LOS</th><th class="text-end">Total Nilai (Rp)</th></tr></thead>
        <tbody>
            @foreach($d['severityBreakdown'] as $sv)
                <tr><td>Severity {{ $sv['severity'] }}</td><td class="text-end">{{ $sv['count'] }}</td><td class="text-end">{{ $sv['avg_los'] }} hari</td><td class="text-end">{{ number_format($sv['value'], 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <table>
        <thead><tr><th>Top 10 Kode INA-CBG</th><th>Deskripsi</th><th class="text-end">Jumlah</th><th class="text-end">Nilai (Rp)</th></tr></thead>
        <tbody>
            @foreach($d['topInacbg'] as $cb)
                <tr><td>{{ $cb['code'] }}</td><td>{{ $cb['desc'] }}</td><td class="text-end">{{ $cb['count'] }}</td><td class="text-end">{{ number_format($cb['value'], 0, ',', '.') }}</td></tr>
            @endforeach
        </tbody>
    </table>
    <div class="footer-note">Halaman 7 — Analisis INA-CBG dan Severity</div>
</div>

<!-- HALAMAN 8: ANALISIS POTENSI UNDERCODING -->
<div class="page-break">
    <div class="page-tag">HALAMAN 8 dari 12</div>
    <h2>Analisis Potensi Undercoding & Kelengkapan Prosedur (Perlu Verifikasi)</h2>
    <table>
        <thead><tr><th>No. SEP</th><th>Jenis Temuan</th><th>Alasan & Bukti Diperiksa</th><th class="text-end">Dampak Estimasi</th></tr></thead>
        <tbody>
            @forelse($d['undercodingRecs'] as $ur)
                <tr>
                    <td>{{ $ur->no_sep }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $ur->issue_type)) }}</td>
                    <td>{{ $ur->finding_reason }}<br><strong>Bukti:</strong> {{ $ur->evidence_to_check }}</td>
                    <td class="text-end">{{ $ur->financial_impact ? 'Rp '.number_format($ur->financial_impact, 0, ',', '.') : '-' }}</td>
                </tr>
            @empty
                <tr><td colspan="4">Tidak ditemukan indikasi undercoding signifikan pada data TXT.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer-note">Halaman 8 — Analisis Potensi Undercoding</div>
</div>

<!-- HALAMAN 9: ANALISIS POTENSI KEHILANGAN PENDAPATAN -->
<div class="page-break">
    <div class="page-tag">HALAMAN 9 dari 12</div>
    <h2>Analisis Potensi Kehilangan Pendapatan & 3 Skenario Optimalisasi</h2>
    <table>
        <thead><tr><th>Skenario Perhitungan Resmi</th><th class="text-end">Estimasi Nilai (Rp)</th><th>Dasar Metodologi</th></tr></thead>
        <tbody>
            <tr><td>Potensi Kehilangan / Eksposur Risiko</td><td class="text-end"><strong>{{ number_format($f['potential_loss'], 0, ',', '.') }}</strong></td><td>Pending aktual + ditolak + eksposur risiko tinggi + selisih verifikasi</td></tr>
            <tr><td>Skenario 1: Konservatif</td><td class="text-end">{{ number_format($f['conservative'], 0, ',', '.') }}</td><td>Realisasi 35% potensi severity/grouping & 50% pemulihan pending</td></tr>
            <tr><td>Skenario 2: Moderat</td><td class="text-end">{{ number_format($f['moderate'], 0, ',', '.') }}</td><td>Realisasi 65% potensi severity/grouping & 75% pemulihan pending</td></tr>
            <tr><td>Skenario 3: Potensial Setelah Verifikasi</td><td class="text-end"><strong>{{ number_format($f['potential_verified'], 0, ',', '.') }}</strong></td><td>100% selisih tarif resmi PMK 3/2023 apabila dikonfirmasi rekam medis</td></tr>
        </tbody>
    </table>
    <div class="footer-note">Halaman 9 — Analisis Potensi Kehilangan Pendapatan</div>
</div>

<!-- HALAMAN 10: STRATEGI OPTIMALISASI KLAIM -->
<div class="page-break">
    <div class="page-tag">HALAMAN 10 dari 12</div>
    <h2>Strategi Optimalisasi Klaim (10 Dimensi Legal BPJS)</h2>
    <table>
        <thead><tr><th>Dimensi & Judul</th><th>Temuan & Rekomendasi</th><th>Unit & Target</th><th class="text-end">Est. Dampak</th></tr></thead>
        <tbody>
            @foreach($d['strategies'] as $st)
                <tr>
                    <td><strong>{{ $st->title }}</strong><br><small>({{ $st->priority }})</small></td>
                    <td>{{ $st->finding }}<br><strong>Saran:</strong> {{ $st->recommendation }}</td>
                    <td>{{ $st->responsible_unit }}<br><small>{{ $st->target_days }} hari</small></td>
                    <td class="text-end">{{ number_format($st->estimated_financial_impact, 0, ',', '.') }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
    <div class="footer-note">Halaman 10 — Strategi Optimalisasi Klaim</div>
</div>

<!-- HALAMAN 11: RENCANA TINDAK LANJUT UNIT CASEMIX -->
<div class="page-break">
    <div class="page-tag">HALAMAN 11 dari 12</div>
    <h2>Rencana Tindak Lanjut Unit Casemix (Action Plan)</h2>
    <table>
        <thead><tr><th>Rencana Tindak Lanjut</th><th>PIC</th><th>Prioritas & Target</th><th>Indikator Keberhasilan</th><th>Status</th></tr></thead>
        <tbody>
            @forelse($d['actionPlans'] as $ap)
                <tr>
                    <td><strong>{{ $ap->title }}</strong><br><small>{{ $ap->recommendation }}</small></td>
                    <td>{{ $ap->pic }}</td>
                    <td>{{ $ap->priority }} ({{ $ap->target_days }} hr)</td>
                    <td>{{ $ap->success_indicator }}</td>
                    <td>{{ strtoupper(str_replace('_', ' ', $ap->status)) }}</td>
                </tr>
            @empty
                <tr><td colspan="5">Belum ada rencana tindak lanjut terdaftar.</td></tr>
            @endforelse
        </tbody>
    </table>
    <div class="footer-note">Halaman 11 — Rencana Tindak Lanjut Unit Casemix</div>
</div>

<!-- HALAMAN 12: KESIMPULAN DAN REKOMENDASI MANAJEMEN -->
<div>
    <div class="page-tag">HALAMAN 12 dari 12</div>
    <h2>Kesimpulan dan Rekomendasi Manajemen (Direksi)</h2>
    <div class="box-info">
        <strong>Kesimpulan Utama:</strong>
        <p>Dari total <strong>{{ number_format($d['totalClaims']) }} klaim</strong> bernilai <strong>Rp {{ number_format($f['current_claim_value'], 0, ',', '.') }}</strong>, terdapat peluang perbaikan legal pada kisaran moderat sebesar <strong>Rp {{ number_format($f['moderate'], 0, ',', '.') }}</strong> serta pemulihan risiko pending yang dapat diamankan melalui tata kelola verifikasi pra-pengajuan.</p>
    </div>
    <ol>
        <li><strong>Audit Terfokus Rekam Medis:</strong> Tugaskan Tim Casemix dan Verifikator Internal memverifikasi klaim berisiko tinggi dan kandidat undercoding terhadap berkas fisik/EMR.</li>
        <li><strong>Kepatuhan Resume Medis 1x24 Jam:</strong> Komite Medis mendorong DPJP menulis diagnosis utama secara spesifik beserta komorbiditas/komplikasi yang nyata ditatalaksana.</li>
        <li><strong>Sinkronisasi Laporan Tindakan:</strong> Instalasi Bedah Sentral, Radiologi, Lab, dan Hemodialisis memastikan seluruh bukti tindakan terkirim ke Medical Coder sebelum grouping final.</li>
        <li><strong>Pengendalian Biaya & Clinical Pathway:</strong> Evaluasi kelompok INA-CBG dengan selisih tarif RS negatif bersama tim KMKB.</li>
    </ol>
    <table style="margin-top:28px; border:0;">
        <tr>
            <td style="border:0; width:60%;"></td>
            <td style="border:0; text-align:center;">
                Mengetahui,<br>Kepala Unit Casemix / Direktur Pelayanan<br><br><br><br>
                <u>( ................................................. )</u>
            </td>
        </tr>
    </table>
    <div class="footer-note">Halaman 12 — Kesimpulan dan Rekomendasi Manajemen | Dihasilkan otomatis oleh AI CASEMIX RS PKU Muhammadiyah Pamotan</div>
</div>

</body>
</html>
