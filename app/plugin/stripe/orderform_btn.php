<?php
/** Stripe orderform 버튼 — app/plugin/stripe/orderform_btn.php */
if (!defined('_GNUBOARD_')) exit;
if (empty($default['de_stripe_use']) || empty($default['de_stripe_publishable_key']) || empty($default['de_stripe_secret_key'])) return;
?>
<div style="margin-top:10px;">
    <button type="button" class="pp-of-btn pp-stripe-of"
            onclick="ppSubmitOrderform('stripe')"
            style="width:100%;padding:13px 0;background:#635bff;color:#fff;border:none;
                   border-radius:5px;font-size:15px;cursor:pointer;
                   display:flex;align-items:center;justify-content:center;gap:9px;">
        <svg width="20" height="20" viewBox="0 0 24 24" fill="white" aria-hidden="true">
            <path d="M12.1 11.2c.8-.2 1.6-.5 2.3-.8.2-.1.4-.1.5.2.3.5.4 1.1.2 1.8-.1.4-.4.7-.8.8-.7.2-1.4.4-2.1.5-.1 0-.2.1-.2.2-.1.4-.2.8-.3 1.3 0 .2.1.3.3.3.7.1 1.4.2 2.1.3.4.1.7.4.9.7.4.7.7 1.6.2 2.4-.3.5-.9.7-1.5.8-1.7.2-3.4.3-5.2.2-.6 0-1.2-.2-1.5-.8-.4-.8-.3-1.7.1-2.5.2-.4.6-.7 1.1-.8.7-.2 1.4-.3 2.1-.4.1 0 .3-.1.3-.2.1-.4.2-.8.3-1.2 0-.2-.1-.3-.3-.3-.7-.1-1.4-.1-2.1-.2-.4 0-.8-.2-1-.6-.3-.7-.3-1.6.1-2.3.3-.5.9-.7 1.4-.8 1.8-.2 3.6-.3 5.4-.2.6 0 1.4.1 1.8.7.3.4.3.8.2 1.2-.1.5-.4.8-.8.9-.7.2-1.4.4-2.1.5z"/>
        </svg>
        Stripe로 주문 결제하기
    </button>
    <p style="margin:4px 0 0;font-size:11px;color:#888;text-align:center;">쿠폰·포인트가 적용된 금액으로 진행됩니다</p>
</div>
