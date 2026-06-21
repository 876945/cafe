<?php
/**
 * Database connection
 * Update these 4 lines with your own MySQL credentials.
 */
$DB_HOST = 'sql207.infinityfree.com';
$DB_NAME = 'if0_41926541_cafe_db';
$DB_USER = 'if0_41926541';
$DB_PASS = 'saugat12343';

try {
    $pdo = new PDO(
        "mysql:host={$DB_HOST};dbname={$DB_NAME};charset=utf8mb4",
        $DB_USER,
        $DB_PASS,
        [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,
        ]
    );
} catch (PDOException $e) {
    die('Database connection failed: ' . $e->getMessage());
}
