<?php
declare(strict_types=1);

function app_config(): array {
    static $config;
    if ($config === null) {
        $path = __DIR__ . '/../config.php';
        if (!is_file($path)) {
            http_response_code(503);
            exit('Database configuration is missing. Copy config.sample.php to config.php.');
        }
        $config = require $path;
    }
    return $config;
}

function db(): PDO {
    static $connection;
    if ($connection === null) {
        $config = app_config();
        $dsn = 'mysql:host=' . $config['host'] . ';port=' . $config['port']
            . ';dbname=' . $config['database'] . ';charset=utf8mb4';
        try {
            $connection = new PDO($dsn, $config['username'], $config['password'], [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ]);
        } catch (PDOException $e) {
            error_log('Database connection failed: ' . $e->getMessage());
            http_response_code(503);
            exit('Unable to connect to the database.');
        }
    }
    return $connection;
}

// Shared connection for pages written by other group members.
$pdo = db();
