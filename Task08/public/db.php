<?php
$dataDir = __DIR__ . '/../data';
if (!is_dir($dataDir)) {
    mkdir($dataDir, 0777, true);
}

$dbFile = $dataDir . '/cto.db';
$sqlFile = $dataDir . '/db_init.sql';

$pdo = new PDO('sqlite:' . $dbFile);
$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
$pdo->exec("PRAGMA foreign_keys = ON;");

$tableCheck = $pdo->query("SELECT name FROM sqlite_master WHERE type='table' AND name='masters'")->fetch();
if (!$tableCheck && file_exists($sqlFile)) {
    $pdo->exec(file_get_contents($sqlFile));
}
