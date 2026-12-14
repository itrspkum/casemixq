<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <title>Laporan Klaim Fragmentasi BPJS</title>
    <style>
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        h1 { font-size: 16px; margin: 0 0 4px 0; color: #0f172a; }
        h2 { font-size: 12px; margin: 14px 0 6px 0; border-bottom: 1px solid #cbd5e1; padding-bottom: 3px; color: #0f172a; }
        .meta { font-size: 9px; color: #475569; margin-bottom: 10px; }
        .kpi-table { width: 100%; border-collapse: collapse; margin-bottom: 12px; }
        .kpi-table td { border: 1px solid #cbd5e1; padding: 6px 8px; width: 20%; }
        .kpi-label { font-size: 8px; color: #64748b; text-transform: uppercase; }
        .kpi-val { font-size: 13px; font-weight: bold; margin-top: 2px; }
        table.data { width: 100%; border-collapse: collapse; margin-top: 6px; }
        table.data th, table.data td { border: 1px solid #cbd5e1; padding: 4px 5px; text-align: left; vertical-align: top; }
        table.data th { background: #f1f5f9; font-weight: bold; font-size: 9px; }
        .badge-red { background: #fee2e2; color: #991b1b; padding: 1px 4px; font-weight: bold; }
        .badge-yellow { background: #fef9c3; color: #854d0e; padding: 1px 4px; font-weight: bold; }
        .badge-green { background: #dcfce7; color: #166534; padding: 1px 4px; font-weight: bold; }
    </style>
</head>
<body>
    <h1>LAPORAN PEMERIKSAAN KLAIM FRAGMENTASI BPJS KESEHATAN (&le; 7 HARI)</h1>
    <div class="meta">
        <strong>{{ $summary['hospital_name'] }}</strong> (Kode Faskes: {{ $summary['hospital_code'] }}) |
        Periode Pemeriksaan: <strong>{{ $summary['periode'] }}</strong> |
        Dicetak: {{ now()->format('d/m/Y H:i') }}
    </div>

    <table class="kpi-table">
        <tr>
            <td><div class="kpi-label">Pasien Diperiksa</div><div class="kpi-val">{{ number_format($summary['patients_examined']) }}</div></td>
            <td><div class="kpi-label">Kunjungan Berulang</div><div class="kpi-val">{{ number_format($summary['repeat_visits_count']) }}</div></td>
            <td><div class="kpi-label">Indikasi &le; 7 Hari</div><div class="kpi-val" style="color:#b91c1c;">{{ number_format($summary['indicated_le_7_count']) }}</div></td>
            <td><div class="kpi-label">Perlu Verifikasi</div><div class="kpi-val" style="color:#a16207;">{{ number_format($summary['verification_needed_count']) }}</div></td>
            <td><div class="kpi-label">Potensi Nilai Pending</div><div class="kpi-val">Rp {{ number_format($summary['potential_value'], 0, ',', '.') }}</div></td>
        </tr>
    </table>

    <h2>Daftar Kunjungan Rawat Jalan &amp; Hasil Skrining Fragmentasi</h2>
    <table class="data">
        <thead>
            <tr>
                <th style="width:4%;">No</th>
                <th style="width:14%;">Pasien / Identitas</th>
                <th style="width:14%;">No. SEP</th>
                <th style="width:9%;">Tgl Kunjungan</th>
                <th style="width:10%;">Diagnosis</th>
                <th style="width:8%;">Selisih Hari</th>
                <th style="width:10%;">Status Deteksi</th>
                <th style="width:12%;">Hasil Verifikasi</th>
                <th style="width:19%;">Rekomendasi</th>
            </tr>
        </thead>
        <tbody>
            @forelse($visits as $i => $v)
                @php
                    $cls = $v->status_color === 'red' ? 'badge-red' : ($v->status_color === 'yellow' ? 'badge-yellow' : 'badge-green');
                    $recs = optional($v->episode)->ai_analysis['rekomendasi'] ?? [];
                    $recText = is_array($recs) && !empty($recs) ? $recs[0] : ($v->detection_reason ?? '-');
                @endphp
                <tr>
                    <td>{{ $i + 1 }}</td>
                    <td>
                        <strong>{{ $v->patient_name_masked ?: '-' }}</strong><br>
                        BPJS: {{ $v->no_peserta_masked ?: '-' }}<br>
                        RM: {{ $v->patient_mrn_masked ?: '-' }}
                    </td>
                    <td>
                        {{ $v->no_sep }}<br>
                        <span style="color:#64748b;">{{ $v->poli_name ?: '-' }}</span>
                    </td>
                    <td>{{ optional($v->service_date)->format('d/m/Y') ?? '-' }}</td>
                    <td><strong>{{ $v->primary_icd10 ?: '-' }}</strong></td>
                    <td>{{ $v->days_since_previous !== null ? $v->days_since_previous.' hari' : '-' }}</td>
                    <td><span class="{{ $cls }}">{{ strtoupper($v->status_color) }}</span></td>
                    <td>
                        {{ optional($v->episode)->verification_status_label ?? '-' }}<br>
                        <span style="color:#475569;">{{ optional($v->episode)->verification_result ?: '' }}</span>
                    </td>
                    <td>{{ $recText }}</td>
                </tr>
            @empty
                <tr><td colspan="9" style="text-align:center;">Tidak ada data untuk periode yang dipilih.</td></tr>
            @endforelse
        </tbody>
    </table>
</body>
</html>
