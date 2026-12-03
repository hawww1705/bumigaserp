<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Masuk — {{ config('app.name', 'Bumigas CNG') }}</title>
    <link rel="icon" type="image/png" href="{{ asset('images/favicon.png') }}">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&family=Poppins:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/bumigas-glass.css') }}">
</head>
<body class="app-mesh">
<div class="auth-page">
    <div class="auth-card glass-card">
        <div class="auth-brand-pane glass-dark">
            <div>
                <img src="{{ asset('images/logo-white.png') }}" alt="PT Bumigas Mitra Sejahtera" style="height: 44px; width: auto; margin-bottom: 28px;">
                <h1 class="auth-brand-title">Sistem Penawaran CNG &amp; Studi Kelayakan</h1>
                <p class="auth-brand-copy">
                    Hitung perbandingan biaya bahan bakar klien secara akurat dan analisis untung bersih internal perusahaan dalam satu alur persetujuan terstruktur.
                </p>
            </div>

            <div class="auth-brand-footer">
                <div class="fw-600" style="margin-bottom: 4px;">{{ $company['nama'] ?? 'PT BUMIGAS MITRA SEJAHTERA' }}</div>
                @if(!empty($company['alamat_baris_1']))
                    <div>{{ $company['alamat_baris_1'] }}</div>
                @endif
                @if(!empty($company['alamat_baris_2']))
                    <div>{{ $company['alamat_baris_2'] }}</div>
                @endif
            </div>
        </div>

        <div class="auth-form-pane">
            <img src="{{ asset('images/logo.png') }}" alt="Bumigas" style="height: 36px; width: auto; margin-bottom: 14px;">
            <h2 class="with-underline" style="font-size: 1.35rem; margin-bottom: 18px;">Masuk ke Portal ERP</h2>

            @if(session('success'))
                <div class="alert alert-success">{{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="alert alert-danger">{{ $errors->first() }}</div>
            @endif

            <form action="{{ route('login.attempt') }}" method="POST" style="display: flex; flex-direction: column; gap: 14px;">
                @csrf
                <div class="form-group">
                    <label for="email" class="form-label">Email Perusahaan <span class="req">*</span></label>
                    <input type="email" id="email" name="email" class="form-control" value="{{ old('email') }}" required autofocus placeholder="nama@bumigas.local">
                </div>

                <div class="form-group">
                    <label for="password" class="form-label">Kata Sandi <span class="req">*</span></label>
                    <input type="password" id="password" name="password" class="form-control" required placeholder="Masukkan kata sandi">
                </div>

                <label style="display: inline-flex; align-items: center; gap: 8px; font-size: 0.85rem; cursor: pointer;">
                    <input type="checkbox" name="remember" value="1" style="accent-color: var(--color-primary);">
                    <span>Ingat sesi login saya</span>
                </label>

                <button type="submit" class="btn btn-primary btn-block">Masuk ke Dashboard</button>
            </form>

            @if($demoUsers->isNotEmpty())
                <div style="margin-top: 24px; padding-top: 16px; border-top: 1px solid var(--color-border);">
                    <div class="small-label fw-600">Akun Demo Review Prototipe (kata sandi: <code>password</code>)</div>
                    <div class="xs-text">Klik akun di bawah untuk mengisi email &amp; kata sandi otomatis:</div>
                    <div class="demo-account-grid">
                        @foreach($demoUsers as $du)
                            <button type="button" class="demo-account-btn" onclick="fillDemoLogin('{{ $du->email }}')">
                                <div class="fw-600 text-secondary" style="font-size: 0.82rem;">{{ $du->name }}</div>
                                <div class="xs-text">{{ $du->roleLabel() }} &middot; {{ $du->email }}</div>
                            </button>
                        @endforeach
                    </div>
                </div>
            @endif
        </div>
    </div>
</div>

<script>
function fillDemoLogin(email) {
    document.getElementById('email').value = email;
    document.getElementById('password').value = 'password';
    document.getElementById('email').focus();
}
</script>
</body>
</html>
