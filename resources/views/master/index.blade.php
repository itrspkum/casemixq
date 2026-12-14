@extends('layouts.app')

@section('title', 'Master Data Referensi & User')
@section('page-title', 'Master Data User, Coding, Tarif INA-CBG & Profil Parser')
@section('page-subtitle', 'Kelola Master Data User (Nama & Password untuk Login), referensi ICD-10/ICD-9-CM, tarif INA-CBG, dan profil Smart TXT Parser')

@section('content')
<ul class="nav nav-tabs mb-3">
    <li class="nav-item"><a class="nav-link {{ $tab === 'users' ? 'active' : '' }}" href="{{ route('master.index', ['tab' => 'users']) }}"><i class="bi bi-people-fill me-1"></i>Master Data User ({{ $users->count() }})</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'coding' ? 'active' : '' }}" href="{{ route('master.index', ['tab' => 'coding']) }}">Referensi ICD-10 &amp; ICD-9-CM</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'tariff' ? 'active' : '' }}" href="{{ route('master.index', ['tab' => 'tariff']) }}">Referensi Tarif INA-CBG</a></li>
    <li class="nav-item"><a class="nav-link {{ $tab === 'profiles' ? 'active' : '' }}" href="{{ route('master.index', ['tab' => 'profiles']) }}">Profil Parser TXT ({{ $parserProfiles->count() }})</a></li>
</ul>

