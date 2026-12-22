<?php

return [
    'is_production' => (bool) env('MIDTRANS_IS_PRODUCTION', false),
    'server_key' => env('MIDTRANS_SERVER_KEY'),
    'client_key' => env('MIDTRANS_CLIENT_KEY'),
    // Opt in only if every enabled channel can be discovered by merchant order ID (including during a pending payment).
    'order_status_covers_enabled_channels' => (bool) env('MIDTRANS_ORDER_STATUS_COVERS_ENABLED_CHANNELS', false),

    // Signature Secret Key: separate key for verifying signature_key in HTTP notifications.
    // Changed Oct 28 2026: signature verification now uses Signature Secret Key, not Server Key.
    // https://docs.midtrans.com/docs/access-keys
    // For legacy accounts, Signature Secret Key initially matches Server Key.
    'signature_key' => env('MIDTRANS_SIGNATURE_KEY', env('MIDTRANS_SERVER_KEY')),
];
