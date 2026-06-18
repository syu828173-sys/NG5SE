<?php
/**
 * PayPal / PayPay 결제 Extension
 * app/extend/paypal_paypay.extend.php
 *
 * common.php가 app/extend/*.php를 자동 로드 — 코어 파일 수정 없이 훅 등록
 *
 * 담당:
 *   1. DB 컬럼 자동 추가 (최초 1회)
 *   2. plugin lib 로드
 *   3. configformupdate 저장 훅
 *   4. admin 메뉴 훅
 *   5. boxcart 버튼 함수 정의
 */
if (!defined('_GNUBOARD_')) exit;
if (!defined('G5_USE_SHOP') || !G5_USE_SHOP) return;
if (!isset($g5) || !isset($default)) return;

// ── plugin lib 로드 ──────────────────────────────────────
foreach ([
    G5_PLUGIN_PATH . '/paypal/paypal.lib.php',
    G5_PLUGIN_PATH . '/paypay/paypay.lib.php',
    G5_LIB_PATH    . '/pp_security.lib.php',
] as $_f) {
    if (file_exists($_f)) include_once($_f);
}
unset($_f);

// ── DB 컬럼 자동 추가 ────────────────────────────────────
if (!isset($default['de_paypal_use'])) {
    sql_query("ALTER TABLE `{$g5['g5_shop_default_table']}`
        ADD COLUMN `de_paypal_use`       tinyint(1)   NOT NULL DEFAULT 0,
        ADD COLUMN `de_paypal_mode`      varchar(10)  NOT NULL DEFAULT 'sandbox',
        ADD COLUMN `de_paypal_client_id` varchar(255) NOT NULL DEFAULT '',
        ADD COLUMN `de_paypal_secret`    varchar(255) NOT NULL DEFAULT ''", true);
    $default['de_paypal_use']       = 0;
    $default['de_paypal_mode']      = 'sandbox';
    $default['de_paypal_client_id'] = '';
    $default['de_paypal_secret']    = '';
}
if (!isset($default['de_paypay_use'])) {
    sql_query("ALTER TABLE `{$g5['g5_shop_default_table']}`
        ADD COLUMN `de_paypay_use`         tinyint(1)   NOT NULL DEFAULT 0,
        ADD COLUMN `de_paypay_mode`        varchar(20)  NOT NULL DEFAULT 'staging',
        ADD COLUMN `de_paypay_api_key`     varchar(255) NOT NULL DEFAULT '',
        ADD COLUMN `de_paypay_api_secret`  varchar(255) NOT NULL DEFAULT '',
        ADD COLUMN `de_paypay_merchant_id` varchar(100) NOT NULL DEFAULT ''", true);
    $default['de_paypay_use']         = 0;
    $default['de_paypay_mode']        = 'staging';
    $default['de_paypay_api_key']     = '';
    $default['de_paypay_api_secret']  = '';
    $default['de_paypay_merchant_id'] = '';
}

// ── configformupdate 저장 훅 ─────────────────────────────
add_event('shop_admin_configformupdate', 'paypal_paypay_config_save', 10);

function paypal_paypay_config_save(): void
{
    global $g5;

    $de_paypal_use       = isset($_POST['de_paypal_use']) ? (int)$_POST['de_paypal_use'] : 0;
    $de_paypal_mode      = in_array($_POST['de_paypal_mode'] ?? '', ['sandbox','live'], true)
                           ? $_POST['de_paypal_mode'] : 'sandbox';
    $de_paypal_client_id = sql_real_escape_string(trim($_POST['de_paypal_client_id'] ?? ''));
    $de_paypal_secret    = sql_real_escape_string(trim($_POST['de_paypal_secret']    ?? ''));

    $de_paypay_use         = isset($_POST['de_paypay_use']) ? (int)$_POST['de_paypay_use'] : 0;
    $de_paypay_mode        = in_array($_POST['de_paypay_mode'] ?? '', ['staging','production'], true)
                             ? $_POST['de_paypay_mode'] : 'staging';
    $de_paypay_api_key     = sql_real_escape_string(trim($_POST['de_paypay_api_key']     ?? ''));
    $de_paypay_api_secret  = sql_real_escape_string(trim($_POST['de_paypay_api_secret']  ?? ''));
    $de_paypay_merchant_id = sql_real_escape_string(trim($_POST['de_paypay_merchant_id'] ?? ''));

    sql_query("UPDATE `{$g5['g5_shop_default_table']}` SET
        de_paypal_use         = '{$de_paypal_use}',
        de_paypal_mode        = '{$de_paypal_mode}',
        de_paypal_client_id   = '{$de_paypal_client_id}',
        de_paypal_secret      = '{$de_paypal_secret}',
        de_paypay_use         = '{$de_paypay_use}',
        de_paypay_mode        = '{$de_paypay_mode}',
        de_paypay_api_key     = '{$de_paypay_api_key}',
        de_paypay_api_secret  = '{$de_paypay_api_secret}',
        de_paypay_merchant_id = '{$de_paypay_merchant_id}'");
}

// ── 관리자 메뉴 훅 ───────────────────────────────────────
add_replace('admin_menu', 'paypal_paypay_inject_admin_menu', 20, 1);

function paypal_paypay_inject_admin_menu(array $menu): array
{
    $new_item = [
        'key'   => 'pp_incomplete',
        'code'  => '400415',
        'label' => 'PayPal/PayPay 미완료',
        'url'   => '/admin/shop_admin/pp_incompletelist',
        'level' => '',
        'icon'  => '',
    ];
    foreach ($menu as &$group) {
        if (($group['group'] ?? '') !== '쇼핑몰') continue;
        $items   = &$group['items'];
        $ins_idx = null;
        foreach ($items as $idx => $item) {
            if (($item['code'] ?? '') === '400410') { $ins_idx = $idx + 1; break; }
        }
        if ($ins_idx !== null) array_splice($items, $ins_idx, 0, [$new_item]);
        else $items[] = $new_item;
        break;
    }
    unset($group);
    return $menu;
}

// ── boxcart 버튼 출력 함수 ───────────────────────────────
function paypal_paypay_boxcart_buttons(int $cart_count, string $write_token): void
{
    $f = G5_PLUGIN_PATH . '/paypal_paypay/boxcart_buttons.php';
    if (file_exists($f)) include($f);
}
