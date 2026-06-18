<?php
/**
 * PayPal + PayPay boxcart 버튼 조합
 * app/plugin/paypal_paypay/boxcart_buttons.php
 * paypal_paypay_boxcart_buttons($cart_count, $write_token) 에서 include됩니다.
 */
if (!defined('_GNUBOARD_')) exit;
global $default;

$_has_paypal = !empty($default['de_paypal_use']) && !empty($default['de_paypal_client_id']) && !empty($default['de_paypal_secret']);
$_has_paypay = !empty($default['de_paypay_use']) && !empty($default['de_paypay_api_key'])  && !empty($default['de_paypay_api_secret']);

if (!$cart_count || (!$_has_paypal && !$_has_paypay)) return;
?>
<div class="pp-boxcart-wrap"
     style="padding:8px 10px 10px;border-top:1px solid var(--color-border,#e0e0e0);margin-top:4px;">
    <p style="font-size:11px;color:#999;text-align:center;margin:0 0 7px;">外部決済でチェックアウト</p>
    <?php
    $_pp_btn  = G5_PLUGIN_PATH . '/paypal/boxcart_btn.php';
    $_ppy_btn = G5_PLUGIN_PATH . '/paypay/boxcart_btn.php';
    if ($_has_paypal && file_exists($_pp_btn))  include($_pp_btn);
    if ($_has_paypay && file_exists($_ppy_btn)) include($_ppy_btn);
    ?>
</div>
<script>
(function(){
    function ppBoxcartPay(method){
        var fld = document.getElementById('pp_pay_via_field');
        if(!fld){ alert('カートフォームが見つかりません。'); return; }
        var form = fld.closest('form');
        if(!form) return;
        fld.value = method;
        var act = form.querySelector('input[name="act"]');
        if(!act){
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
    window.ppBoxcartPay = ppBoxcartPay;
})();
</script>
<style>
.pp-ext-btn:hover { filter:brightness(.88); }
.pp-ext-btn:active { filter:brightness(.78); }
.pp-ext-btn:disabled { opacity:.6; cursor:not-allowed; }
</style>
