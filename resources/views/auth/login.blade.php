<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Masuk — AI CASEMIX RS PKU Muhammadiyah Pamotan</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        body {
            min-height: 100vh;
            background: linear-gradient(135deg, #0b1324 0%, #162b4d 55%, #0d9488 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-family: 'Segoe UI', system-ui, sans-serif;
        }
        .login-card {
            border-radius: 1rem;
            border: 0;
            box-shadow: 0 25px 50px rgba(0, 0, 0, 0.35);
            overflow: hidden;
            max-width: 920px;
            width: 100%;
        }
    </style>
</head>
<body class="p-3">
    <div class="card login-card">
        <div class="row g-0">
            <div class="col-lg-6 p-4 p-lg-5 text-white d-flex flex-column justify-content-center" style="background:linear-gradient(160deg,#0f172a,#1e3a5f);">
                <div>
                    <div class="d-flex align-items-center gap-2 mb-4">
                        <div class="rounded-3 d-flex align-items-center justify-content-center" style="width:44px;height:44px;background:linear-gradient(135deg,#14b8a6,#2563eb);">
                            <i class="bi bi-hospital fs-4 text-white"></i>
                        </div>
                        <div>
                            <div class="fw-bold fs-5 lh-1">AI CASEMIX RS PKU Muhammadiyah Pamotan</div>
                        </div>
                    </div>
                    <h4 class="fw-bold mb-3">Analisis Klaim INA-CBG Otomatis dari File TXT E-Klaim</h4>
                    <p class="text-light opacity-75 small mb-0">
                        Petugas Casemix cukup upload file TXT ekspor E-Klaim. Sistem otomatis membaca struktur dan menganalisis data.
                    </p>
                </div>
            </div>
            <div class="col-lg-6 p-4 p-lg-5 bg-white">
                <h4 class="fw-bold mb-1">Masuk ke Sistem Casemix</h4>
                <p class="text-muted small mb-4">Gunakan Nama User (dari Master Data User) atau Email beserta Kata Sandi.</p>

                @if($errors->any())
                    <div class="alert alert-danger small">{{ $errors->first() }}</div>
                @endif

                <form method="POST" action="{{ route('login.post') }}">
                    @csrf
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Nama User / Email</label>
                        <input type="text" name="login" value="{{ old('login', old('email', '')) }}" class="form-control form-control-lg" placeholder="Masukkan Nama User atau Email" required autofocus>
                    </div>
                    <div class="mb-3">
                        <label class="form-label fw-semibold">Kata Sandi</label>
                        <input type="password" name="password" class="form-control form-control-lg" placeholder="Masukkan Password" required>
                    </div>
                    <div class="form-check mb-4">
                        <input class="form-check-input" type="checkbox" name="remember" id="remember">
                        <label class="form-check-label small" for="remember">Ingat sesi saya di perangkat ini</label>
                    </div>
                    <button type="submit" class="btn btn-primary btn-lg w-100 fw-semibold">
                        <i class="bi bi-box-arrow-in-right me-1"></i> Masuk Sistem
                    </button>
                </form>
            </div>
        </div>
    </div>
</body>
</html>
