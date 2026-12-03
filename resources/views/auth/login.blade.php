<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>Login — SIPADA</title>
    <link rel="icon" type="image/png" href="{{ asset('images/dishub.png') }}">
    <link href="https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="{{ asset('css/sipada.css') }}?v={{ filemtime(public_path('css/sipada.css')) }}">
</head>
<body class="auth-body">
<div class="auth-wrap">
    <section class="auth-hero">
        <div class="auth-hero-inner">
            

            <div class="login-logo">
                <img class="logo-pemkab" src="{{ asset('images/pemkab.png') }}" alt="Logo Pemerintah Kabupaten Tegal">
                <img src="{{ asset('images/dishub.png') }}" alt="Logo Dinas Perhubungan">
            </div>


            <h1>SIPADA</h1>
            <p class="lead">Sistem Informasi Pengelolaan Data<br>Dinas Perhubungan Kabupaten Tegal</p>
            <ul class="hero-points">
                <li>Arsip dokumen terpusat per bidang & tahun</li>
                <li>Unggah file atau tautan dokumen dengan mudah</li>
                <li>Pantau jumlah data lewat dashboard</li>
            </ul>
        </div>
    </section>

    <section class="auth-form">
        <form method="POST" action="{{ route('login.attempt') }}" class="auth-card">
            @csrf
            <h2 class="welcome">Selamat datang <span class="welcome-icon">@include('partials.icon', ['name' => 'sparkles'])</span></h2>
            <p class="muted">Masuk untuk mengelola data SIPADA.</p>

            @if ($errors->any())
                <div class="alert alert-error">{{ $errors->first() }}</div>
            @endif

            <label class="field">
                <span>Username</span>
                <input type="text" name="username" value="{{ old('username') }}" placeholder="Masukkan username" required autofocus autocomplete="username">
            </label>

            <label class="field">
                <span>Password</span>
                @include('partials.password-input', ['name' => 'password', 'id' => 'password', 'placeholder' => 'Masukkan password', 'required' => true, 'autocomplete' => 'current-password'])
            </label>

            <div class="field">
                <span>Kode Captcha</span>
                <div class="captcha-row">
                    <input type="text" name="captcha" placeholder="Ketik kode di samping" required autocomplete="off">
                    <img class="captcha-img" id="captchaImg" src="{{ route('captcha') }}?t={{ now()->timestamp }}" alt="Kode captcha" width="180" height="54">
                    <button type="button" class="btn btn-ghost btn-icon" id="refreshCaptcha" title="Muat ulang" aria-label="Muat ulang captcha">@include('partials.icon', ['name' => 'refresh-cw'])</button>
                </div>
            </div>

            <button class="btn btn-primary btn-block" type="submit">Masuk</button>
        </form>
        <p class="auth-foot">© Dinas Perhubungan Kabupaten Tegal</p>
    </section>
</div>
<script>
    document.getElementById('refreshCaptcha').onclick = () => {
        document.getElementById('captchaImg').src = '{{ route('captcha') }}?t=' + Date.now();
    };
</script>
@stack('scripts')
</body>
</html>
