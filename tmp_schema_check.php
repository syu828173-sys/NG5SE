<?php
$host = 'localhost'; $db='ore01'; $user='root'; $pass='mysql';
require_once __DIR__ . '/tools/db_loader.php';
$dbcfg = load_db_config();
$pdo = new PDO('mysql:host='.$dbcfg['host'].';dbname='.$dbcfg['db'].';charset=utf8mb4',$dbcfg['user'],$dbcfg['pass']);
$sql = "SELECT COLUMN_NAME, COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA='ore01' AND TABLE_NAME='g5_config' AND (COLUMN_NAME LIKE 'cf_%seo%' OR COLUMN_NAME LIKE 'cf_%aeo%' OR COLUMN_NAME LIKE 'cf_%geo%' OR COLUMN_NAME LIKE 'cf_%google%' OR COLUMN_NAME LIKE 'cf_%sitemap%') ORDER BY COLUMN_NAME";
$stmt = $pdo->query($sql);
foreach ($stmt as $row) {
    echo $row['COLUMN_NAME'] . ' | ' . $row['COLUMN_TYPE'] . PHP_EOL;
}
