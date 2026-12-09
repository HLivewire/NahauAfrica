<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    | Note: On Laravel Cloud, Illuminate\Foundation\CloudBootstrapper injects
    | attached Object Storage disks from LARAVEL_CLOUD_DISK_CONFIG and sets
    | filesystems.default automatically after configuration is loaded.
    */
    'default' => env('FILESYSTEM_DISK', 'local'),

    /*
    |--------------------------------------------------------------------------
    | Media Disk (story covers, chapter images, author/team photos, chapter audio)
    |--------------------------------------------------------------------------
    | Local development uses "media" (public/uploads/...).
    | On Laravel Cloud, media_disk_name() automatically resolves to the attached
    | cloud bucket disk (whether named "public", "s3", or custom).
    */
    'media_disk' => env('MEDIA_DISK', 'media'),

    'disks' => [

        'media' => [
            'driver' => 'local',
            'root' => public_path(),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/'),
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        'local' => [
            'driver' => 'local',
            'root' => storage_path('app/private'),
            'serve' => true,
            'throw' => false,
            'report' => false,
        ],

        'public' => [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

        's3' => [
            'driver' => 's3',
            'key' => env('AWS_ACCESS_KEY_ID'),
            'secret' => env('AWS_SECRET_ACCESS_KEY'),
            'region' => env('AWS_DEFAULT_REGION', 'auto'),
            'bucket' => env('AWS_BUCKET'),
            'url' => env('AWS_URL'),
            'endpoint' => env('AWS_ENDPOINT'),
            'use_path_style_endpoint' => filter_var(env('AWS_USE_PATH_STYLE_ENDPOINT', false), FILTER_VALIDATE_BOOL),
            'visibility' => 'public',
            'throw' => filter_var(env('FILESYSTEM_THROW', false), FILTER_VALIDATE_BOOL),
            'report' => false,
        ],

    ],

    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
