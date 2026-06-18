<?php
/**
 * Stripe 결제 Extension
 * app/extend/stripe.extend.php
 *
 * common.php가 app/extend/*.php를 자동 로드 — 코어 파일 수정 없이 훅 등록
 */
if (!defined('_GNUBOARD_')) exit;
if (!defined('G5_USE_SHOP') || !G5_USE_SHOP) return;
if (!isset($g5) || !isset($default)) return;

foreach ([
    G5_PLUGIN_PATH . '/stripe/stripe.lib.php',
] as $_f) {
    if (file_exists($_f)) include_once($_f);
}
unset($_f);

if (!isset($default['de_stripe_use'])) {
    sql_query("ALTER TABLE `{$g5['g5_shop_default_table']}`
        ADD COLUMN `de_stripe_use`             tinyint(1)   NOT NULL DEFAULT 0,
        ADD COLUMN `de_stripe_mode`            varchar(10)  NOT NULL DEFAULT 'test',
        ADD COLUMN `de_stripe_publishable_key` varchar(255) NOT NULL DEFAULT '',
        ADD COLUMN `de_stripe_secret_key`      varchar(255) NOT NULL DEFAULT '',
        ADD COLUMN `de_stripe_webhook_secret`  varchar(255) NOT NULL DEFAULT ''", true);
    $default['de_stripe_use']             = 0;
    $default['de_stripe_mode']            = 'test';
    $default['de_stripe_publishable_key'] = '';
    $default['de_stripe_secret_key']      = '';
    $default['de_stripe_webhook_secret']  = '';
}

add_event('shop_admin_configformupdate', 'stripe_config_save', 10);

function stripe_config_save(): void
{
    global $g5;

    $de_stripe_use            = isset($_POST['de_stripe_use']) ? (int)$_POST['de_stripe_use'] : 0;
    $de_stripe_mode           = in_array($_POST['de_stripe_mode'] ?? '', ['test', 'live'], true)
                               ? $_POST['de_stripe_mode'] : 'test';
    $de_stripe_publishable_key = sql_real_escape_string(trim($_POST['de_stripe_publishable_key'] ?? ''));
    $de_stripe_secret_key     = sql_real_escape_string(trim($_POST['de_stripe_secret_key'] ?? ''));
    $de_stripe_webhook_secret = sql_real_escape_string(trim($_POST['de_stripe_webhook_secret'] ?? ''));

    sql_query("UPDATE `{$g5['g5_shop_default_table']}` SET
        de_stripe_use            = '{$de_stripe_use}',
        de_stripe_mode           = '{$de_stripe_mode}',
        de_stripe_publishable_key = '{$de_stripe_publishable_key}',
        de_stripe_secret_key     = '{$de_stripe_secret_key}',
        de_stripe_webhook_secret = '{$de_stripe_webhook_secret}'");
}

function stripe_boxcart_buttons(int $cart_count, string $write_token): void
{
    $f = G5_PLUGIN_PATH . '/stripe/boxcart_btn.php';
    if (file_exists($f)) include($f);
}
