<?php
/*
 * /admin/seo_form_update — SEO/AEO/GEO 설정 저장
 * 원본 config_form_update.php 패턴 100% 동일
 * - sql_query() 문자열 보간 방식 유지
 * - addslashes() / stripslashes() 패턴 동일
 */
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100600';
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Location: '.G5_ADMIN_URL, true, 302);
    exit;
}

require_once __DIR__.'/admin.lib.php';
if (function_exists('check_demo')) check_demo();
check_admin_token();

/* ── 자동 마이그레이션: 요청 시 컬럼 누락 보완 */
function seo_form_update_add_config_column_if_missing($field, $definition)
{
    global $g5;
    $exists = sql_pdo_fetch("SHOW COLUMNS FROM `{$g5['config_table']}` LIKE ?", [$field]);
    if (!$exists) {
        sql_query("ALTER TABLE `{$g5['config_table']}` ADD `$field` $definition", true);
    }
}

seo_form_update_add_config_column_if_missing('cf_seo_title', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_seo_description', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_seo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_seo_author', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_seo_canonical', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_aeo_brand', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_aeo_description', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_aeo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_aeo_schema_org', "LONGTEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_aeo_faq', "LONGTEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_aeo_howto', "LONGTEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_geo_summary', "LONGTEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_geo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_geo_entity', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_update_add_config_column_if_missing('cf_geo_llms_txt', "LONGTEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_google_search_key', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_google_analytics', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_bing_verify_key', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_naver_site_key', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_naver_analytics', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_kakao_pixel_key', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_daum_verify_key', "TEXT NOT NULL");
seo_form_update_add_config_column_if_missing('cf_sitemap_use', "TINYINT(4) NOT NULL DEFAULT 1");
seo_form_update_add_config_column_if_missing('cf_sitemap_changefreq', "VARCHAR(20) NOT NULL DEFAULT 'weekly'");
seo_form_update_add_config_column_if_missing('cf_sitemap_priority', "VARCHAR(5) NOT NULL DEFAULT '0.8'");
seo_form_update_add_config_column_if_missing('cf_robots_extra', "LONGTEXT NOT NULL");

/* ── 입력값 정제 (원본 패턴 동일) ── */

// API 키 영문/숫자/특수문자만
$api_fields = [
    'cf_google_search_key','cf_bing_verify_key','cf_naver_site_key',
    'cf_daum_verify_key','cf_naver_analytics','cf_kakao_pixel_key',
];
foreach ($api_fields as $k) {
    $_POST[$k] = preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST[$k] ?? ''));
}

// Google Analytics ID 검증
$ga = trim($_POST['cf_google_analytics'] ?? '');
if ($ga !== '') {
    $ga = strtoupper($ga);
    if (!preg_match('/^(G-[A-Z0-9]+|UA-[0-9]+-[0-9]+)$/', $ga)) {
        alert('Google Analytics ID 형식이 올바르지 않습니다.\n예: G-XXXXXXXXXX 또는 UA-123456-1', G5_ADMIN_URL.'/seo_form#anc_analytics');
    }
}
$_POST['cf_google_analytics'] = $ga;

// 텍스트 필드 XSS 정제
$text_fields = [
    'cf_seo_title','cf_seo_description','cf_seo_keywords',
    'cf_seo_author','cf_seo_canonical',
    'cf_aeo_brand','cf_aeo_description','cf_aeo_keywords',
    'cf_geo_keywords','cf_geo_entity',
];
foreach ($text_fields as $k) {
    $_POST[$k] = strip_tags(trim($_POST[$k] ?? ''));
}

// JSON 필드 정제 (trim만 처리)
$json_fields = ['cf_aeo_schema_org','cf_aeo_faq','cf_aeo_howto','cf_geo_summary','cf_geo_llms_txt','cf_robots_extra'];
foreach ($json_fields as $k) {
    $_POST[$k] = trim($_POST[$k] ?? '');
}

// Schema.org JSON 유효성 검증
if (!empty($_POST['cf_aeo_schema_org'])) {
    json_decode($_POST['cf_aeo_schema_org']);
    if (json_last_error() !== JSON_ERROR_NONE) {
        alert('Schema.org JSON 형식이 올바르지 않습니다: '.json_last_error_msg(), G5_ADMIN_URL.'/seo_form');
    }
}

// FAQ JSON 유효성 검증
if (!empty($_POST['cf_aeo_faq'])) {
    $arr = json_decode($_POST['cf_aeo_faq'], true);
    if (json_last_error() !== JSON_ERROR_NONE) {
        alert('FAQ JSON 형식이 올바르지 않습니다.', G5_ADMIN_URL.'/seo_form');
    }
}

// sitemap 설정
$changefreq_ok = ['always','hourly','daily','weekly','monthly','yearly','never'];
$cf_sitemap_changefreq = in_array($_POST['cf_sitemap_changefreq'] ?? '', $changefreq_ok)
    ? $_POST['cf_sitemap_changefreq'] : 'weekly';
