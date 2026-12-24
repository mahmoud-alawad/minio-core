<?php

return [
    'title' => 'الويب هوك',
    'secret_help' => 'يُستخدم لتوقيع كل طلب (X-Minio-Signature، HMAC-SHA256). اتركه فارغًا لإرسال بدون توقيع.',
    'events_help' => 'اترك الكل غير محدد لاستقبال كل الأحداث.',

    'fields' => [
        'name' => 'الاسم',
        'url' => 'الرابط',
        'secret' => 'سر التوقيع',
        'events' => 'الأحداث',
        'is_active' => 'نشط',
        'last_triggered_at' => 'آخر إرسال',
        'last_status' => 'آخر حالة',
    ],
];
