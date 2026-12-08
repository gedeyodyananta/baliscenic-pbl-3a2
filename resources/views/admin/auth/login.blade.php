<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#123C24">
    @include('layouts.partials.branding-head', ['brandingTabTitle' => 'Masuk Admin'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: 'Inter', system-ui, sans-serif;
            background: #f0ebe3;
            min-height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: #111827;
        }

        .al-wrapper {
            width: 100%;
            max-width: 480px;
        }

        .al-inner {
            background: #ffffff;
            border-radius: 16px;
            padding: 44px 40px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 4px 32px rgba(0, 0, 0, 0.08), 0 1px 4px rgba(0, 0, 0, 0.04);
        }

        /* ── Brand section ── */
        .al-brand {
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 10px;
            margin-bottom: 0;
            padding-bottom: 24px;
            width: 100%;
            border-bottom: 1px solid #e5e7eb;
        }

        .al-brand-logo {
            display: block;
            width: min(18rem, 100%);
            height: auto;
            transform: translateY(2rem);
        }

        .al-brand-badge {
            display: none; /* removed — using al-brand-name instead */
        }

        .al-title {
            font-size: 26px;
            font-weight: 700;
            color: #111827;
            font-family: 'Playfair Display', serif;
            margin-bottom: 6px;
            margin-top: 20px;
            text-align: center;
        }

        .al-subtitle {
            font-size: 13px;
            color: #6b7280;
            text-align: center;
            line-height: 1.6;
            max-width: 340px;
            margin-bottom: 20px;
        }

        .al-divider {
            width: 100%;
            border: none;
            border-top: 1px solid #e5e7eb;
            margin: 0 0 20px;
        }

        .al-alert {
            width: 100%;
            background: #fff0f0;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 12px 14px;
            margin-bottom: 18px;
            display: flex;
            gap: 10px;
            align-items: flex-start;
        }

        .al-alert-icon {
            width: 20px;
            height: 20px;
            border-radius: 50%;
            background: #ef4444;
            color: #fff;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 11px;
            flex-shrink: 0;
            margin-top: 1px;
        }

        .al-alert-body { flex: 1; }

        .al-alert-title {
            font-size: 13px;
            font-weight: 700;
            color: #dc2626;
            margin-bottom: 2px;
        }

        .al-alert-text {
            font-size: 12px;
            color: #991b1b;
            line-height: 1.5;
        }

        .al-alert-success {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }
        .al-alert-success .al-alert-icon { background: #16a34a; }
        .al-alert-success .al-alert-title { color: #15803d; }
        .al-alert-success .al-alert-text { color: #166534; }

        .al-form {
            width: 100%;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .al-field-label {
            display: block;
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
        }

        .al-input-wrap {
            position: relative;
            display: flex;
            align-items: center;
        }

        .al-input-icon {
            position: absolute;
            left: 14px;
            color: #9ca3af;
            font-size: 13px;
            pointer-events: none;
        }

        .al-input {
            width: 100%;
            padding: 11px 40px 11px 38px;
            border: 1px solid #d1d5db;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: #111827;
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .al-input:focus {
            outline: none;
            border-color: #123C24;
            box-shadow: 0 0 0 3px rgba(18, 60, 36, 0.12);
        }

        .al-input-eye {
            position: absolute;
            right: 12px;
            background: none;
            border: none;
            color: #6b7280;
            cursor: pointer;
            padding: 4px;
            font-size: 14px;
        }

        .al-input-eye:hover { color: #123C24; }

        .al-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
            font-size: 13px;
            color: #4b5563;
        }

        .al-remember {
            display: inline-flex;
            align-items: center;
            gap: 8px;
            cursor: pointer;
        }

        .al-remember input { accent-color: #123C24; }

        .al-submit {
            width: 100%;
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: #123C24;
            color: #ffffff;
            font-size: 14px;
            font-weight: 600;
            font-family: inherit;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.15s;
        }

        .al-submit:hover { background: #0d2b1a; }

        .al-back {
            margin-top: 24px;
            font-size: 13px;
            color: #6b7280;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }

        .al-back:hover { color: #123C24; }

        @media (max-width: 480px) {
            .al-inner { padding: 32px 24px 28px; }
        }
    </style>
</head>
<body>

<div class="al-wrapper">
    <div class="al-inner">

        <div class="al-brand">
            <x-brand-logo class="al-brand-logo" width="288" height="136" />
        </div>

        <h1 class="al-title">Masuk Admin</h1>
        <p class="al-subtitle">Masuk untuk mengelola Bali Scenic.</p>

        @if(session('error') || $errors->any())
        <div class="al-alert" role="alert">
            <div class="al-alert-icon"><i class="fa-solid fa-exclamation"></i></div>
            <div class="al-alert-body">
                <div class="al-alert-title">Gagal Masuk</div>
                <div class="al-alert-text">{{ session('error') ?: $errors->first() }}</div>
            </div>
        </div>
        @endif

        @if(session('success'))
        <div class="al-alert al-alert-success" role="status">
            <div class="al-alert-icon"><i class="fa-solid fa-check"></i></div>
            <div class="al-alert-body">
                <div class="al-alert-title">Berhasil</div>
                <div class="al-alert-text">{{ session('success') }}</div>
            </div>
        </div>
        @endif

        <form method="POST" action="{{ route('admin.login.post') }}" class="al-form">
            @csrf

            <div>
                <label for="username" class="al-field-label">Nama pengguna</label>
                <div class="al-input-wrap">
                    <i class="fa-solid fa-user al-input-icon" aria-hidden="true"></i>
                    <input type="text"
                           id="username"
                           name="username"
                           class="al-input"
                           placeholder="Masukkan nama pengguna"
                           value="{{ old('username') }}"
                           autocomplete="username"
                           autofocus
                           required>
                </div>
            </div>

            <div>
                <label for="password" class="al-field-label">Kata sandi</label>
                <div class="al-input-wrap">
                    <i class="fa-solid fa-lock al-input-icon" aria-hidden="true"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           class="al-input"
                           placeholder="Masukkan kata sandi"
                           autocomplete="current-password"
                           autocapitalize="off"
                           autocorrect="off"
                           spellcheck="false"
                           required>
                    <button type="button" class="al-input-eye" onclick="toggleAdminPw()" aria-label="Tampilkan kata sandi" data-show-label="Tampilkan kata sandi" data-hide-label="Sembunyikan kata sandi">
                        <i class="fa-regular fa-eye" id="adminEyeIcon"></i>
                    </button>
                </div>
            </div>

            <div class="al-meta-row">
                <label class="al-remember">
                    <input type="checkbox" name="remember" id="remember" value="1">
                    Ingat saya
                </label>
            </div>

            <button type="submit" class="al-submit">
                Masuk <i class="fa-solid fa-arrow-right" aria-hidden="true"></i>
            </button>
        </form>

        <a href="{{ url('/') }}" class="al-back">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i> Kembali ke situs Bali Scenic
        </a>

    </div>
</div>

<script>
function toggleAdminPw() {
    const input = document.getElementById('password');
    const icon = document.getElementById('adminEyeIcon');
    const toggle = document.querySelector('.al-input-eye');
    if (input.type === 'password') {
        input.type = 'text';
        icon.className = 'fa-regular fa-eye-slash';
        toggle.setAttribute('aria-label', toggle.dataset.hideLabel);
    } else {
        input.type = 'password';
        icon.className = 'fa-regular fa-eye';
        toggle.setAttribute('aria-label', toggle.dataset.showLabel);
    }
}
</script>

</body>
</html>
