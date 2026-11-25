<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Sign In — Bali SCENIC</title>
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
        }

        /* No dot pattern, no border glow */

        /* Simple card wrapper — no glow border */
        .al-wrapper {
            position: relative;
            z-index: 1;
            width: 100%;
            max-width: 540px;
        }

        .al-inner {
            background: #ffffff;
            border-radius: 16px;
            padding: 48px 48px 40px;
            display: flex;
            flex-direction: column;
            align-items: center;
            box-shadow: 0 4px 32px rgba(0,0,0,0.08), 0 1px 4px rgba(0,0,0,0.04);
        }

        /* Brand header */
        .al-brand {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 28px;
        }

        .al-brand-name {
            font-size: 22px;
            font-weight: 800;
            color: #111827;
            letter-spacing: -0.02em;
            font-family: 'Playfair Display', serif;
        }

        .al-brand-badge {
            background: #e8e6e0;
            color: #6b7280;
            font-size: 10px;
            font-weight: 700;
            letter-spacing: 0.1em;
            text-transform: uppercase;
            padding: 4px 10px;
            border-radius: 20px;
        }

        /* Title */
        .al-title {
            font-size: 32px;
            font-weight: 800;
            color: #111827;
            font-family: 'Playfair Display', serif;
            margin-bottom: 10px;
            text-align: center;
        }

        .al-subtitle {
            font-size: 13px;
            color: #6b7280;
            text-align: center;
            line-height: 1.6;
            max-width: 320px;
            margin-bottom: 28px;
        }

        /* Error alert */
        .al-alert {
            width: 100%;
            max-width: 360px;
            background: #fff0f0;
            border: 1px solid #fecaca;
            border-radius: 10px;
            padding: 12px 16px;
            margin-bottom: 20px;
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
            color: #ef4444;
            margin-bottom: 3px;
        }

        .al-alert-text {
            font-size: 12px;
            color: #9b1c1c;
            line-height: 1.5;
        }

        .al-alert-close {
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            font-size: 16px;
            line-height: 1;
            padding: 0;
            flex-shrink: 0;
        }

        .al-alert-close:hover { color: #374151; }

        /* Success alert */
        .al-alert-success {
            background: #f0fdf4;
            border-color: #bbf7d0;
        }
        .al-alert-success .al-alert-icon { background: #22c55e; }
        .al-alert-success .al-alert-title { color: #15803d; }
        .al-alert-success .al-alert-text { color: #166534; }

        /* Form */
        .al-form {
            width: 100%;
            max-width: 360px;
            display: flex;
            flex-direction: column;
            gap: 16px;
        }

        .al-field-label {
            font-size: 12px;
            font-weight: 600;
            color: #374151;
            margin-bottom: 6px;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .al-field-label a {
            color: #123C24;
            text-decoration: none;
            font-weight: 500;
        }

        .al-field-label a:hover { text-decoration: underline; }

        .al-input-wrap {
            position: relative;
        }

        .al-input-icon {
            position: absolute;
            left: 12px;
            top: 50%;
            transform: translateY(-50%);
            color: #9ca3af;
            font-size: 13px;
            pointer-events: none;
        }

        .al-input {
            width: 100%;
            padding: 11px 40px 11px 38px;
            border: 1.5px solid #e5e7eb;
            border-radius: 9px;
            font-size: 13.5px;
            color: #111827;
            background: #fff;
            outline: none;
            font-family: inherit;
            transition: border-color 0.2s ease, box-shadow 0.2s ease;
        }

        .al-input:focus {
            border-color: #123C24;
            box-shadow: 0 0 0 3px rgba(18,60,36,0.08);
        }

        .al-input::placeholder { color: #9ca3af; }

        .al-input-eye {
            position: absolute;
            right: 12px;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #9ca3af;
            cursor: pointer;
            font-size: 14px;
            padding: 0;
            line-height: 1;
        }

        .al-input-eye:hover { color: #374151; }

        /* Remember + gateway row */
        .al-meta-row {
            display: flex;
            align-items: center;
            justify-content: space-between;
        }

        .al-remember {
            display: flex;
            align-items: center;
            gap: 8px;
            font-size: 12px;
            color: #374151;
            cursor: pointer;
        }

        .al-remember input[type="checkbox"] {
            width: 15px;
            height: 15px;
            accent-color: #123C24;
            cursor: pointer;
        }

        .al-gateway {
            display: flex;
            align-items: center;
            gap: 6px;
            font-size: 12px;
            color: #6b7280;
        }

        .al-gateway-dot {
            width: 7px;
            height: 7px;
            border-radius: 50%;
            background: #f59e0b;
            display: inline-block;
        }

        /* Submit button */
        .al-submit {
            width: 100%;
            padding: 13px;
            background: #123C24;
            color: #fff;
            border: none;
            border-radius: 50px;
            font-size: 14px;
            font-weight: 700;
            cursor: pointer;
            font-family: inherit;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 8px;
            transition: background 0.2s ease, transform 0.1s ease;
            letter-spacing: 0.01em;
        }

        .al-submit:hover { background: #0d2a1a; }
        .al-submit:active { transform: scale(0.99); }

        /* Security notice */
        .al-security {
            width: 100%;
            max-width: 360px;
            background: #fff;
            border: 1px solid #e8ede6;
            border-radius: 9px;
            padding: 11px 14px;
            display: flex;
            align-items: flex-start;
            gap: 10px;
            margin-top: 4px;
        }

        .al-security i { color: #123C24; font-size: 13px; margin-top: 1px; flex-shrink: 0; }

        .al-security-text {
            font-size: 11.5px;
            color: #6b7280;
            line-height: 1.55;
        }

        .al-security-text strong { color: #123C24; font-weight: 600; }

        /* Back link */
        .al-back {
            margin-top: 20px;
            font-size: 12px;
            color: #9ca3af;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 6px;
            transition: color 0.2s;
        }

        .al-back:hover { color: #374151; }
    </style>
</head>
<body>

<div class="al-wrapper">
    <div class="al-inner">

        {{-- Brand --}}
        <div class="al-brand">
            <span class="al-brand-name">BALI SCENIC</span>
            <span class="al-brand-badge">Management Console</span>
        </div>

        {{-- Title --}}
        <h1 class="al-title">Admin Sign In</h1>
        <p class="al-subtitle">Enter your administrative credentials to access the tourism management console.</p>

        {{-- Error alert --}}
        @if(session('error') || $errors->any())
        <div class="al-alert" id="alAlert">
            <div class="al-alert-icon"><i class="fa-solid fa-exclamation"></i></div>
            <div class="al-alert-body">
                <div class="al-alert-title">Authentication Failed</div>
                <div class="al-alert-text">
                    {{ session('error') ?: $errors->first() ?: 'Incorrect username or password. Please check your credentials or contact system administrator.' }}
                </div>
            </div>
            <button type="button" class="al-alert-close" onclick="this.closest('.al-alert').remove()">×</button>
        </div>
        @endif

        {{-- Success alert --}}
        @if(session('success'))
        <div class="al-alert al-alert-success">
            <div class="al-alert-icon"><i class="fa-solid fa-check"></i></div>
            <div class="al-alert-body">
                <div class="al-alert-title">Success</div>
                <div class="al-alert-text">{{ session('success') }}</div>
            </div>
        </div>
        @endif

        {{-- Form --}}
        <form method="POST" action="{{ route('admin.login') }}" class="al-form">
            @csrf

            {{-- Username --}}
            <div>
                <div class="al-field-label">Email / Staff Identifier</div>
                <div class="al-input-wrap">
                    <i class="fa-solid fa-envelope al-input-icon"></i>
                    <input type="email"
                           id="email"
                           name="email"
                           class="al-input"
                           placeholder="admin@baliscenic.com"
                           value="{{ old('email') }}"
                           autocomplete="email"
                           autofocus
                           required>
                </div>
            </div>

            {{-- Password --}}
            <div>
                <div class="al-field-label">
                    <span>Security Key / Password</span>
                    <a href="#">Reset Key?</a>
                </div>
                <div class="al-input-wrap">
                    <i class="fa-solid fa-lock al-input-icon"></i>
                    <input type="password"
                           id="password"
                           name="password"
                           class="al-input"
                           placeholder="••••••••••••"
                           autocomplete="current-password"
                           required>
                    <button type="button" class="al-input-eye" onclick="togglePw()" id="eyeBtn">
                        <i class="fa-regular fa-eye" id="eyeIcon"></i>
                    </button>
                </div>
            </div>

            {{-- Remember + Gateway --}}
            <div class="al-meta-row">
                <label class="al-remember">
                    <input type="checkbox" name="remember" value="1" checked>
                    Remember terminal for 8 hrs
                </label>
                <span class="al-gateway">
                    <span class="al-gateway-dot"></span> Gateway Online
                </span>
            </div>

            {{-- Submit --}}
            <button type="submit" class="al-submit">
                Sign In <i class="fa-solid fa-arrow-right"></i>
            </button>

        </form>

        {{-- Security notice --}}
        <div class="al-security">
            <i class="fa-solid fa-shield-halved"></i>
            <span class="al-security-text">
                Protected system for authorized <strong>Bali SCENIC</strong> personnel only. 2FA mandatory for off-site access.
            </span>
        </div>

        {{-- Back link --}}
        <a href="{{ url('/') }}" class="al-back">
            <i class="fa-solid fa-arrow-left"></i> Return to Public Website
        </a>

    </div>
</div>

<script>
function togglePw() {
    const inp  = document.getElementById('password');
    const icon = document.getElementById('eyeIcon');
    if (inp.type === 'password') {
        inp.type = 'text';
        icon.className = 'fa-regular fa-eye-slash';
    } else {
        inp.type = 'password';
        icon.className = 'fa-regular fa-eye';
    }
}
</script>

</body>
</html>
