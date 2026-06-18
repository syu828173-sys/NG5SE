<?php
/**
 * PayPal + PayPay 관리자 설정 — 두 플러그인 include
 * app/plugin/paypal_paypay/admin_config_form.php
 * (configform.php의 기존 include 경로 유지)
 */
if (!defined('_GNUBOARD_')) exit;

foreach ([
    G5_PLUGIN_PATH . '/paypal/admin_config.php',
    G5_PLUGIN_PATH . '/paypay/admin_config.php',
] as $_cfg) {
    if (file_exists($_cfg)) include_once($_cfg);
}
