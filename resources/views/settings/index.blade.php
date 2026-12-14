@extends('layouts.app')

@section('title', 'Pengaturan Sistem & AI')
@section('page-title', 'Pengaturan Rumah Sakit, AI Engine (Ollama) & Keamanan')
@section('page-subtitle', 'Konfigurasi AI lokal Ollama, proteksi identitas pasien, pengguna berbasis role, backup, dan audit trail')

@section('content')
<div class="row g-3 mb-4">
    <div class="col-lg-7">
        <div class="card card-exec p-4">
            <div class="d-flex justify-content-between align-items-center mb-3">
                <h6 class="fw-bold mb-0"><i class="bi bi-cpu me-2 text-primary"></i>Konfigurasi AI Engine & Profil RS</h6>
                <span class="badge bg-{{ $aiStatus['ollama_reachable'] ? 'success' : 'secondary' }}">
                    Ollama Lokal: {{ $aiStatus['ollama_reachable'] ? 'TERHUBUNG' : 'OFFLINE (Fallback Rule-Engine Aktif)' }}
                </span>
            </div>
            <form method="POST" action="{{ route('settings.update') }}">
                @csrf
                <div class="row g-2 mb-3">
                    <div class="col-md-6"><label class="form-label small fw-semibold">Nama Rumah Sakit</label><input type="text" name="hospital_name" value="{{ $settings['hospital_name'] }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small fw-semibold">Kode RS</label><input type="text" name="hospital_code" value="{{ $settings['hospital_code'] }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-2"><label class="form-label small fw-semibold">Kelas</label><select name="hospital_class" class="form-select form-select-sm">@foreach(['A','B','C','D'] as $c)<option value="{{ $c }}" {{ $settings['hospital_class']===$c?'selected':'' }}>{{ $c }}</option>@endforeach</select></div>
                    <div class="col-md-2"><label class="form-label small fw-semibold">Regional</label><select name="hospital_regional" class="form-select form-select-sm">@foreach([1,2,3,4,5] as $r)<option value="{{ $r }}" {{ $settings['hospital_regional']==$r?'selected':'' }}>Reg {{ $r }}</option>@endforeach</select></div>
                </div>

                <hr>
                <div class="row g-2 mb-3">
                    <div class="col-md-4">
                        <label class="form-label small fw-semibold">Mode AI Engine</label>
                        <select name="ai_mode" class="form-select form-select-sm">
                            <option value="hybrid_local" {{ $settings['ai_mode']==='hybrid_local'?'selected':'' }}>Hybrid Lokal (Ollama + Rule Engine)</option>
                            <option value="ollama" {{ $settings['ai_mode']==='ollama'?'selected':'' }}>Ollama Lokal Murni</option>
                            <option value="rule_based" {{ $settings['ai_mode']==='rule_based'?'selected':'' }}>Rule Engine Klinis Lokal</option>
                            <option value="external_api" {{ $settings['ai_mode']==='external_api'?'selected':'' }}>API AI Eksternal (Opsional)</option>
                        </select>
                    </div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Ollama URL</label><input type="url" name="ollama_endpoint" value="{{ $settings['ollama_endpoint'] }}" class="form-control form-control-sm" required></div>
                    <div class="col-md-4"><label class="form-label small fw-semibold">Model Ollama</label><input type="text" name="ollama_model" value="{{ $settings['ollama_model'] }}" class="form-control form-control-sm" required></div>
                </div>

                <div class="border rounded p-3 bg-light mb-3 small">
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="external_ai_enabled" value="1" id="extAi" {{ $settings['external_ai_enabled']==='1'?'checked':'' }}>
                        <label class="form-check-label fw-semibold" for="extAi">Aktifkan API AI Eksternal Opsional</label>
                    </div>
                    <div class="form-check form-switch mb-2">
                        <input class="form-check-input" type="checkbox" name="anonymize_before_external_ai" value="1" id="anonAi" {{ $settings['anonymize_before_external_ai']==='1'?'checked':'' }}>
                        <label class="form-check-label text-success fw-semibold" for="anonAi">Wajib Samarkan Identitas Pasien (No. SEP, Kartu BPJS, Nama) sebelum ke AI Eksternal</label>
                    </div>
                    <div class="row g-2 mt-1">
                        <div class="col-md-5"><input type="text" name="external_ai_endpoint" value="{{ $settings['external_ai_endpoint'] }}" class="form-control form-control-sm" placeholder="Endpoint OpenAI-compatible"></div>
                        <div class="col-md-3"><input type="text" name="external_ai_model" value="{{ $settings['external_ai_model'] }}" class="form-control form-control-sm" placeholder="Model"></div>
                        <div class="col-md-4"><input type="password" name="external_ai_api_key" class="form-control form-control-sm" placeholder="API Key baru (terenkripsi)"></div>
                    </div>
                </div>

                @if(auth()->user()->hasRole('admin'))
                    <button type="submit" class="btn btn-primary btn-sm">Simpan Pengaturan</button>
                @endif
            </form>
        </div>
    </div>

    <div class="col-lg-5">
        <div class="card card-exec p-4 mb-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-hdd-stack text-success me-2"></i>Backup Database Privat</h6>
            <p class="small text-muted">Menyimpan snapshot JSON terproteksi di <code>storage/app/private/backups</code>.</p>
            @if(auth()->user()->hasRole('admin'))
                <form method="POST" action="{{ route('settings.backup') }}" class="mb-3">
                    @csrf
                    <button type="submit" class="btn btn-outline-success btn-sm"><i class="bi bi-download me-1"></i>Buat Backup Sekarang</button>
                </form>
            @endif
            <ul class="list-group list-group-flush small">
                @forelse($backupFiles->take(5) as $bf)
                    <li class="list-group-item px-0 d-flex justify-content-between">
                        <span>{{ $bf['name'] }}</span>
                        <span class="text-muted">{{ number_format($bf['size']/1024, 1) }} KB</span>
                    </li>
                @empty
                    <li class="list-group-item px-0 text-muted">Belum ada backup tersimpan.</li>
                @endforelse
            </ul>
        </div>

        @if(auth()->user()->hasRole('admin'))
        <div class="card card-exec p-4">
            <h6 class="fw-bold mb-2">Tambah Pengguna Role RS</h6>
            <form method="POST" action="{{ route('settings.users.store') }}">
                @csrf
                <div class="row g-2">
                    <div class="col-6"><input type="text" name="name" class="form-control form-control-sm" placeholder="Nama Lengkap" required></div>
                    <div class="col-6"><input type="email" name="email" class="form-control form-control-sm" placeholder="Email" required></div>
                    <div class="col-6"><input type="text" name="unit_kerja" class="form-control form-control-sm" placeholder="Unit Kerja"></div>
                    <div class="col-6">
                        <select name="role_id" class="form-select form-select-sm" required>
                            @foreach($roles as $r)
                                <option value="{{ $r->id }}">{{ $r->display_name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-8"><input type="password" name="password" class="form-control form-control-sm" placeholder="Password (min 8 karakter)" required></div>
                    <div class="col-4"><button type="submit" class="btn btn-primary btn-sm w-100">Tambah</button></div>
                </div>
            </form>
        </div>
        @endif
    </div>
</div>

<div class="row g-3">
    <div class="col-lg-5">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-2">Daftar Pengguna Aktif</h6>
            <table class="table table-sm small mb-0">
                <thead><tr><th>Nama</th><th>Role</th><th>Unit</th></tr></thead>
                <tbody>
                    @foreach($users as $u)
                        <tr><td>{{ $u->name }}<br><small class="text-muted">{{ $u->email }}</small></td><td><span class="badge bg-primary-subtle text-primary">{{ optional($u->role)->display_name }}</span></td><td>{{ $u->unit_kerja }}</td></tr>
                    @endforeach
                </tbody>
            </table>
        </div>
    </div>
    <div class="col-lg-7">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-shield-lock me-1 text-danger"></i>Audit Trail Keamanan & Aktivitas</h6>
            <div class="table-responsive">
                <table class="table table-sm small mb-0">
                    <thead><tr><th>Waktu</th><th>User</th><th>Aksi</th><th>Deskripsi</th></tr></thead>
                    <tbody>
                        @foreach($auditLogs as $log)
                            <tr>
                                <td class="text-muted">{{ $log->created_at->format('d/m H:i') }}</td>
                                <td>{{ optional($log->user)->name ?? 'System' }}</td>
                                <td><code>{{ $log->action }}</code></td>
                                <td>{{ $log->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@endsection
