<?php
/** PayPal boxcart 버튼 — app/plugin/paypal/boxcart_btn.php */
if (!defined('_GNUBOARD_')) exit;
global $default;
if (empty($default['de_paypal_use']) || empty($default['de_paypal_client_id']) || empty($default['de_paypal_secret'])) return;
if (!$cart_count) return;
?>
<button type="button" class="pp-ext-btn pp-paypal-boxcart"
        onclick="ppBoxcartPay('paypal')"
        style="width:100%;margin-bottom:5px;padding:9px 0;background:#0070ba;color:#fff;
               border:none;border-radius:4px;font-size:13px;cursor:pointer;
               display:flex;align-items:center;justify-content:center;gap:7px;">
    <svg width="18" height="18" viewBox="0 0 24 24" fill="white" aria-hidden="true">
        <path d="M7.076 21.337H2.47a.641.641 0 0 1-.633-.74L4.944.901C5.026.382 5.474 0 5.998 0h7.46c2.57 0 4.578.543 5.69 1.81 1.01 1.15 1.304 2.42 1.012 4.287-.023.143-.047.288-.077.437-.983 5.05-4.349 6.797-8.647 6.797h-2.19c-.524 0-.968.382-1.05.9l-1.12 7.106zm14.146-14.42a3.35 3.35 0 0 0-.607-.541c-.013.076-.026.175-.041.254-.93 4.778-4.005 7.201-9.138 7.201h-2.19a.563.563 0 0 0-.556.479l-1.187 7.527h-.99l-.3 1.9a.56.56 0 0 0 .554.647h3.882c.46 0 .85-.334.922-.788.06-.26.76-4.852.816-5.09a.932.932 0 0 1 .923-.788h.58c3.76 0 6.705-1.528 7.566-5.946.36-1.847.174-3.388-.634-4.855z"/>
    </svg>
    PayPalで支払う
</button>
