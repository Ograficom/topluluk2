<?php

return [
    'enabled' => (bool) env('GOOGLE_DRIVE_ENABLED', false),
    'client_id' => env('GOOGLE_DRIVE_CLIENT_ID'),
    'client_secret' => env('GOOGLE_DRIVE_CLIENT_SECRET'),
    'redirect_uri' => env('GOOGLE_DRIVE_REDIRECT_URI', rtrim((string) env('APP_URL'), '/').'/admin/google-drive/callback'),
    'scopes' => [
        'openid',
        'email',
        'https://www.googleapis.com/auth/drive.file',
    ],
    'root_folder_name' => env('GOOGLE_DRIVE_ROOT_FOLDER', 'OGRAFI_STORAGE'),
    'backup_enabled' => (bool) env('GOOGLE_DRIVE_BACKUP_ENABLED', false),
    'prune_enabled' => (bool) env('GOOGLE_DRIVE_PRUNE_ENABLED', false),
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'mysql_path' => env('MYSQL_PATH', 'mysql'),
    'restore_username' => env('GOOGLE_DRIVE_RESTORE_USERNAME'),
    'restore_password' => env('GOOGLE_DRIVE_RESTORE_PASSWORD'),
    'backup_retention' => (int) env('GOOGLE_DRIVE_BACKUP_RETENTION', 30),
];
