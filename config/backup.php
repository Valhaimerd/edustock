<?php

return [
    'disk' => env('BACKUP_DISK', 'local'),
    'external_disk' => env('BACKUP_EXTERNAL_DISK'),
    'retention_days' => (int) env('BACKUP_RETENTION_DAYS', 30),
    'recipient_email' => env('BACKUP_RECIPIENT_EMAIL'),
    'pg_dump_path' => env('PG_DUMP_PATH'),
];
