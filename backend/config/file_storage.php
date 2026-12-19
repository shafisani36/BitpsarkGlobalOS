<?php

declare(strict_types=1);

return [
    /*
    |--------------------------------------------------------------------------
    | Storage Driver & Disk
    |--------------------------------------------------------------------------
    | Local development uses private filesystem or S3-compatible SeaweedFS
    | (service `minio` at http://minio:9000). Production uses AWS S3.
    */
    'driver' => env('FILE_STORAGE_DRIVER', 'local'),
    'disk' => env('FILE_STORAGE_DISK', 'local'),
    'quarantine_prefix' => env('FILE_STORAGE_QUARANTINE_PREFIX', 'quarantine-files'),
    'private_prefix' => env('FILE_STORAGE_PRIVATE_PREFIX', 'private-files'),

    /*
    |--------------------------------------------------------------------------
    | Key Management Service (KMS)
    |--------------------------------------------------------------------------
    | Allowed providers:
    | - local_development: Local AES-256-GCM master key wrapping (NEVER allowed in production)
    | - aws_kms: AWS KMS envelope encryption (required in production)
    */
    'kms' => [
        'provider' => env('FILE_KMS_PROVIDER', 'local_development'),
        'key_id' => env('FILE_KMS_KEY_ID', 'alias/bitspark-dev-files'),
        'region' => env('AWS_DEFAULT_REGION', 'us-east-1'),
        'local_master_key' => env('FILE_LOCAL_MASTER_KEY', ''),
    ],

    /*
    |--------------------------------------------------------------------------
    | Malware Scanner
    |--------------------------------------------------------------------------
    | Allowed scanners:
    | - basic_signature: Built-in magic-byte / dangerous signature scanner
    | - clamav: ClamAV daemon scanner (tcp/socket)
    */
    'scanner' => [
        'driver' => env('FILE_SCANNER_DRIVER', 'basic_signature'),
        'fail_closed' => true,
        'clamav_host' => env('CLAMAV_HOST', 'clamav'),
        'clamav_port' => (int) env('CLAMAV_PORT', 3310),
    ],

    /*
    |--------------------------------------------------------------------------
    | Upload & Quota Guardrails
    |--------------------------------------------------------------------------
    */
    'upload' => [
        'max_file_size_bytes' => (int) env('FILE_MAX_SIZE_BYTES', 52_428_800), // 50 MB
        'session_ttl_minutes' => (int) env('FILE_UPLOAD_SESSION_TTL', 15),
        'default_org_storage_quota_bytes' => (int) env('FILE_DEFAULT_ORG_QUOTA_BYTES', 5_368_709_120), // 5 GB
        'allowed_mime_types' => [
            'application/pdf',
            'image/png',
            'image/jpeg',
            'image/webp',
            'text/plain',
            'text/csv',
            'application/json',
            'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
        ],
        'blocked_extensions' => [
            'php', 'phtml', 'phar', 'exe', 'dll', 'bat', 'cmd', 'sh', 'bash', 'ps1',
            'js', 'mjs', 'cjs', 'vbs', 'jar', 'jsp', 'asp', 'aspx', 'cgi', 'svg', 'html', 'htm',
        ],
    ],

    /*
    |--------------------------------------------------------------------------
    | External Sharing & Retention
    |--------------------------------------------------------------------------
    */
    'sharing' => [
        'max_ttl_hours' => (int) env('FILE_SHARE_MAX_TTL_HOURS', 168), // 7 days
        'allow_confidential_external_share' => false,
        'allow_restricted_external_share' => false,
    ],
];
