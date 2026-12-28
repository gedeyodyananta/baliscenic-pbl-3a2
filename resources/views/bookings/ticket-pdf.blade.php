<!doctype html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="utf-8">
    <title>{{ app()->getLocale() === 'id' ? 'E-tiket Bali Scenic' : 'Bali Scenic e-ticket' }} {{ $booking->booking_code }}</title>
    <style>
        @page { margin: 36pt; }
        body { margin: 0; font: 11pt/1.45 "DejaVu Sans", sans-serif; color: #242923; }
        .bk-eticket { border: 1px solid #c9c8c1; border-radius: 12pt; background: #fbf9f8; }
        .bk-eticket-header { padding: 12pt 24pt 22pt; border-radius: 11pt 11pt 0 0; background: #002e1b; color: #fbf9f8; text-align: center; }
        .bk-eticket-brand { display: block; width: 230pt; height: 108pt; margin: 0 auto -23pt; }
        .bk-eticket-brand-sub { display: block; margin-bottom: 11pt; text-transform: uppercase; }
        .bk-eticket-confirmed-badge { display: inline-block; padding: 5pt 9pt; border: 1px solid #a8b9a3; border-radius: 5pt; }
        .bk-eticket-body { padding: 24pt; }
        .bk-eticket-dest-row { min-height: 100pt; padding-bottom: 16pt; }
        .bk-eticket-thumb { float: left; width: auto; height: auto; max-width: 136pt; max-height: 100pt; margin-right: 15pt; border-radius: 6pt; }
        .bk-eticket-dest-name { margin: 2pt 0 4pt; color: #002e1b; font: bold 19pt/1.25 "DejaVu Serif", serif; }
        .bk-eticket-dest-loc { margin: 0; color: #414943; }
        .bk-eticket-grid { clear: both; padding-top: 15pt; border-top: 1px solid #c9c8c1; }
        .bk-eticket-cell { display: inline-block; width: 21.5%; vertical-align: top; margin: 0 2% 12pt 0; overflow-wrap: break-word; }
        .bk-eticket-cell-label, .bk-eticket-dest-label { display: block; color: #414943; font-size: 9pt; text-transform: uppercase; }
        .bk-eticket-cell-value { font-weight: bold; }
        .bk-eticket-perf { margin: 6pt 0 14pt; border-top: 1px dashed #8d958e; }
        .bk-eticket-code-row > div { display: inline-block; width: 48%; vertical-align: middle; }
        .bk-eticket-code { color: #002e1b; font-size: 20pt; font-weight: bold; }
        .bk-eticket-verify-note h2 { margin: 0 0 2pt; color: #002e1b; font-size: 11pt; }
        .bk-eticket-verify-note p { margin: 0; }
    </style>
</head>
<body>
    @include('bookings.partials.ticket')
</body>
</html>
