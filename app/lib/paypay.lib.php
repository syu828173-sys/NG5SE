<?php
/**
 * PayPay lib 호환 래퍼 — app/lib/paypay.lib.php
 * 실제 구현: app/plugin/paypay/paypay.lib.php
 */
if (!defined('_GNUBOARD_')) exit;
if (defined('G5_PLUGIN_PATH')) {
    $_f = G5_PLUGIN_PATH . '/paypay/paypay.lib.php';
    if (file_exists($_f)) { include_once($_f); unset($_f); }
}
