<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ __('app.contact_mail_heading') }}</title>
</head>
<body style="margin:0;padding:32px;background:#f8f7f2;color:#1b1c1c;font-family:Arial,sans-serif;line-height:1.6;">
    <main style="max-width:680px;margin:0 auto;padding:32px;background:#ffffff;border:1px solid #e3e1da;">
        <h1 style="margin:0 0 12px;color:#17452f;font-size:24px;">{{ __('app.contact_mail_heading') }}</h1>
        <p style="margin:0 0 24px;">{{ __('app.contact_mail_intro') }}</p>

        <dl style="margin:0;">
            <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_name') }}</dt>
            <dd style="margin:4px 0 0;">{{ $inquiry['nama'] }}</dd>

            <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_email') }}</dt>
            <dd style="margin:4px 0 0;"><a href="mailto:{{ $inquiry['email'] }}">{{ $inquiry['email'] }}</a></dd>

            @if(!empty($inquiry['telepon']))
                <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_phone') }}</dt>
                <dd style="margin:4px 0 0;">{{ $inquiry['telepon'] }}</dd>
            @endif

            <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_subject') }}</dt>
            <dd style="margin:4px 0 0;">{{ $topicLabel }}</dd>

            @if(!empty($inquiry['booking_ref']))
                <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_ref') }}</dt>
                <dd style="margin:4px 0 0;">{{ $inquiry['booking_ref'] }}</dd>
            @endif

            <dt style="margin-top:16px;font-weight:700;">{{ __('app.contact_label_message') }}</dt>
            <dd style="margin:4px 0 0;white-space:pre-wrap;">{{ $inquiry['pesan'] }}</dd>
        </dl>
    </main>
</body>
</html>
