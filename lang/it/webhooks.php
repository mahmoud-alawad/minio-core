<?php

return [
    'title' => 'Webhook',
    'secret_help' => 'Usato per firmare ogni richiesta (X-Minio-Signature, HMAC-SHA256). Lascia vuoto per non firmare.',
    'events_help' => 'Lascia tutto deselezionato per ricevere ogni evento.',

    'fields' => [
        'name' => 'Nome',
        'url' => 'URL',
        'secret' => 'Segreto di firma',
        'events' => 'Eventi',
        'is_active' => 'Attivo',
        'last_triggered_at' => 'Ultimo invio',
        'last_status' => 'Ultimo stato',
    ],
];
