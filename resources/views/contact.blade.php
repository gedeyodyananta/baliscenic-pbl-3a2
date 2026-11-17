@extends('layouts.app')
@section('title', __('app.contact_title') . ' — Bali Scenic')
@section('meta_description', __('app.contact_subtitle'))

@section('content')

{{-- Hero --}}
<section style="background:var(--bs-primary);padding:72px 24px 56px;text-align:center;">
    <div style="max-width:600px;margin:0 auto;">
        <h1 style="font-size:clamp(28px,5vw,42px);font-weight:700;margin-bottom:10px;
                   color:white;font-family:var(--font-serif);letter-spacing:-0.02em;">
            {{ __('app.contact_title') }}
        </h1>
        <p style="font-size:16px;color:rgba(255,255,255,0.85);line-height:1.7;margin:0;">
            {{ __('app.contact_subtitle') }}
        </p>
    </div>
</section>

{{-- Konten --}}
<section style="padding:64px 24px;background:var(--bs-bg-page);">
    <div style="max-width:600px;margin:0 auto;">

        @if(session('success'))
        <div style="background:#d1fae5;color:#065f46;border:1px solid #6ee7b7;border-radius:10px;
                    padding:14px 18px;margin-bottom:24px;display:flex;align-items:center;gap:10px;font-size:14px;">
            <i class="fa-solid fa-circle-check"></i> {{ session('success') }}
        </div>
        @endif

        @if($errors->any())
        <div style="background:#fee2e2;color:#991b1b;border:1px solid #fca5a5;border-radius:10px;
                    padding:14px 18px;margin-bottom:24px;font-size:13px;">
            <ul style="margin:0;padding-left:18px;">
                @foreach($errors->all() as $e)<li>{{ $e }}</li>@endforeach
            </ul>
        </div>
        @endif

        {{-- Form card --}}
        <div style="background:white;border-radius:16px;padding:36px;border:1px solid var(--bs-outline);
                    box-shadow:0 2px 16px rgba(23,69,47,0.06);">

            <form action="{{ route('contact.submit') }}" method="POST">
                @csrf

                {{-- Nama + Email --}}
                <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-bottom:16px;">
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;
                                      color:var(--bs-charcoal);margin-bottom:6px;letter-spacing:0.03em;">
                            {{ __('app.contact_name') }} <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="text" name="nama" value="{{ old('nama') }}" required
                               placeholder="{{ app()->getLocale()==='id' ? 'Nama lengkap Anda' : 'Your full name' }}"
                               style="width:100%;padding:10px 14px;border:1.5px solid var(--bs-outline);
                                      border-radius:8px;font-size:14px;font-family:var(--font-sans);
                                      color:var(--bs-charcoal);background:white;outline:none;
                                      transition:border-color 0.2s;box-sizing:border-box;"
                               onfocus="this.style.borderColor='var(--bs-primary)'"
                               onblur="this.style.borderColor='var(--bs-outline)'">
                    </div>
                    <div>
                        <label style="display:block;font-size:12px;font-weight:700;
                                      color:var(--bs-charcoal);margin-bottom:6px;letter-spacing:0.03em;">
                            {{ __('app.contact_email') }} <span style="color:#ef4444;">*</span>
                        </label>
                        <input type="email" name="email" value="{{ old('email') }}" required
                               placeholder="email@contoh.com"
                               style="width:100%;padding:10px 14px;border:1.5px solid var(--bs-outline);
                                      border-radius:8px;font-size:14px;font-family:var(--font-sans);
                                      color:var(--bs-charcoal);background:white;outline:none;
                                      transition:border-color 0.2s;box-sizing:border-box;"
                               onfocus="this.style.borderColor='var(--bs-primary)'"
                               onblur="this.style.borderColor='var(--bs-outline)'">
                    </div>
                </div>

                {{-- Telepon --}}
                <div style="margin-bottom:16px;">
                    <label style="display:block;font-size:12px;font-weight:700;
                                  color:var(--bs-charcoal);margin-bottom:6px;letter-spacing:0.03em;">
                        {{ __('app.contact_phone') }}
                    </label>
                    <input type="text" name="telepon" value="{{ old('telepon') }}"
                           placeholder="+62 812 3456 7890"
                           style="width:100%;padding:10px 14px;border:1.5px solid var(--bs-outline);
                                  border-radius:8px;font-size:14px;font-family:var(--font-sans);
                                  color:var(--bs-charcoal);background:white;outline:none;
                                  transition:border-color 0.2s;box-sizing:border-box;"
                           onfocus="this.style.borderColor='var(--bs-primary)'"
                           onblur="this.style.borderColor='var(--bs-outline)'">
                </div>

                {{-- Pesan --}}
                <div style="margin-bottom:24px;">
                    <label style="display:block;font-size:12px;font-weight:700;
                                  color:var(--bs-charcoal);margin-bottom:6px;letter-spacing:0.03em;">
                        {{ __('app.contact_message') }} <span style="color:#ef4444;">*</span>
                    </label>
                    <textarea name="pesan" rows="5" required
                              placeholder="{{ app()->getLocale()==='id' ? 'Tulis pesan Anda di sini...' : 'Write your message here...' }}"
                              style="width:100%;padding:10px 14px;border:1.5px solid var(--bs-outline);
                                     border-radius:8px;font-size:14px;font-family:var(--font-sans);
                                     color:var(--bs-charcoal);background:white;outline:none;
                                     resize:vertical;min-height:130px;transition:border-color 0.2s;
                                     box-sizing:border-box;"
                              onfocus="this.style.borderColor='var(--bs-primary)'"
                              onblur="this.style.borderColor='var(--bs-outline)'">{{ old('pesan') }}</textarea>
                </div>

                {{-- Submit --}}
                <button type="submit"
                        style="width:100%;padding:14px;background:var(--bs-primary);color:white;
                               border:none;border-radius:10px;font-size:14px;font-weight:700;
                               font-family:var(--font-sans);letter-spacing:0.04em;cursor:pointer;
                               display:flex;align-items:center;justify-content:center;gap:8px;
                               transition:background 0.2s;"
                        onmouseenter="this.style.background='var(--bs-primary-dark)'"
                        onmouseleave="this.style.background='var(--bs-primary)'">
                    <i class="fa-solid fa-paper-plane"></i>
                    {{ __('app.contact_send') }}
                </button>
            </form>
        </div>

        {{-- Info kontak --}}
        <div style="display:grid;grid-template-columns:1fr 1fr;gap:16px;margin-top:20px;">
            <a href="https://wa.me/6281234567890" target="_blank" rel="noopener"
               style="background:white;border-radius:12px;padding:18px 20px;
                      border:1px solid var(--bs-outline);display:flex;align-items:center;gap:12px;
                      text-decoration:none;transition:box-shadow 0.2s;"
               onmouseenter="this.style.boxShadow='0 4px 16px rgba(23,69,47,0.1)'"
               onmouseleave="this.style.boxShadow=''">
                <div style="width:40px;height:40px;border-radius:10px;background:#dcfce7;flex-shrink:0;
                            display:flex;align-items:center;justify-content:center;">
                    <i class="fa-brands fa-whatsapp" style="color:#16a34a;font-size:18px;"></i>
                </div>
                <div>
                    <p style="font-size:12px;font-weight:700;color:var(--bs-charcoal);margin:0 0 2px;">WhatsApp</p>
                    <p style="font-size:12px;color:var(--bs-charcoal-muted);margin:0;">+62 812 3456 7890</p>
                </div>
            </a>
            <a href="mailto:info@baliscenic.com"
               style="background:white;border-radius:12px;padding:18px 20px;
                      border:1px solid var(--bs-outline);display:flex;align-items:center;gap:12px;
                      text-decoration:none;transition:box-shadow 0.2s;"
               onmouseenter="this.style.boxShadow='0 4px 16px rgba(23,69,47,0.1)'"
               onmouseleave="this.style.boxShadow=''">
                <div style="width:40px;height:40px;border-radius:10px;background:rgba(23,69,47,0.08);flex-shrink:0;
                            display:flex;align-items:center;justify-content:center;">
                    <i class="fa-solid fa-envelope" style="color:var(--bs-primary);font-size:16px;"></i>
                </div>
                <div>
                    <p style="font-size:12px;font-weight:700;color:var(--bs-charcoal);margin:0 0 2px;">Email</p>
                    <p style="font-size:12px;color:var(--bs-charcoal-muted);margin:0;">info@baliscenic.com</p>
                </div>
            </a>
        </div>

    </div>
</section>

@endsection
