<?php

return [
    'title' => 'Webhooks',
    'secret_help' => 'Used to sign each request (X-Minio-Signature, HMAC-SHA256). Leave empty to send unsigned.',
    'events_help' => 'Leave all unchecked to receive every event.',

    'fields' => [
        'name' => 'Name',
        'url' => 'URL',
        'secret' => 'Signing secret',
        'events' => 'Events',
        'is_active' => 'Active',
        'last_triggered_at' => 'Last sent',
        'last_status' => 'Last status',
    ],
];