@if($tab === 'users')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-2"><i class="bi bi-person-plus-fill text-primary me-1"></i>Tambah Master Data User Login</h6>
            <p class="small text-muted mb-3">Cukup isi <strong>Nama User</strong> dan <strong>Password</strong>. Nama User dapat langsung dipakai untuk login di halaman masuk.</p>
            @if(auth()->user()->hasRole(['admin', 'casemix']))
            <form method="POST" action="{{ route('master.users.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Nama User (untuk Login) <span class="text-danger">*</span></label>
                    <input type="text" name="name" value="{{ old('name') }}" class="form-control form-control-sm" placeholder="Contoh: Rindi Harti" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Password <span class="text-danger">*</span></label>
                    <input type="password" name="password" class="form-control form-control-sm" placeholder="Minimal 4 karakter" minlength="4" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Role Akses</label>
                    <select name="role_id" class="form-select form-select-sm">
                        @foreach($roles as $role)
                            <option value="{{ $role->id }}" {{ $role->name === 'casemix' ? 'selected' : '' }}>{{ $role->display_name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Unit Kerja (Opsional)</label>
                    <input type="text" name="unit_kerja" value="{{ old('unit_kerja') }}" class="form-control form-control-sm" placeholder="Unit Casemix / Rekam Medis">
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Email (Opsional)</label>
                    <input type="email" name="email" value="{{ old('email') }}" class="form-control form-control-sm" placeholder="Otomatis dibuat jika dikosongkan">
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100 fw-semibold">
                    <i class="bi bi-save me-1"></i>Simpan User Login
                </button>
            </form>
            @else
                <div class="alert alert-warning small mb-0">Hanya Administrator atau Tim Casemix yang dapat menambah/mengubah Master Data User.</div>
            @endif
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-exec p-3">
            <div class="d-flex justify-content-between align-items-center mb-3 flex-wrap gap-2">
                <h6 class="fw-bold mb-0"><i class="bi bi-person-lines-fill text-primary me-1"></i>Daftar Master Data User Login ({{ $users->count() }})</h6>
                <small class="text-muted">Password tersimpan terenkripsi (bcrypt); isi kolom password baru bila ingin mengganti password user.</small>
            </div>
            <div class="table-responsive">
                <table class="table table-sm table-hover align-middle small mb-0">
                    <thead class="table-light">
                        <tr>
                            <th>Nama User (Login)</th>
                            <th>Role &amp; Unit</th>
                            <th>Status</th>
                            <th>Login Terakhir</th>
                            <th style="min-width:290px;">Ubah Nama / Password / Aksi</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($users as $u)
                            <tr>
                                <td>
                                    <div class="fw-bold">{{ $u->name }}</div>
                                    <small class="text-muted">{{ $u->email }}</small>
                                </td>
                                <td>
                                    <span class="badge bg-primary-subtle text-primary">{{ optional($u->role)->display_name ?? '-' }}</span>
                                    <div class="text-muted" style="font-size:0.75rem;">{{ $u->unit_kerja ?: '-' }}</div>
                                </td>
                                <td>
                                    <span class="badge bg-{{ $u->is_active ? 'success' : 'secondary' }}">{{ $u->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                                </td>
                                <td class="text-muted">{{ optional($u->last_login_at)->format('d/m/Y H:i') ?? 'Belum pernah' }}</td>
                                <td>
                                    @if(auth()->user()->hasRole(['admin', 'casemix']))
                                        <form method="POST" action="{{ route('master.users.update', $u) }}" class="d-flex flex-wrap gap-1 align-items-center mb-1">
                                            @csrf @method('PATCH')
                                            <input type="text" name="name" value="{{ $u->name }}" class="form-control form-control-sm" style="width:140px;" required title="Nama User">
                                            <input type="password" name="password" class="form-control form-control-sm" style="width:120px;" placeholder="Password baru" minlength="4" title="Kosongkan jika tidak ubah password">
                                            <select name="is_active" class="form-select form-select-sm" style="width:88px;">
                                                <option value="1" {{ $u->is_active ? 'selected' : '' }}>Aktif</option>
                                                <option value="0" {{ !$u->is_active ? 'selected' : '' }}>Off</option>
                                            </select>
                                            <button type="submit" class="btn btn-outline-primary btn-sm">Simpan</button>
                                        </form>
                                        @if((int) auth()->id() !== (int) $u->id)
                                            <form method="POST" action="{{ route('master.users.destroy', $u) }}" onsubmit="return confirm('Hapus user {{ $u->name }}?')">
                                                @csrf @method('DELETE')
                                                <button type="submit" class="btn btn-outline-danger btn-sm py-0 px-2" style="font-size:0.75rem;">Hapus</button>
                                            </form>
                                        @endif
                                    @else
                                        <span class="text-muted">-</span>
                                    @endif
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5" class="text-center text-muted py-3">Belum ada data user.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>
</div>
@elseif($tab === 'coding')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-3">Tambah / Perbarui Referensi Kode</h6>
            <form method="POST" action="{{ route('master.coding.store') }}">
                @csrf
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Sistem Kode</label>
                    <select name="code_system" class="form-select form-select-sm">
                        <option value="ICD10">ICD-10</option>
                        <option value="ICD9CM">ICD-9-CM</option>
                    </select>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Kode</label>
                    <input type="text" name="code" class="form-control form-control-sm" placeholder="Contoh: J18.9" required>
                </div>
                <div class="mb-2">
                    <label class="form-label small fw-semibold">Deskripsi (Indonesia)</label>
                    <input type="text" name="description_id" class="form-control form-control-sm" required>
                </div>
                <div class="mb-2 d-flex gap-3">
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_cc" value="1" id="isCc"><label class="form-check-label small" for="isCc">CC</label></div>
                    <div class="form-check"><input class="form-check-input" type="checkbox" name="is_mcc" value="1" id="isMcc"><label class="form-check-label small" for="isMcc">MCC</label></div>
                </div>
                <div class="mb-3">
                    <label class="form-label small fw-semibold">Catatan Risiko Pending</label>
                    <textarea name="pending_risk_notes" rows="2" class="form-control form-control-sm"></textarea>
                </div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Kode</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-exec p-3">
            <table class="table table-sm table-hover small">
                <thead class="table-light"><tr><th>Sistem</th><th>Kode</th><th>Deskripsi</th><th>CC/MCC</th><th>Catatan Audit</th></tr></thead>
                <tbody>
                    @foreach($codingRefs as $cr)
                        <tr>
                            <td><span class="badge bg-secondary">{{ $cr->code_system }}</span></td>
                            <td class="fw-bold">{{ $cr->code }}</td>
                            <td>{{ $cr->description_id }}</td>
                            <td>
                                @if($cr->is_mcc)<span class="badge bg-danger">MCC</span>@endif
                                @if($cr->is_cc)<span class="badge bg-warning text-dark">CC</span>@endif
                            </td>
                            <td class="text-muted">{{ $cr->pending_risk_notes }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $codingRefs->links() }}
        </div>
    </div>
</div>
@elseif($tab === 'tariff')
<div class="row g-3">
    <div class="col-lg-4">
        <div class="card card-exec p-3">
            <h6 class="fw-bold mb-3">Tambah / Perbarui Tarif INA-CBG</h6>
            <form method="POST" action="{{ route('master.tariff.store') }}">
                @csrf
                <div class="mb-2"><label class="form-label small fw-semibold">Kode INA-CBG</label><input type="text" name="inacbg_code" class="form-control form-control-sm" placeholder="J-4-16-I" required></div>
                <div class="mb-2"><label class="form-label small fw-semibold">Deskripsi</label><input type="text" name="description" class="form-control form-control-sm" required></div>
                <div class="row g-2 mb-2">
                    <div class="col-4"><label class="form-label small">Layanan</label><select name="service_type" class="form-select form-select-sm"><option value="RI">RI</option><option value="RJ">RJ</option></select></div>
                    <div class="col-4"><label class="form-label small">Kelas</label><select name="kelas_rawat" class="form-select form-select-sm"><option value="3">3</option><option value="2">2</option><option value="1">1</option><option value="0">0 (RJ)</option></select></div>
                    <div class="col-4"><label class="form-label small">Severity</label><select name="severity_level" class="form-select form-select-sm"><option value="1">1</option><option value="2">2</option><option value="3">3</option><option value="0">0 (RJ)</option></select></div>
                </div>
                <div class="mb-3"><label class="form-label small fw-semibold">Tarif Resmi (Rp)</label><input type="number" name="tariff_amount" class="form-control form-control-sm" required></div>
                <button type="submit" class="btn btn-primary btn-sm w-100">Simpan Tarif</button>
            </form>
        </div>
    </div>
    <div class="col-lg-8">
        <div class="card card-exec p-3">
            <table class="table table-sm table-hover small">
                <thead class="table-light"><tr><th>Kode</th><th>Deskripsi</th><th>Layanan</th><th>Kelas</th><th>Sev</th><th class="text-end">Tarif (Rp)</th></tr></thead>
                <tbody>
                    @foreach($tariffRefs as $tr)
                        <tr>
                            <td class="fw-bold">{{ $tr->inacbg_code }}</td>
                            <td>{{ $tr->description }}</td>
                            <td>{{ $tr->service_type }}</td>
                            <td>{{ $tr->kelas_rawat }}</td>
                            <td>{{ $tr->severity_level }}</td>
                            <td class="text-end fw-semibold">{{ number_format($tr->tariff_amount, 0, ',', '.') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
            {{ $tariffRefs->links() }}
        </div>
    </div>
</div>
@else
<div class="card card-exec p-3">
    <h6 class="fw-bold mb-3">Profil Smart TXT Parser INA-CBG Terdaftar</h6>
    <table class="table table-sm small">
        <thead class="table-light"><tr><th>Kode Profil</th><th>Nama Format</th><th>Versi</th><th>Delimiter</th><th>Signature Headers</th></tr></thead>
        <tbody>
            @foreach($parserProfiles as $pp)
                <tr>
                    <td class="fw-bold"><code>{{ $pp->code }}</code></td>
                    <td>{{ $pp->name }}</td>
                    <td>{{ $pp->version }}</td>
                    <td><code>{{ $pp->delimiter === "\t" ? 'TAB (\\t)' : $pp->delimiter }}</code></td>
                    <td>{{ implode(', ', $pp->signature_headers ?? []) }}</td>
                </tr>
            @endforeach
        </tbody>
    </table>
</div>
@endif
@endsection
