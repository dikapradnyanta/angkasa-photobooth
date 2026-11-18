<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Alerting — AB-31
    |--------------------------------------------------------------------------
    |
    | Alert selalu ditulis ke log (level warning/error/critical). Jika
    | ALERT_WEBHOOK_URL diisi, alert juga dikirim ke webhook (format kompatibel
    | Slack/Discord: {"text": "..."}).
    |
    */

    'webhook_url' => env('ALERT_WEBHOOK_URL'),

    // Alert yang sama (event + key) tidak dikirim ulang dalam jendela ini (menit).
    'dedupe_minutes' => (int) env('ALERT_DEDUPE_MINUTES', 30),

    // Booth dianggap offline bila tidak ada heartbeat selama N menit.
    'booth_offline_after_minutes' => (int) env('ALERT_BOOTH_OFFLINE_MINUTES', 5),

];
