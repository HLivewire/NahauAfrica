<?php

$cloudBucketAttached = (bool) env('AWS_BUCKET') && (bool) env('AWS_ACCESS_KEY_ID');

$cloudS3Disk = [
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
];

// Support Laravel Cloud's multi-disk JSON injection (LARAVEL_CLOUD_DISK_CONFIG) if present
$cloudExtraDisks = [];
if (is_string($rawCloudDisks = env('LARAVEL_CLOUD_DISK_CONFIG')) && trim($rawCloudDisks) !== '') {
    $decoded = json_decode($rawCloudDisks, true);
    if (is_array($decoded)) {
        $entries = isset($decoded['disks']) && is_array($decoded['disks']) ? $decoded['disks'] : $decoded;
        foreach ($entries as $diskName => $diskCfg) {
            if (is_array($diskCfg) && ! empty($diskCfg['bucket'])) {
                $name = is_string($diskName) ? $diskName : ($diskCfg['disk'] ?? 's3');
                $cloudExtraDisks[$name] = [
                    'driver' => 's3',
                    'key' => $diskCfg['access_key_id'] ?? $diskCfg['key'] ?? env('AWS_ACCESS_KEY_ID'),
                    'secret' => $diskCfg['access_key_secret'] ?? $diskCfg['secret'] ?? env('AWS_SECRET_ACCESS_KEY'),
                    'region' => $diskCfg['default_region'] ?? $diskCfg['region'] ?? 'auto',
                    'bucket' => $diskCfg['bucket'],
                    'url' => $diskCfg['url'] ?? env('AWS_URL'),
                    'endpoint' => $diskCfg['endpoint'] ?? env('AWS_ENDPOINT'),
                    'use_path_style_endpoint' => (bool) ($diskCfg['use_path_style_endpoint'] ?? false),
                    'visibility' => 'public',
                    'throw' => filter_var(env('FILESYSTEM_THROW', false), FILTER_VALIDATE_BOOL),
                    'report' => false,
                ];
                $cloudBucketAttached = true;
            }
        }
    }
}

$defaultDisk = env('FILESYSTEM_DISK', $cloudBucketAttached ? 's3' : 'local');

// Auto-select cloud bucket for media whenever Laravel Cloud attaches an object storage bucket
// (works whether the bucket is connected as "s3" or "public" in Laravel Cloud!).
$resolvedMediaDisk = env('MEDIA_DISK');
if (! $resolvedMediaDisk) {
    if ($cloudBucketAttached) {
        $resolvedMediaDisk = isset($cloudExtraDisks[$defaultDisk]) ? $defaultDisk : 's3';
    } else {
        $resolvedMediaDisk = 'media';
    }
}

$disks = [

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

    // If Laravel Cloud attached the bucket with Disk name = "public", route "public" directly to R2/S3!
    'public' => ($defaultDisk === 'public' && $cloudBucketAttached)
        ? $cloudS3Disk
        : [
            'driver' => 'local',
            'root' => storage_path('app/public'),
            'url' => rtrim((string) env('APP_URL', 'http://localhost'), '/') . '/storage',
            'visibility' => 'public',
            'throw' => false,
            'report' => false,
        ],

    's3' => $cloudS3Disk,

];

foreach ($cloudExtraDisks as $name => $cfg) {
    $disks[$name] = $cfg;
}

return [

    /*
    |--------------------------------------------------------------------------
    | Default Filesystem Disk
    |--------------------------------------------------------------------------
    */
    'default' => $defaultDisk,

    /*
    |--------------------------------------------------------------------------
    | Media Disk (story covers, chapter images, author/team photos, chapter audio)
    |--------------------------------------------------------------------------
    | Local development uses "media" (public/uploads/...).
    | On Laravel Cloud with an Object Storage bucket attached, this automatically
    | switches to the S3/R2 bucket disk (or you may set MEDIA_DISK=s3 / public).
    */
    'media_disk' => $resolvedMediaDisk,

    'disks' => $disks,

    /*
    |--------------------------------------------------------------------------
    | Symbolic Links
    |--------------------------------------------------------------------------
    */
    'links' => [
        public_path('storage') => storage_path('app/public'),
    ],

];
