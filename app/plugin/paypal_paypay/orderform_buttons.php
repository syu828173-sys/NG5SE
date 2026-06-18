<?php
/**
 * PayPal + PayPay orderform 버튼 조합
 * app/plugin/paypal_paypay/orderform_buttons.php
 *
 * 흐름: forderform 유효성검사 → submit(pay_via 포함) →
 *       orderformupdate(쿠폰·포인트 처리) → paypal/paypay_checkout
 */
if (!defined('_GNUBOARD_')) exit;
global $default;

$_has_paypal = !empty($default['de_paypal_use']) && !empty($default['de_paypal_client_id']) && !empty($default['de_paypal_secret']);
$_has_paypay = !empty($default['de_paypay_use']) && !empty($default['de_paypay_api_key'])  && !empty($default['de_paypay_api_secret']);

if (!$_has_paypal && !$_has_paypay) return;
?>
<div id="pp-of-wrap"
     style="max-width:480px;margin:28px auto 0;padding:20px 22px;
            border:2px solid #cbd5e0;border-radius:10px;
            background:var(--bg-content,#fff);">
    <p style="margin:0 0 4px;font-size:14px;font-weight:600;color:var(--color-text,#222);">外部決済でチェックアウト</p>
    <p style="margin:0 0 14px;font-size:12px;color:#888;line-height:1.6;">
        クーポン・ポイント割引も適用されます。<br>
        配送先などを入力後にボタンを押してください。
    </p>
    <?php
    $_pp_btn  = G5_PLUGIN_PATH . '/paypal/orderform_btn.php';
    $_ppy_btn = G5_PLUGIN_PATH . '/paypay/orderform_btn.php';
    if ($_has_paypal && file_exists($_pp_btn))  include($_pp_btn);
    if ($_has_paypay && file_exists($_ppy_btn)) include($_ppy_btn);
    ?>
    <p style="margin:12px 0 0;font-size:11px;color:#aaa;text-align:center;">
        <a href="<?php echo G5_SHOP_URL; ?>/cart" style="color:#aaa;text-decoration:underline;">
            ← 通常の支払い方法に戻る
        </a>
    </p>
</div>
<script>
(function(){
    'use strict';
    function ppSubmitOrderform(method){
        var form = document.getElementById('forderform');
        if(!form){ alert('주문서 폼을 찾을 수 없습니다.'); return; }
        if(typeof forderform_check === 'function' && !forderform_check(form)) return;

        var prev = form.querySelector('input[name="pay_via"]');
        if(prev) prev.parentNode.removeChild(prev);

        var inp = document.createElement('input');
        inp.type = 'hidden'; inp.name = 'pay_via'; inp.value = method;
        form.appendChild(inp);

        document.querySelectorAll('.pp-of-btn').forEach(function(b){
            b.disabled = true; b.style.opacity = '0.7'; b.textContent = '処理中...';
        });
        form.submit();
    }
    window.ppSubmitOrderform = ppSubmitOrderform;
})();
</script>
<style>
.pp-of-btn:hover { filter:brightness(.9); }
.pp-of-btn:disabled { opacity:.6; cursor:not-allowed; }
</style>
