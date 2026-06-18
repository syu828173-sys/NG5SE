<?php
/** PayPay orderform 버튼 — app/plugin/paypay/orderform_btn.php */
if (!defined('_GNUBOARD_')) exit;
if (empty($default['de_paypay_use']) || empty($default['de_paypay_api_key']) || empty($default['de_paypay_api_secret'])) return;
?>
<div style="margin-top:8px;">
    <button type="button" class="pp-of-btn pp-paypay-of"
            onclick="ppSubmitOrderform('paypay')"
            style="width:100%;padding:13px 0;background:#ff0033;color:#fff;border:none;
                   border-radius:5px;font-size:15px;cursor:pointer;
                   display:flex;align-items:center;justify-content:center;gap:9px;">
        <svg width="22" height="22" viewBox="0 0 40 40" aria-hidden="true">
            <rect width="40" height="40" rx="6" fill="white"/>
            <text x="20" y="29" text-anchor="middle" font-size="26" font-weight="900"
                  fill="#ff0033" font-family="Arial,sans-serif">P</text>
        </svg>
        PayPayで注文・決済する
    </button>
    <p style="margin:4px 0 0;font-size:11px;color:#888;text-align:center;">クーポン・ポイント割引も適用されます</p>
</div>
