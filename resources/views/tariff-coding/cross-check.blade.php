@extends('layouts.app')

@section('title', 'Radiologi, Sewa Alat & Cross-Check Komponen Tarif')
@section('page-title', 'Kesesuaian Tarif & Koding — Cross-Check Komponen Tarif vs Kode Tindakan')
@section('page-subtitle', 'Matriks kesesuaian Bedah, Non-Bedah, Radiologi, Pelayanan Darah, dan Sewa Alat terhadap kode prosedur ICD-9-CM')

@section('content')
@include('tariff-coding._nav')

<div class="row g-3 mb-4">
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-bar-chart text-primary me-2"></i>Ringkasan Kesesuaian per Komponen Tarif</h6>
            <div style="height:260px;"><canvas id="crossCheckChart"></canvas></div>
        </div>
    </div>
    <div class="col-lg-6">
        <div class="card card-exec p-3 h-100">
            <h6 class="fw-bold mb-3"><i class="bi bi-grid-3x3-gap text-info me-2"></i>Matriks Audit Komponen Tarif vs Kode Tindakan</h6>
            <div class="table-responsive">
                <table class="table table-sm align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Komponen</th>
                            <th class="text-center">Kasus</th>
                            <th class="text-center">Sesuai</th>
                            <th class="text-center">Kode Kosong</th>
                            <th class="text-center">Tarif Rp 0</th>
                            <th class="text-end">Total Biaya</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($data['matrix'] as $m)
                            @php $ms = $m['summary']; @endphp
                            <tr>
                                <td class="fw-bold">{{ $m['title'] }}</td>
                                <td class="text-center">{{ $ms['total_relevant'] }}</td>
                                <td class="text-center"><span class="badge bg-success-subtle text-success">{{ $ms['sesuai'] }}</span></td>
                                <td class="text-center"><span class="badge bg-danger-subtle text-danger">{{ $ms['undercoding_tindakan'] }}</span></td>
                                <td class="text-center"><span class="badge bg-warning-subtle text-warning-emphasis">{{ $ms['billing_nol'] }}</span></td>
                                <td class="text-end fw-semibold">Rp {{ number_format($ms['total_component_amount'], 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>

<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3"><i class="bi bi-exclamation-triangle text-danger me-2"></i>Daftar Ketidaksesuaian Komponen Tarif vs Kode Tindakan ({{ $data['mismatches']->count() }} Temuan)</h6>
    <div class="table-responsive">
        <table class="table table-sm table-hover align-middle small datatable">
            <thead class="table-light">
                <tr>
                    <th>No. SEP</th>
                    <th>Kategori Komponen</th>
                    <th>DPJP</th>
                    <th class="text-end">Biaya Komponen RS</th>
                    <th>Kode Tindakan</th>
                    <th>Status &amp; Catatan</th>
                </tr>
            </thead>
            <tbody>
                @foreach($data['mismatches'] as $row)
                    <tr>
                        <td><a href="{{ route('analysis.show', $row['claim']->id) }}" class="fw-bold text-decoration-none">{{ $row['claim']->no_sep }}</a></td>
                        <td><span class="badge bg-dark-subtle text-dark">{{ $row['category_title'] }}</span></td>
                        <td>{{ $row['claim']->dpjp_name ?: '-' }}</td>
                        <td class="text-end fw-semibold">Rp {{ number_format($row['billing_amount'], 0, ',', '.') }}</td>
                        <td>
                            @if(!empty($row['matched_procs']))
                                <span class="badge bg-primary">{{ implode(', ', $row['matched_procs']) }}</span>
                            @else
                                <span class="badge bg-danger-subtle text-danger">Kosong</span>
                            @endif
                        </td>
                        <td>
                            <span class="badge bg-{{ $row['status'] === 'UNDER_CODE' ? 'danger' : 'warning text-dark' }}">{{ $row['status_label'] }}</span>
                            <div class="text-muted mt-1">{{ $row['note'] }}</div>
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
    const matrixList = @json(array_values($data['matrix']));
    new Chart(document.getElementById('crossCheckChart'), {
        type: 'bar',
        data: {
            labels: matrixList.map(m => m.title),
            datasets: [
                { label: 'Sesuai', data: matrixList.map(m => m.summary.sesuai), backgroundColor: '#16a34a' },
                { label: 'Biaya Ada / Kode Kosong', data: matrixList.map(m => m.summary.undercoding_tindakan), backgroundColor: '#dc2626' },
                { label: 'Kode Ada / Tarif Rp 0', data: matrixList.map(m => m.summary.billing_nol), backgroundColor: '#eab308' }
            ]
        },
        options: { responsive: true, maintainAspectRatio: false }
    });
</script>
@endpush
