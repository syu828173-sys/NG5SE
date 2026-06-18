<?php

define('_GNUBOARD_', true);
$_SERVER['SCRIPT_FILENAME'] = __FILE__;
$_SERVER['SCRIPT_NAME'] = '/debug.php';
$_SERVER['REQUEST_URI'] = '/debug.php';
$_SERVER['HTTP_HOST'] = 'localhost';
$_SERVER['SERVER_NAME'] = 'localhost';
$_SERVER['SERVER_PORT'] = '80';
$_SERVER['REMOTE_ADDR'] = '127.0.0.1';
require __DIR__ . '/app/admin/_common.php';

function test_helper($field, $definition) {
    global $g5;
    $exists = sql_pdo_fetch("SHOW COLUMNS FROM `{$g5['config_table']}` LIKE ?", [$field]);
    var_dump($field, $exists);
    if (!$exists) {
        $res = sql_query("ALTER TABLE `{$g5['config_table']}` ADD `$field` $definition", true);
        var_dump($res);
    }
}

$fields = [
    'cf_google_analytics' => "TEXT NOT NULL",
    'cf_google_search_key' => "TEXT NOT NULL",
    'cf_bing_verify_key' => "TEXT NOT NULL",
    'cf_naver_site_key' => "TEXT NOT NULL",
    'cf_naver_analytics' => "TEXT NOT NULL",
    'cf_kakao_pixel_key' => "TEXT NOT NULL",
    'cf_daum_verify_key' => "TEXT NOT NULL",
    'cf_sitemap_use' => "TINYINT(4) NOT NULL DEFAULT 1",
    'cf_sitemap_changefreq' => "VARCHAR(20) NOT NULL DEFAULT 'weekly'",
    'cf_sitemap_priority' => "VARCHAR(5) NOT NULL DEFAULT '0.8'",
    'cf_robots_extra' => "LONGTEXT NOT NULL",
];

foreach ($fields as $field => $definition) {
    test_helper($field, $definition);
}
