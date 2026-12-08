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
    'system_backup_enabled' => (bool) env('GOOGLE_DRIVE_SYSTEM_BACKUP_ENABLED', false),
    'nginx_paths' => array_values(array_filter(array_map('trim', explode(',', (string) env('GOOGLE_DRIVE_NGINX_PATHS',
        '/www/server/nginx/conf/nginx.conf,/www/server/panel/vhost/nginx/ografi.com.conf,/www/server/panel/vhost/rewrite/ografi.com.conf,/www/server/panel/vhost/nginx/extension/ografi.com,/www/server/panel/vhost/nginx/well-known/ografi.com.conf'
    ))))),
    'prune_enabled' => (bool) env('GOOGLE_DRIVE_PRUNE_ENABLED', false),
    'mysqldump_path' => env('MYSQLDUMP_PATH', 'mysqldump'),
    'mysql_path' => env('MYSQL_PATH', 'mysql'),
    'restore_username' => env('GOOGLE_DRIVE_RESTORE_USERNAME'),
    'restore_password' => env('GOOGLE_DRIVE_RESTORE_PASSWORD'),
    'backup_retention' => (int) env('GOOGLE_DRIVE_BACKUP_RETENTION', 30),
];
