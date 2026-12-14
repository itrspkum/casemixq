@extends('layouts.app')

@section('title', 'Laporan Direksi AI Casemix')
@section('page-title', 'GENERATE AI CASEMIX REPORT (12 Halaman Direksi)')
@section('page-subtitle', 'Laporan otomatis berbahasa Indonesia profesional dalam format PDF 12 halaman dan Excel multi-sheet')

@section('content')
<div class="card card-exec p-4 mb-4">
    <div class="row g-3 align-items-center">
        <div class="col-md-5">
            @if($selectedImport)
                <div class="small text-muted">Data TXT Aktif:</div>
                <div class="fw-bold">{{ $activeFilenames ?: $selectedImport->original_filename }}</div>
                <small class="text-muted">{{ number_format($reportData['totalClaims']) }} klaim — diupload {{ $selectedImport->created_at->format('d/m/Y H:i') }}</small>
            @else
                <div class="small text-muted">Belum ada file TXT aktif yang dianalisis.</div>
            @endif
        </div>
        <div class="col-md-7 text-md-end d-flex gap-2 justify-content-md-end flex-wrap">
            <a href="{{ route('reports.pdf') }}" class="btn btn-danger btn-sm fw-semibold">
                <i class="bi bi-file-earmark-pdf-fill me-1"></i>Download Laporan PDF (12 Halaman)
            </a>
            <a href="{{ route('reports.excel') }}" class="btn btn-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-excel-fill me-1"></i>Download Laporan Excel (.xlsx)
            </a>
            <a href="{{ route('fragmentation.export.pdf') }}" class="btn btn-outline-danger btn-sm fw-semibold">
                <i class="bi bi-layers-half me-1"></i>PDF Fragmentasi BPJS
            </a>
            <a href="{{ route('fragmentation.export.excel') }}" class="btn btn-outline-success btn-sm fw-semibold">
                <i class="bi bi-file-earmark-spreadsheet me-1"></i>Excel Fragmentasi BPJS
            </a>
        </div>
    </div>
</div>

<div class="card card-exec p-4 mb-4">
    <div class="d-flex justify-content-between align-items-center mb-2">
        <h5 class="fw-bold mb-0">Ringkasan Eksekutif AI — {{ $reportData['hospitalName'] }}</h5>
        <span class="badge bg-info-subtle text-info-emphasis">Engine: {{ strtoupper($reportData['provider']) }}</span>
    </div>
    <p class="mb-0" style="white-space:pre-line;">{{ $reportData['narrative'] }}</p>
</div>

<div class="row g-3">
    @php
        $pages = [
            ['1. Executive Summary', 'Ringkasan capaian klaim, risiko pending, dan potensi optimalisasi.'],
            ['2. Ringkasan Kondisi Klaim BPJS', 'Status pengajuan, disetujui, pending aktual, dan ditolak.'],
            ['3. Analisis Nilai Klaim RS', 'Perbandingan tarif INA-CBG vs billing RS dan gap tarif.'],
            ['4. Prediksi Risiko Pending', 'Distribusi 4 tier risiko (Rendah - Sangat Tinggi) & 12 kategori.'],
            ['5. Daftar Klaim Berisiko Tinggi', 'Top 20 SEP berisiko tinggi lengkap dengan dokumen wajib.'],
            ['6. Analisis Diagnosis & Prosedur', 'Top 10 ICD-10 utama & ICD-9-CM terbanyak.'],
            ['7. Analisis INA-CBG & Severity', 'Sebaran Severity Level I-III dan Top 10 kode INA-CBG.'],
            ['8. Analisis Potensi Undercoding', 'Daftar temuan undercoding & prosedur perlu verifikasi medis.'],
            ['9. Potensi Kehilangan Pendapatan', 'Kalkulasi eksposur pending & 3 skenario pemulihan legal.'],
            ['10. Strategi Optimalisasi Klaim', '10 dimensi strategi peningkatan klaim berbasis kepatuhan BPJS.'],
            ['11. Rencana Tindak Lanjut Casemix', 'Action Plan dengan PIC, target hari, dan indikator keberhasilan.'],
            ['12. Kesimpulan & Rekomendasi Direksi', 'Keputusan prioritas manajemen dan tata kelola verifikasi.'],
        ];
    @endphp
    @foreach($pages as [$title, $desc])
        <div class="col-md-4 col-lg-3">
            <div class="card card-exec p-3 h-100">
                <div class="fw-bold text-primary small">HALAMAN {{ $title }}</div>
                <div class="small text-muted mt-1">{{ $desc }}</div>
            </div>
        </div>
    @endforeach
</div>
@endsection
