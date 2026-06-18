<?php
/** PayPay boxcart 버튼 — app/plugin/paypay/boxcart_btn.php */
if (!defined('_GNUBOARD_')) exit;
global $default;
if (empty($default['de_paypay_use']) || empty($default['de_paypay_api_key']) || empty($default['de_paypay_api_secret'])) return;
if (!$cart_count) return;
?>
<button type="button" class="pp-ext-btn pp-paypay-boxcart"
        onclick="ppBoxcartPay('paypay')"
        style="width:100%;padding:9px 0;background:#ff0033;color:#fff;
               border:none;border-radius:4px;font-size:13px;cursor:pointer;
               display:flex;align-items:center;justify-content:center;gap:7px;">
    <svg width="20" height="20" viewBox="0 0 40 40" aria-hidden="true">
        <rect width="40" height="40" rx="6" fill="white"/>
        <text x="20" y="29" text-anchor="middle" font-size="26" font-weight="900"
              fill="#ff0033" font-family="Arial,sans-serif">P</text>
    </svg>
    PayPayで支払う
</button>
