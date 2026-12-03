<?php
declare(strict_types=1);

$databaseHost = 'localhost';
$databaseName = 'srv125880_Z10';
$databaseUser = 'srv125880_Z10';
$databasePassword = 'MdgizqDBxkO8';

try {
    $pdo = new PDO(
        "mysql:host={$databaseHost};dbname={$databaseName};charset=utf8mb4",
        $databaseUser,
        $databasePassword,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
} catch (PDOException $exception) {
    error_log('Z10 database connection error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Nie można połączyć się z bazą danych. Sprawdź konfigurację serwera.');
}
