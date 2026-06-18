<?php
try {
    require_once __DIR__ . '/db_loader.php';
    $dbcfg = load_db_config();
    $dsn = "mysql:host={$dbcfg['host']};dbname={$dbcfg['db']};charset=utf8mb4";
    $pdo = new PDO($dsn, $dbcfg['user'], $dbcfg['pass'],[PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
    $stmt = $pdo->prepare("SELECT COLUMN_NAME, COLUMN_TYPE, IS_NULLABLE, COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='ore01' AND TABLE_NAME='g5_shop_order'");
    $stmt->execute();
    $rows = $stmt->fetchAll();
    foreach ($rows as $r) {
        echo sprintf("%s | %s | nullable=%s | default=%s\n", $r['COLUMN_NAME'], $r['COLUMN_TYPE'], $r['IS_NULLABLE'], $r['COLUMN_DEFAULT']);
    }
} catch (Exception $e) { echo 'ERR: '.$e->getMessage()."\n"; }
