<?php

use Illuminate\Support\Str;
use Pdo\Mysql as PdoMysql;

return [

    'default' => env('DB_CONNECTION', 'mysql'),

    'connections' => [

        'sqlite' => [
            'driver' => 'sqlite',
            'url' => env('DB_URL'),
            'database' => env('DB_DATABASE', database_path('database.sqlite')),
            'prefix' => '',
            'foreign_key_constraints' => env('DB_FOREIGN_KEYS', true),
        ],

        // STRATO Shared Webspace: MySQL/MariaDB ueber PDO (siehe
        // PROJECT_SPEC.md Abschnitt 13, O01). Test- und Produktiv-DB
        // strikt getrennt.
        'mysql' => [
            'driver' => 'mysql',
            'url' => env('DB_URL'),
            'host' => env('DB_HOST', '127.0.0.1'),
            'port' => env('DB_PORT', '3306'),
            'database' => env('DB_DATABASE', 'methodenmatrix'),
            'username' => env('DB_USERNAME', 'root'),
            'password' => env('DB_PASSWORD', ''),
            'unix_socket' => env('DB_SOCKET', ''),
            'charset' => env('DB_CHARSET', 'utf8mb4'),
            'collation' => env('DB_COLLATION', 'utf8mb4_unicode_ci'),
            'prefix' => '',
            'prefix_indexes' => true,
            'strict' => true,
            'engine' => 'InnoDB',
            // Ab PHP 8.4 gibt es die treiberspezifische Klasse Pdo\Mysql mit
            // eigenen Konstanten; die generische PDO::MYSQL_ATTR_SSL_CA ist
            // seit PHP 8.5 deprecated. Da composer.json weiterhin PHP ^8.2
            // unterstuetzt, waehlen wir die Konstante je nach verfuegbarer
            // Klasse, um auf 8.2/8.3 funktionsfaehig und auf 8.4+ ohne
            // Deprecation-Hinweis zu bleiben.
            'options' => extension_loaded('pdo_mysql') ? array_filter([
                (class_exists(PdoMysql::class) ? PdoMysql::ATTR_SSL_CA : PDO::MYSQL_ATTR_SSL_CA) => env('MYSQL_ATTR_SSL_CA'),
            ]) : [],
        ],

    ],

    'migrations' => [
        'table' => 'migrations',
        'update_date_on_publish' => true,
    ],

    'redis' => [
        'client' => env('REDIS_CLIENT', 'phpredis'),
        'options' => [
            'cluster' => env('REDIS_CLUSTER', 'redis'),
            'prefix' => env('REDIS_PREFIX', Str::slug(env('APP_NAME', 'methodenmatrix'), '_').'_database_'),
        ],
        'default' => [
            'url' => env('REDIS_URL'),
            'host' => env('REDIS_HOST', '127.0.0.1'),
            'username' => env('REDIS_USERNAME'),
            'password' => env('REDIS_PASSWORD'),
            'port' => env('REDIS_PORT', '6379'),
            'database' => env('REDIS_DB', '0'),
        ],
    ],

];
