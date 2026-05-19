<?php

declare(strict_types=1);

require_once __DIR__ . '/vendor/autoload.php';

$dsn = sprintf(
    'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
    $_ENV['DB_HOST'],
    $_ENV['DB_PORT'] ?? '3306',
    $_ENV['DB_DATABASE']
);

$pdo = new PDO($dsn, $_ENV['DB_USERNAME'], $_ENV['DB_PASSWORD'], [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
]);

$pdo->prepare('INSERT IGNORE INTO users (username, password_hash) VALUES (:username, :hash)')
    ->execute([
        'username' => 'admin',
        'hash' => password_hash('password', PASSWORD_BCRYPT),
    ]);

$pdo->prepare(
    'INSERT IGNORE INTO oauth_clients (id, name, secret, redirect_uri, is_confidential)
     VALUES (:id, :name, :secret, :redirect_uri, 1)'
)->execute([
    'id' => 'currency-client',
    'name' => 'Currency Service Client',
    'secret' => 'currency-secret',
    'redirect_uri' => '',
]);

echo "Seed completed.\n";
echo "User:   admin / password\n";
echo "Client: currency-client / currency-secret\n";
