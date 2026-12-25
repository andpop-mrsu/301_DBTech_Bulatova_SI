<?php
// Подключение к базе данных SQLite через PDO
$dbPath = __DIR__ . '/../data/db.sqlite';

try {
    $pdo = new PDO('sqlite:' . $dbPath);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $pdo->exec('PRAGMA foreign_keys = ON;');
} catch (PDOException $e) {
    die('Ошибка подключения к базе данных: ' . $e->getMessage());
}