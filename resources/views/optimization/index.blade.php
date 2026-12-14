@extends('layouts.app')

@section('title', 'Claim Optimization Strategy')
@section('page-title', 'CLAIM OPTIMIZATION STRATEGY')
@section('page-subtitle', 'Strategi peningkatan kualitas dan nilai klaim legal berbasis pola data TXT & kepatuhan BPJS')

@section('content')
<div class="alert alert-success border-0 shadow-sm small mb-4">
    <i class="bi bi-shield-check me-2"></i>
    <strong>Prinsip Kepatuhan Hukum & Etika Casemix:</strong> Seluruh strategi di bawah ini berfokus pada verifikasi dokumentasi medis yang sah, audit konsistensi coding, dan kelengkapan penunjang. Sistem <strong>melarang keras</strong> upcoding, diagnosis fiktif, atau pemecahan episode.
</div>

<div class="row g-3">
    @forelse($strategies as $st)
        <div class="col-lg-6">
            <div class="card card-exec p-4 h-100">
                <div class="d-flex justify-content-between align-items-start mb-2">
                    <span class="badge bg-primary-subtle text-primary">{{ $dimensionLabels[$st->strategy_dimension] ?? $st->strategy_dimension }}</span>
                    <span class="badge bg-{{ $st->priority === 'KRITIS' ? 'danger' : ($st->priority === 'TINGGI' ? 'warning text-dark' : 'info') }}">{{ $st->priority }}</span>
                </div>
                <h6 class="fw-bold mb-2">{{ $st->title }}</h6>
                <div class="small mb-2"><strong>Temuan:</strong> {{ $st->finding }}</div>
                <div class="small text-primary mb-3"><strong>Rekomendasi:</strong> {{ $st->recommendation }}</div>
                <div class="mt-auto pt-2 border-top d-flex justify-content-between small text-muted flex-wrap gap-2">
                    <span><i class="bi bi-people me-1"></i>{{ $st->responsible_unit }}</span>
                    <span><i class="bi bi-calendar-check me-1"></i>Target: {{ $st->target_days }} hari</span>
                    <span class="fw-bold text-success">Est. Dampak: Rp {{ number_format($st->estimated_financial_impact, 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    @empty
        <div class="col-12">
            <div class="card card-exec p-5 text-center text-muted">Belum ada strategi optimalisasi. Upload file TXT terlebih dahulu.</div>
        </div>
    @endforelse
</div>
@endsection
