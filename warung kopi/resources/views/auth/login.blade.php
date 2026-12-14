<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="robots" content="noindex, nofollow">
    <title>Masuk · MR. COFFEE</title>
    <link rel="stylesheet" href="{{ asset('css/auth.css') }}">
</head>
<body>
<main class="auth-wrap">
    <section class="auth-card" aria-labelledby="login-title">
        <div class="brand">
            <span class="brand-mark" aria-hidden="true">MC</span>
            <div>
                <strong class="brand-name">MR. COFFEE</strong>
                <span class="brand-sub">Aplikasi kasir warung</span>
            </div>
        </div>

        <h1 id="login-title">Masuk</h1>
        <p class="auth-lead">Gunakan akun yang diberikan pengelola warung.</p>

        @if (session('status'))
            <div class="notice notice-success" role="status">{{ session('status') }}</div>
        @endif
        @if ($errors->any())
            <div class="notice notice-error" role="alert">
                <strong>Belum berhasil masuk.</strong>
                <ul>@foreach ($errors->all() as $error)<li>{{ $error }}</li>@endforeach</ul>
            </div>
        @endif

        <form method="POST" action="{{ route('login.store') }}">
            @csrf
            <div class="field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" value="{{ old('username') }}" autocomplete="username" maxlength="50" placeholder="Masukkan username" required autofocus @error('username') aria-invalid="true" @enderror>
            </div>
            <div class="field">
                <label for="password">Kata sandi</label>
                <div class="password-wrap">
                    <input id="password" name="password" type="password" autocomplete="current-password" maxlength="255" placeholder="Masukkan kata sandi" required @error('password') aria-invalid="true" @enderror>
                    <button class="reveal" type="button" id="toggle-password" aria-controls="password" aria-pressed="false">Tampilkan</button>
                </div>
            </div>
            <button class="submit" type="submit">Masuk</button>
        </form>

        <section class="demo-block" aria-labelledby="demo-title">
            <h2 id="demo-title">Akun demo</h2>
            <p class="demo-note">Klik satu kartu untuk mengisi username dan kata sandi, lalu tekan Masuk.</p>
            <div class="demo-grid">
                <button type="button" class="demo-card" data-demo-username="admin" data-demo-password="admin123">
                    <span class="demo-role">Admin</span>
                    <span class="demo-user">admin</span>
                    <span class="demo-use">Isi akun admin</span>
                </button>
                <button type="button" class="demo-card" data-demo-username="kasir" data-demo-password="kasir123">
                    <span class="demo-role">Kasir</span>
                    <span class="demo-user">kasir</span>
                    <span class="demo-use">Isi akun kasir</span>
                </button>
            </div>
            <p class="demo-status" id="demo-status" role="status" aria-live="polite"></p>
        </section>
    </section>
</main>
<script>
    const toggle = document.getElementById('toggle-password');
    const password = document.getElementById('password');
    toggle.addEventListener('click', () => {
        const showing = password.type === 'password';
        password.type = showing ? 'text' : 'password';
        toggle.textContent = showing ? 'Sembunyikan' : 'Tampilkan';
        toggle.setAttribute('aria-pressed', String(showing));
    });

    const username = document.getElementById('username');
    const demoStatus = document.getElementById('demo-status');
    document.querySelectorAll('.demo-card').forEach((card) => {
        card.addEventListener('click', () => {
            username.value = card.dataset.demoUsername;
            password.value = card.dataset.demoPassword;
            password.type = 'password';
            toggle.textContent = 'Tampilkan';
            toggle.setAttribute('aria-pressed', 'false');
            document.querySelectorAll('.demo-card').forEach((lain) => lain.classList.toggle('is-loaded', lain === card));
            demoStatus.textContent = 'Akun ' + card.dataset.demoUsername + ' terisi. Tekan Masuk untuk melanjutkan.';
            document.querySelector('.submit').focus();
        });
    });
</script>
</body>
</html>