$cf_sitemap_priority = number_format(max(0.0, min(1.0, (float)($_POST['cf_sitemap_priority'] ?? 0.8))), 1);
$cf_sitemap_use = isset($_POST['cf_sitemap_use']) ? 1 : 0;

/* ── DB UPDATE (PDO prepared statement) ── */
$params = [
    ':cf_seo_title'         => strip_tags($_POST['cf_seo_title'] ?? ''),
    ':cf_seo_description'   => strip_tags($_POST['cf_seo_description'] ?? ''),
    ':cf_seo_keywords'      => strip_tags($_POST['cf_seo_keywords'] ?? ''),
    ':cf_seo_author'        => strip_tags($_POST['cf_seo_author'] ?? ''),
    ':cf_seo_canonical'     => strip_tags($_POST['cf_seo_canonical'] ?? ''),
    ':cf_aeo_brand'         => strip_tags($_POST['cf_aeo_brand'] ?? ''),
    ':cf_aeo_description'   => strip_tags($_POST['cf_aeo_description'] ?? ''),
    ':cf_aeo_keywords'      => strip_tags($_POST['cf_aeo_keywords'] ?? ''),
    ':cf_aeo_schema_org'    => trim($_POST['cf_aeo_schema_org'] ?? ''),
    ':cf_aeo_faq'           => trim($_POST['cf_aeo_faq'] ?? ''),
    ':cf_aeo_howto'         => trim($_POST['cf_aeo_howto'] ?? ''),
    ':cf_geo_summary'       => trim($_POST['cf_geo_summary'] ?? ''),
    ':cf_geo_keywords'      => strip_tags($_POST['cf_geo_keywords'] ?? ''),
    ':cf_geo_entity'        => strip_tags($_POST['cf_geo_entity'] ?? ''),
    ':cf_geo_llms_txt'      => trim($_POST['cf_geo_llms_txt'] ?? ''),
    ':cf_google_search_key' => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_google_search_key'] ?? '')),
    ':cf_google_analytics'  => $_POST['cf_google_analytics'] ?? '',
    ':cf_bing_verify_key'   => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_bing_verify_key'] ?? '')),
    ':cf_naver_site_key'    => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_naver_site_key'] ?? '')),
    ':cf_naver_analytics'   => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_naver_analytics'] ?? '')),
    ':cf_kakao_pixel_key'   => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_kakao_pixel_key'] ?? '')),
    ':cf_daum_verify_key'   => preg_replace('/[^a-zA-Z0-9_\-\.=\/+]/', '', trim($_POST['cf_daum_verify_key'] ?? '')),
    ':cf_sitemap_use'       => $cf_sitemap_use,
    ':cf_sitemap_changefreq'=> $cf_sitemap_changefreq,
    ':cf_sitemap_priority'  => $cf_sitemap_priority,
    ':cf_robots_extra'      => trim($_POST['cf_robots_extra'] ?? '')
];

$sql = "UPDATE {$g5['config_table']} SET
    cf_seo_title         = :cf_seo_title,
    cf_seo_description   = :cf_seo_description,
    cf_seo_keywords      = :cf_seo_keywords,
    cf_seo_author        = :cf_seo_author,
    cf_seo_canonical     = :cf_seo_canonical,
    cf_aeo_brand         = :cf_aeo_brand,
    cf_aeo_description   = :cf_aeo_description,
    cf_aeo_keywords      = :cf_aeo_keywords,
    cf_aeo_schema_org    = :cf_aeo_schema_org,
    cf_aeo_faq           = :cf_aeo_faq,
    cf_aeo_howto         = :cf_aeo_howto,
    cf_geo_summary       = :cf_geo_summary,
    cf_geo_keywords      = :cf_geo_keywords,
    cf_geo_entity        = :cf_geo_entity,
    cf_geo_llms_txt      = :cf_geo_llms_txt,
    cf_google_search_key = :cf_google_search_key,
    cf_google_analytics  = :cf_google_analytics,
    cf_bing_verify_key   = :cf_bing_verify_key,
    cf_naver_site_key    = :cf_naver_site_key,
    cf_naver_analytics   = :cf_naver_analytics,
    cf_kakao_pixel_key   = :cf_kakao_pixel_key,
    cf_daum_verify_key   = :cf_daum_verify_key,
    cf_sitemap_use       = :cf_sitemap_use,
    cf_sitemap_changefreq= :cf_sitemap_changefreq,
    cf_sitemap_priority  = :cf_sitemap_priority,
    cf_robots_extra      = :cf_robots_extra
    WHERE cf_id = 1";

sql_pdo_query($sql, $params);

/* ── llms.txt 파일 자동 저장 ── */
if (!empty($params[':cf_geo_llms_txt'])) {
    @file_put_contents(G5_PATH.'/llms.txt', $params[':cf_geo_llms_txt']);
}

/* ── g5se hook ── */
run_event('admin_seo_form_update');

header('Location: '.G5_ADMIN_URL.'/seo_form', true, 302);
exit;
