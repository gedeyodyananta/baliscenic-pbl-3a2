<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <meta name="theme-color" content="#052F20">
    @include('layouts.partials.branding-head', ['brandingTabTitle' => 'Masuk Admin'])
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Playfair+Display:wght@700&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    @vite(['resources/css/app.css'])
    <style>
        *, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

        body {
            font-family: var(--font-sans);
            min-height: 100dvh;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 24px;
            color: var(--color-bali-charcoal);
        }

        .al-wrapper {
            width: 100%;
            max-width: 480px;
        }

        .al-inner {
            border-radius: 16px;
            padding: 44px 40px 36px;
            display: flex;
            flex-direction: column;
            align-items: center;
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
            border-bottom: 1px solid var(--bs-outline);
        }

        .al-brand-logo {
            display: block;
            width: min(18rem, 100%);
            height: auto;
            transform: translateY(2rem);
        }

        .al-title {
            font-size: 26px;
            font-weight: 700;
            font-family: var(--font-serif);
            margin-bottom: 6px;
            margin-top: 20px;
            text-align: center;
        }

        .al-subtitle {
            font-size: 13px;
            color: #536158;
            text-align: center;
            line-height: 1.6;
            max-width: 340px;
            margin-bottom: 20px;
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
            padding: 11px 12px 11px 38px;
            border: 1px solid #818b84;
            border-radius: 10px;
            font-size: 14px;
            font-family: inherit;
            color: var(--color-bali-charcoal);
            background: #ffffff;
            transition: border-color 0.15s, box-shadow 0.15s;
        }

        .al-input:focus {
            border-color: var(--color-bali-forest);
        }

        #password { min-height: 48px; padding-right: 52px; }

        .al-input-eye {
            position: absolute;
            inset: 0 2px 0 auto;
            margin-block: auto;
            translate: none;
            display: grid;
            place-items: center;
            width: 44px;
            height: 44px;
            background: none;
            border: none;
            border-radius: 8px;
            color: #6b7280;
            cursor: pointer;
            padding: 0;
        }

        .al-input-eye svg { display: block; }
        .al-input-eye:is(:hover, :focus-visible) { color: var(--color-bali-forest); background: #f5f6f3; }
        .al-input-eye:active { background: #e0e5dd; }
        .al-input-eye:focus-visible { outline: 2px solid var(--color-bali-forest); outline-offset: -2px; }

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
            min-height: 44px;
            gap: 8px;
            cursor: pointer;
        }

        .al-remember input { width: 24px; height: 24px; accent-color: var(--color-bali-forest); }

        .al-submit {
            width: 100%;
            padding: 12px 18px;
            border: none;
            border-radius: 10px;
            background: var(--color-bali-forest);
            color: var(--color-bali-soft-ivory);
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

        .al-submit:hover { background: var(--color-bali-deep-forest); }

        .al-back {
            min-height: 44px;
            margin-top: 12px;
            font-size: 13px;
            color: #536158;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 6px;
            transition: color 0.15s;
        }

        .al-back:hover { color: var(--color-bali-forest); }

        .al-input:focus-visible,
        .al-remember input:focus-visible,
        .al-submit:focus-visible,
        .al-back:focus-visible { outline: 2px solid var(--color-bali-forest); outline-offset: 3px; }

        @media (max-width: 480px) {
            .al-inner { padding: 32px 24px 28px; }
        }

        @media (max-width: 360px) {
            .al-inner { padding-inline: 20px; }
        }
    </style>
</head>
<body class="auth-entry">

<main class="al-wrapper">
    <div class="al-inner auth-surface">

        <div class="al-brand">
            <x-brand-logo class="al-brand-logo" width="288" height="136" />
        </div>

        <h1 class="al-title auth-heading">Masuk Admin</h1>
        <p class="al-subtitle">Masuk untuk mengelola Bali Scenic.</p>

        @if($errors->any())
        <div class="al-alert" role="alert">
            <div class="al-alert-icon"><i class="fa-solid fa-exclamation"></i></div>
            <div class="al-alert-body">
                <div class="al-alert-title">Gagal Masuk</div>
                <div class="al-alert-text">{{ $errors->first() }}</div>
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
                    <x-password-visibility target="password" class="al-input-eye" />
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
</main>

<x-site-notifications />
<script src="{{ asset('js/password-visibility.js') }}?v={{ hash_file('sha256', public_path('js/password-visibility.js')) }}" defer></script>

</body>
</html>
