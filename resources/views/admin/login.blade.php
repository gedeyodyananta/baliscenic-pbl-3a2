@extends('layouts.app')

@section('title', 'Admin Login | Avondora Travels')

@section('content')
    <section class="section-padding container" style="display: flex; justify-content: center; align-items: center; min-height: 50vh;">
        <div class="sidebar-box" style="background-color: var(--primary); width: 100%; max-width: 450px; border-radius: 8px; box-shadow: var(--shadow-hover); padding: 40px;">
            <h2 style="color: var(--white); text-align: center; margin-bottom: 10px; font-family: var(--font-serif);">Admin Dashboard</h2>
            <p style="color: var(--accent); text-align: center; font-size: 13px; text-transform: uppercase; letter-spacing: 1px; margin-bottom: 30px; font-weight: 600;">Avondora Travels Management</p>

            @if(session('error'))
                <div class="alert alert-error" style="margin-bottom: 20px; padding: 10px 15px; font-size: 13px;">
                    <i class="fa-solid fa-circle-xmark"></i> {{ session('error') }}
                </div>
            @endif

            <form action="{{ url('/admin/dashboard') }}" method="POST" class="light-form">
                @csrf
                <div class="form-group" style="margin-bottom: 25px;">
                    <label class="form-label" style="color: var(--white); font-weight: 500; font-size: 12px;">Admin Passcode *</label>
                    <input type="password" name="passcode" class="form-control" placeholder="••••••••" required style="letter-spacing: 3px; font-size: 18px; text-align: center;">
                    <span style="font-size: 11px; color: rgba(255,255,255,0.6); display: block; margin-top: 8px; text-align: center;">Enter "avondora2026" to login and test dashboard capabilities.</span>
                </div>

                <button type="submit" class="btn btn-gold" style="width: 100%; font-size: 13px;">Sign In <i class="fa-solid fa-right-to-bracket" style="margin-left: 8px;"></i></button>
            </form>
        </div>
    </section>
@endsection
