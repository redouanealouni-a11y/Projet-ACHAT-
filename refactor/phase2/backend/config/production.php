<?php

declare(strict_types=1);

/**
 * Configuration de Production pour YAMO Backend
 * Variables d'environnement et optimisations
 */

return [
    // === APPLICATION ===
    'app' => [
        'name' => 'YAMO Backend',
        'version' => '2.0.0',
        'env' => $_ENV['APP_ENV'] ?? 'production',
        'debug' => filter_var($_ENV['APP_DEBUG'] ?? false, FILTER_VALIDATE_BOOLEAN),
        'url' => $_ENV['APP_URL'] ?? 'https://api.yamo.com',
        'timezone' => 'Europe/Paris',
        'locale' => 'fr_FR',
    ],

    // === DATABASE ===
    'database' => [
        'driver' => 'pdo',
        'host' => $_ENV['DB_HOST'] ?? 'localhost',
        'port' => $_ENV['DB_PORT'] ?? '5432',
        'database' => $_ENV['DB_NAME'] ?? 'yamo',
        'username' => $_ENV['DB_USER'] ?? '',
        'password' => $_ENV['DB_PASSWORD'] ?? '',
        'charset' => 'utf8mb4',
        'options' => [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
            PDO::MYSQL_ATTR_INIT_COMMAND => "SET NAMES utf8mb4"
        ],
        'pool' => [
            'min_connections' => 5,
            'max_connections' => 20,
            'connection_timeout' => 30,
            'idle_timeout' => 600,
        ]
    ],

    // === LOGGING ===
    'logging' => [
        'level' => $_ENV['LOG_LEVEL'] ?? 'info',
        'handler' => 'file', // file, database, elasticsearch
        'channels' => [
            'api' => [
                'path' => 'logs/api.log',
                'max_files' => 30,
                'max_size' => '100MB'
            ],
            'errors' => [
                'path' => 'logs/errors.log',
                'max_files' => 90,
                'max_size' => '50MB'
            ],
            'business' => [
                'path' => 'logs/business.log',
                'max_files' => 60,
                'max_size' => '75MB'
            ],
            'performance' => [
                'path' => 'logs/performance.log',
                'max_files' => 14,
                'max_size' => '25MB'
            ]
        ]
    ],

    // === SECURITY ===
    'security' => [
        'cors' => [
            'allowed_origins' => $_ENV['CORS_ORIGINS'] ? explode(',', $_ENV['CORS_ORIGINS']) : ['https://yamo.com'],
            'allowed_methods' => ['GET', 'POST', 'PUT', 'DELETE', 'PATCH', 'OPTIONS'],
            'allowed_headers' => ['Content-Type', 'Authorization', 'X-Requested-With', 'X-API-Key'],
            'expose_headers' => ['X-Total-Count', 'X-Page-Count', 'X-Rate-Limit-Remaining'],
            'max_age' => 86400,
            'credentials' => true
        ],
        'rate_limiting' => [
            'enabled' => true,
            'requests_per_minute' => $_ENV['RATE_LIMIT_PER_MINUTE'] ?? 100,
            'requests_per_hour' => $_ENV['RATE_LIMIT_PER_HOUR'] ?? 1000,
            'requests_per_day' => $_ENV['RATE_LIMIT_PER_DAY'] ?? 10000,
        ],
        'authentication' => [
            'enabled' => true,
            'type' => 'jwt', // jwt, oauth2, api_key
            'token_expiry' => 3600, // 1 hour
            'refresh_token_expiry' => 2592000, // 30 days
        ]
    ],

    // === CACHE ===
    'cache' => [
        'enabled' => true,
        'driver' => 'redis', // redis, memcached, file
        'redis' => [
            'host' => $_ENV['REDIS_HOST'] ?? 'localhost',
            'port' => $_ENV['REDIS_PORT'] ?? 6379,
            'password' => $_ENV['REDIS_PASSWORD'] ?? '',
            'database' => 0,
            'ttl' => [
                'account_balance' => 300,    // 5 minutes
                'transaction_list' => 60,   // 1 minute
                'thirdparty_data' => 600,   // 10 minutes
                'user_session' => 3600,     // 1 hour
            ]
        ],
        'prefix' => 'yamo:cache:',
    ],

    // === PERFORMANCE ===
    'performance' => [
        'enable_profiling' => $_ENV['ENABLE_PROFILING'] ?? false,
        'query_cache' => [
            'enabled' => true,
            'ttl' => 300, // 5 minutes
            'max_size' => '128MB'
        ],
        'response_cache' => [
            'enabled' => true,
            'ttl' => 30, // 30 seconds
            'max_size' => '64MB'
        ],
        'pagination' => [
            'default_limit' => 25,
            'max_limit' => 100,
        ]
    ],

    // === MONITORING ===
    'monitoring' => [
        'health_check' => [
            'enabled' => true,
            'endpoint' => '/health',
            'checks' => [
                'database' => true,
                'cache' => true,
                'disk_space' => true,
                'memory_usage' => true
            ]
        ],
        'metrics' => [
            'enabled' => true,
            'endpoint' => '/metrics',
            'storage' => 'prometheus' // prometheus, influxdb
        ],
        'alerting' => [
            'enabled' => true,
            'channels' => [
                'email' => [
                    'enabled' => true,
                    'recipients' => $_ENV['ALERT_EMAILS'] ? explode(',', $_ENV['ALERT_EMAILS']) : [],
                ],
                'slack' => [
                    'enabled' => false,
                    'webhook' => $_ENV['SLACK_WEBHOOK'] ?? '',
                ]
            ]
        ]
    ],

    // === QUEUE ===
    'queue' => [
        'enabled' => $_ENV['QUEUE_ENABLED'] ?? true,
        'driver' => 'redis', // redis, database
        'default_queue' => 'default',
        'jobs' => [
            'transaction_processor' => [
                'queue' => 'transactions',
                'attempts' => 3,
                'timeout' => 300,
            ],
            'balance_calculator' => [
                'queue' => 'calculations',
                'attempts' => 2,
                'timeout' => 120,
            ],
            'report_generator' => [
                'queue' => 'reports',
                'attempts' => 1,
                'timeout' => 1800,
            ]
        ]
    ],

    // === FEATURES FLAGS ===
    'features' => [
        'enable_event_sourcing' => $_ENV['ENABLE_EVENT_SOURCING'] ?? false,
        'enable_api_versioning' => $_ENV['ENABLE_API_VERSIONING'] ?? true,
        'enable_graphql' => $_ENV['ENABLE_GRAPHQL'] ?? false,
        'enable_webhooks' => $_ENV['ENABLE_WEBHOOKS'] ?? true,
        'maintenance_mode' => $_ENV['MAINTENANCE_MODE'] ?? false,
    ],

    // === COMPLIANCE ===
    'compliance' => [
        'gdpr' => [
            'enabled' => true,
            'data_retention_days' => 2555, // 7 years
            'right_to_be_forgotten' => true,
        ],
        'audit_logging' => [
            'enabled' => true,
            'retention_days' => 2555, // 7 years
            'events' => [
                'user_login' => true,
                'data_access' => true,
                'data_modification' => true,
                'transaction_creation' => true,
                'account_transfers' => true,
            ]
        ]
    ],

    // === BACKUP ===
    'backup' => [
        'enabled' => true,
        'schedule' => '0 2 * * *', // Daily at 2 AM
        'retention_days' => 90,
        'storage' => 's3', // local, s3, gcs
        's3' => [
            'bucket' => $_ENV['BACKUP_S3_BUCKET'] ?? '',
            'region' => $_ENV['BACKUP_S3_REGION'] ?? 'eu-west-1',
            'path' => 'yamo/backups/',
        ]
    ],

    // === NOTIFICATIONS ===
    'notifications' => [
        'email' => [
            'smtp' => [
                'host' => $_ENV['SMTP_HOST'] ?? 'localhost',
                'port' => $_ENV['SMTP_PORT'] ?? 587,
                'username' => $_ENV['SMTP_USERNAME'] ?? '',
                'password' => $_ENV['SMTP_PASSWORD'] ?? '',
                'encryption' => 'tls',
                'from_address' => $_ENV['EMAIL_FROM'] ?? 'noreply@yamo.com',
                'from_name' => 'YAMO System',
            ]
        ],
        'sms' => [
            'enabled' => $_ENV['SMS_ENABLED'] ?? false,
            'provider' => $_ENV['SMS_PROVIDER'] ?? 'twilio',
            'api_key' => $_ENV['SMS_API_KEY'] ?? '',
        ]
    ]
];