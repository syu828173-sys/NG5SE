<?php
/** Stripe boxcart 버튼 — app/plugin/stripe/boxcart_btn.php */
if (!defined('_GNUBOARD_')) exit;
global $default;
if (empty($default['de_stripe_use']) || empty($default['de_stripe_publishable_key']) || empty($default['de_stripe_secret_key'])) return;
if (!$cart_count) return;
?>
<button type="button" class="pp-ext-btn pp-stripe-boxcart"
        onclick="ppBoxcartPay('stripe')"
        style="width:100%;padding:9px 0;background:#635bff;color:#fff;
               border:none;border-radius:4px;font-size:13px;cursor:pointer;
               display:flex;align-items:center;justify-content:center;gap:7px;">
    <svg width="20" height="20" viewBox="0 0 24 24" fill="white" aria-hidden="true">
        <path d="M12.1 11.2c.8-.2 1.6-.5 2.3-.8.2-.1.4-.1.5.2.3.5.4 1.1.2 1.8-.1.4-.4.7-.8.8-.7.2-1.4.4-2.1.5-.1 0-.2.1-.2.2-.1.4-.2.8-.3 1.3 0 .2.1.3.3.3.7.1 1.4.2 2.1.3.4.1.7.4.9.7.4.7.7 1.6.2 2.4-.3.5-.9.7-1.5.8-1.7.2-3.4.3-5.2.2-.6 0-1.2-.2-1.5-.8-.4-.8-.3-1.7.1-2.5.2-.4.6-.7 1.1-.8.7-.2 1.4-.3 2.1-.4.1 0 .3-.1.3-.2.1-.4.2-.8.3-1.2 0-.2-.1-.3-.3-.3-.7-.1-1.4-.1-2.1-.2-.4 0-.8-.2-1-.6-.3-.7-.3-1.6.1-2.3.3-.5.9-.7 1.4-.8 1.8-.2 3.6-.3 5.4-.2.6 0 1.4.1 1.8.7.3.4.3.8.2 1.2-.1.5-.4.8-.8.9-.7.2-1.4.4-2.1.5z"/>
    </svg>
    Stripe로 결제하기
</button>
<script>
if (typeof ppBoxcartPay !== 'function') {
    function ppBoxcartPay(method) {
        var fld = document.getElementById('pp_pay_via_field');
        if (!fld) { alert('카트 폼을 찾을 수 없습니다.'); return; }
        var form = fld.closest('form');
        if (!form) return;
        fld.value = method;
        var act = form.querySelector('input[name="act"]');
        if (!act) {
            act = document.createElement('input');
            act.type = 'hidden'; act.name = 'act';
            form.appendChild(act);
        }
        act.value = 'buy';
        document.querySelectorAll('.pp-ext-btn').forEach(function(b){
            b.disabled = true; b.style.opacity = '0.6';
        });
        form.submit();
    }
}
</script>
