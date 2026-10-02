<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="robots" content="noindex, nofollow">
    <title>Admin Login | Avondora Travels</title>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&family=Playfair+Display:wght@600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="{{ asset('css/admin.css') }}">
</head>
<body>

<div class="adm-login-page">

    {{-- Left: Brand hero --}}
    <div class="adm-login-hero">
        <div class="adm-login-hero-bg" style="background-image: url('{{ asset('images/homepage/sigiriya/Aerial View of Sigiriya (Lions Rock) in Sri Lanka.jpg') }}');"></div>
        <div class="adm-login-hero-content">
            <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels" class="adm-login-hero-logo">
            <h2>Manage Your Journeys</h2>
            <p>Tours, bookings, gallery, and client inquiries — everything in one place for Anton & the Avondora team.</p>
            <ul class="adm-login-hero-features">
                <li><i class="fa-solid fa-route"></i> Manage multi-day & day tours</li>
                <li><i class="fa-solid fa-calendar-check"></i> Track bookings & payments</li>
                <li><i class="fa-solid fa-envelope"></i> Reply to client inquiries</li>
                <li><i class="fa-solid fa-images"></i> Update gallery & content</li>
            </ul>
        </div>
    </div>

    {{-- Right: Login form --}}
    <div class="adm-login-panel">
        <div class="adm-login-card">
            <div class="adm-login-mobile-logo">
                <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels">
            </div>

            <div class="adm-login-brand">
                <img src="{{ asset('images/logo.png') }}" alt="Avondora Travels">
                <h1>Welcome Back</h1>
                <p class="adm-login-sub">Sign in to <strong>Avondora Admin</strong></p>
            </div>

            @if(session('error'))
                <div class="adm-alert adm-alert-error"><i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}</div>
            @endif
            @if(session('success'))
                <div class="adm-alert adm-alert-success"><i class="fa-solid fa-circle-check"></i> {{ session('success') }}</div>
            @endif

            @if($errors->any())
                <div class="adm-alert adm-alert-error">
                    <i class="fa-solid fa-circle-exclamation"></i>
                    {{ $errors->first() }}
                </div>
            @endif

            <form method="POST" action="{{ route('admin.login') }}">
                @csrf

                <div class="adm-login-field">
                    <label for="email">Email Address</label>
                    <i class="fa-solid fa-envelope field-icon"></i>
                    <input type="email" id="email" name="email" class="adm-form-control" placeholder="admin@avondoratravels.com" required value="{{ old('email') }}" autofocus>
                </div>

                <div class="adm-login-field adm-password-field">
                    <label for="password">Password</label>
                    <i class="fa-solid fa-lock field-icon"></i>
                    <input
                        type="password"
                        id="password"
                        name="password"
                        class="adm-form-control adm-password-input"
                        placeholder="Enter your password"
                        autocomplete="current-password"
                        autocapitalize="off"
                        autocorrect="off"
                        spellcheck="false"
                        required
                    >
                </div>

                <div class="adm-login-options">
                    <label class="adm-login-remember">
                        <input type="checkbox" name="remember" id="remember" value="1">
                        Remember Me
                    </label>
                </div>

                <button type="submit" class="adm-btn adm-btn-primary adm-login-submit">
                    <i class="fa-solid fa-right-to-bracket"></i> Sign In to Dashboard
                </button>
            </form>

            <div class="adm-login-footer">
                <a href="{{ url('/') }}"><i class="fa-solid fa-arrow-left"></i> Back to Website</a>
            </div>
        </div>
    </div>

</div>

</body>
</html>
