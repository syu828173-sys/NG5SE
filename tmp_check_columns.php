<?php
require_once __DIR__ . '/tools/db_loader.php';
$dbcfg = load_db_config();
$pdo = new PDO('mysql:host='.$dbcfg['host'].';dbname='.$dbcfg['db'].';charset=utf8mb4',$dbcfg['user'],$dbcfg['pass']);
$names = [
    'cf_google_search_key',
    'cf_google_analytics',
    'cf_bing_verify_key',
    'cf_naver_site_key',
    'cf_naver_analytics',
    'cf_kakao_pixel_key',
    'cf_daum_verify_key',
    'cf_sitemap_use',
    'cf_sitemap_changefreq',
    'cf_sitemap_priority',
    'cf_robots_extra',
];
foreach ($names as $name) {
    $stmt = $pdo->prepare('SELECT COLUMN_NAME,COLUMN_TYPE,IS_NULLABLE,COLUMN_DEFAULT FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=? AND TABLE_NAME=? AND COLUMN_NAME=?');
    $stmt->execute(['ore01','g5_config',$name]);
    $row = $stmt->fetch(PDO::FETCH_ASSOC);
    echo $name . ': ' . ($row ? ($row['COLUMN_TYPE'].' '.$row['IS_NULLABLE'].' DEFAULT '.var_export($row['COLUMN_DEFAULT'], true)) : 'MISSING') . PHP_EOL;
}
