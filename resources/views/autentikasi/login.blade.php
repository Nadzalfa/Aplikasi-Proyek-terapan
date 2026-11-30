<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Masuk - SIPEBAKTI</title><link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>
<body>
<main class="login-page">
    <section class="login-box">
        <div class="login-brand"><div class="brand-mark" style="margin:auto">S</div><h1>SIPEBAKTI</h1><p>Sistem Informasi Kas & Penggajian</p></div>
        @if($errors->any())<div class="alert alert-error">{{ $errors->first() }}</div>@endif
        <form method="POST" action="{{ route('login') }}">
            @csrf
            <div class="form-grid" style="grid-template-columns:1fr">
                <label class="field">Email<input type="email" name="email" value="{{ old('email') }}" required autofocus></label>
                <label class="field">Kata Sandi<input type="password" name="password" required></label>
                <label><input type="checkbox" name="ingat"> Ingat saya</label>
                <button class="btn btn-primary" style="width:100%">Masuk</button>
            </div>
        </form>
    </section>
</main>
</body>
</html>
