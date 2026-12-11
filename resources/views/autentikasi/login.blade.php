<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk - SIPEBAKTI</title><link rel="stylesheet" href="{{ asset('css/app.css') }}?v={{ filemtime(public_path('css/app.css')) }}">
</head>
<body>
<main class="login-page">
    <section class="login-box">
        <div class="login-brand">
            <img class="login-logo" src="{{ asset('images/sipebakti-logo.jpg') }}" alt="Logo SIPEBAKTI">
            
        </div>
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
                <label class="field">Kata Sandi
                    <div class="password-input">
                        <input id="login-password" type="password" name="password" autocomplete="current-password" required>
                        <button class="password-toggle" id="toggle-password" type="button" aria-label="Tampilkan kata sandi" aria-pressed="false" aria-controls="login-password" title="Tampilkan kata sandi">
                            <svg id="password-eye" aria-hidden="true" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                                <path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"></path>
                                <circle cx="12" cy="12" r="3"></circle>
                                <path id="password-eye-slash" d="M3 3l18 18" style="display:none"></path>
                            </svg>
                        </button>
                    </div>
                </label>
                <label><input type="checkbox" name="ingat"> Ingat saya</label>
                <button class="btn btn-primary" style="width:100%">Masuk</button>
            </div>
        </form>
    </section>
</main>
<script>
    const passwordInput = document.getElementById('login-password');
    const passwordToggle = document.getElementById('toggle-password');
    const passwordEyeSlash = document.getElementById('password-eye-slash');

    passwordToggle.addEventListener('click', () => {
        const sedangDitampilkan = passwordInput.type === 'text';
        passwordInput.type = sedangDitampilkan ? 'password' : 'text';
        passwordToggle.setAttribute('aria-pressed', String(!sedangDitampilkan));
        passwordToggle.setAttribute('aria-label', sedangDitampilkan ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi');
        passwordToggle.title = sedangDitampilkan ? 'Tampilkan kata sandi' : 'Sembunyikan kata sandi';
        passwordEyeSlash.style.display = sedangDitampilkan ? 'none' : 'block';
    });
</script>
</body>
</html>
