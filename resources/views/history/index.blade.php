@extends('layouts.app')

@section('title', 'Status File TXT Aktif')
@section('page-title', 'Status File TXT & Analisis Aktif')
@section('page-subtitle', 'Menampilkan file E-Klaim aktif saat ini (upload file baru otomatis menggantikan file sebelumnya)')

@section('content')
<div class="card card-exec p-3">
    <div class="table-responsive">
        <table class="table table-hover align-middle small">
            <thead class="table-light">
                <tr>
                    <th>Batch Code</th>
                    <th>Nama File & Format</th>
                    <th>Petugas</th>
                    <th class="text-center">Klaim / Temuan</th>
                    <th>Status</th>
                    <th>Aksi</th>
                </tr>
            </thead>
            <tbody>
                @forelse($imports as $imp)
                    <tr>
                        <td>
                            <div class="fw-bold">{{ $imp->batch_code }}</div>
                            <small class="text-muted">{{ $imp->created_at->format('d/m/Y H:i') }}</small>
                        </td>
                        <td>
                            <div class="fw-semibold">{{ $imp->original_filename }}</div>
                            <small class="text-muted">{{ $imp->detected_format }} | {{ $imp->detected_encoding }} | {{ $imp->detected_delimiter }}</small>
                        </td>
                        <td>{{ optional($imp->user)->name ?? '-' }}</td>
                        <td class="text-center">
                            <span class="badge bg-primary-subtle text-primary">{{ $imp->claims_count }} SEP</span>
                            <span class="badge bg-warning-subtle text-warning-emphasis">{{ $imp->recommendations_count }} temuan</span>
                        </td>
                        <td><span class="badge bg-{{ $imp->status === 'analyzed' ? 'success' : 'warning text-dark' }}">{{ strtoupper($imp->status) }}</span></td>
                        <td class="d-flex gap-1 flex-wrap">
                            <a href="{{ route('upload.preview', $imp) }}" class="btn btn-sm btn-outline-secondary">Preview</a>
                            <a href="{{ route('analysis.index') }}" class="btn btn-sm btn-outline-primary">Klaim</a>
                            @if(auth()->user()->hasRole(['admin', 'casemix']))
                                <form method="POST" action="{{ route('history.reanalyze', $imp) }}">
                                    @csrf
                                    <button type="submit" class="btn btn-sm btn-outline-info">Analisis Ulang</button>
                                </form>
                                <form method="POST" action="{{ route('history.destroy', $imp) }}" onsubmit="return confirm('Hapus batch ini?')">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="btn btn-sm btn-outline-danger">Hapus</button>
                                </form>
                            @endif
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6" class="text-center text-muted py-4">Belum ada riwayat analisis.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
    {{ $imports->links() }}
</div>
@endsection
