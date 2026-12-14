@extends('layouts.app')

@section('title', 'Casemix Improvement Plan')
@section('page-title', 'CASEMIX IMPROVEMENT PLAN')
@section('page-subtitle', 'Rencana tindak lanjut otomatis dan monitoring progres perbaikan unit kerja rumah sakit')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-md-3"><div class="card kpi-card p-3 border-start border-4 border-secondary"><div class="small text-muted">Belum Dikerjakan</div><div class="fs-3 fw-bold">{{ $statusCounts['belum_dikerjakan'] }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3 border-start border-4 border-primary"><div class="small text-muted">Sedang Dikerjakan</div><div class="fs-3 fw-bold text-primary">{{ $statusCounts['sedang_dikerjakan'] }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3 border-start border-4 border-success"><div class="small text-muted">Selesai</div><div class="fs-3 fw-bold text-success">{{ $statusCounts['selesai'] }}</div></div></div>
    <div class="col-md-3"><div class="card kpi-card p-3 border-start border-4 border-warning"><div class="small text-muted">Perlu Evaluasi</div><div class="fs-3 fw-bold text-warning-emphasis">{{ $statusCounts['perlu_evaluasi'] }}</div></div></div>
</div>

<div class="row g-3">
    <div class="col-lg-4">
        <div class="card card-exec p-4">
            <h6 class="fw-bold mb-3"><i class="bi bi-plus-circle text-primary me-1"></i>Tambah Action Plan Manual</h6>
            <form method="POST" action="{{ route('action-plans.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Judul Rencana</label>
                    <input type="text" name="title" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Temuan</label>
                    <textarea name="finding" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Rekomendasi</label>
                    <textarea name="recommendation" rows="2" class="form-control form-control-sm" required></textarea>
                </div>
                <div class="row g-2 mb-2">
                    <div class="col-7">
                        <label class="form-label small fw-semibold">PIC</label>
                        <input type="text" name="pic" class="form-control form-control-sm" placeholder="Komite Medis & RM" required>
                    </div>
                    <div class="col-5">
                        <label class="form-label small fw-semibold">Target (Hari)</label>
                        <input type="number" name="target_days" value="30" class="form-control form-control-sm" required>
                    </div>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Prioritas</label>
                    <select name="priority" class="form-select form-select-sm">
                        <option value="Tinggi">Tinggi</option>
                        <option value="Kritis">Kritis</option>
                        <option value="Sedang">Sedang</option>
                        <option value="Rendah">Rendah</option>
                    </select>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Indikator Keberhasilan</label>
                    <input type="text" name="success_indicator" class="form-control form-control-sm" required>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Action Plan</button>
            </form>
        </div>
    </div>

    <div class="col-lg-8">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-3">Daftar Monitoring Rencana Tindak Lanjut</h6>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small">
                    <thead class="table-light">
                        <tr>
                            <th>Temuan & Rekomendasi</th>
                            <th>PIC & Target</th>
                            <th>Indikator</th>
                            <th>Monitoring Status</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($plans as $plan)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $plan->title }} <span class="badge bg-{{ $plan->priority === 'Kritis' ? 'danger' : 'warning text-dark' }}">{{ $plan->priority }}</span></div>
                                    <div class="text-muted">{{ $plan->finding }}</div>
                                    <div class="text-primary mt-1">{{ $plan->recommendation }}</div>
                                </td>
                                <td>
                                    <div class="fw-semibold">{{ $plan->pic }}</div>
                                    <small class="text-muted">{{ $plan->target_days }} hr (s/d {{ optional($plan->due_date)->format('d/m/Y') }})</small>
                                </td>
                                <td class="text-muted">{{ $plan->success_indicator }}</td>
                                <td style="min-width:170px;">
                                    <form method="POST" action="{{ route('action-plans.status', $plan) }}">
                                        @csrf @method('PATCH')
                                        <select name="status" class="form-select form-select-sm" onchange="this.form.submit()">
                                            @foreach(['belum_dikerjakan' => 'Belum Dikerjakan', 'sedang_dikerjakan' => 'Sedang Dikerjakan', 'selesai' => 'Selesai', 'perlu_evaluasi' => 'Perlu Evaluasi'] as $k => $lbl)
                                                <option value="{{ $k }}" {{ $plan->status === $k ? 'selected' : '' }}>{{ $lbl }}</option>
                                            @endforeach
                                        </select>
                                    </form>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="text-center text-muted py-4">Belum ada Action Plan.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $plans->links() }}
        </div>
    </div>
</div>
@endsection
