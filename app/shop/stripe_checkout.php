<?php
/**
 * Stripe Checkout 생성
 * app/shop/stripe_checkout.php
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_PLUGIN_PATH . '/stripe/stripe.lib.php');

$from_orderform = (get_session('ss_pp_pay_via') === 'stripe');

pp_secure_headers();
pp_require_https();

if (!$from_orderform) {
    pp_require_post(false);
    pp_verify_origin();
    check_write_token('paypal_pay');
}

pp_require_login(false);
pp_rate_limit('stripe_checkout', false, 5, 60);

if (empty($default['de_stripe_use'])) {
    pp_error_exit('Stripe 결제가 현재 이용 불가합니다.', false);
}

$od_id = get_session('ss_order_id');
if (!$od_id) {
    pp_error_exit('주문 세션이 만료되었습니다. 장바구니로 돌아가 다시 시도해주세요.', false,
        'ss_order_id empty');
}

if ($from_orderform) {
    $order_row = sql_pdo_fetch(
        "SELECT od_receipt_price, od_status
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid AND mb_id = :mid",
        [':oid' => $od_id, ':mid' => $member['mb_id']]
    );
    if (empty($order_row['od_receipt_price'] ?? 0)) {
        pp_error_exit('주문 정보를 찾을 수 없습니다. 다시 시도해주세요.', false,
            'order not found after orderformupdate: ' . $od_id);
    }
    if (($order_row['od_status'] ?? '') === '결제완료') {
        goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
    }
    $od_receipt_price = (int)$order_row['od_receipt_price'];
    set_session('ss_pp_pay_via', '');
} else {
    $tmp_cart_id = get_session('ss_cart_id');
    if (!$tmp_cart_id) {
        pp_error_exit('장바구니 세션이 없습니다.', false, 'ss_cart_id empty');
    }
    $row = sql_pdo_fetch(
        "SELECT SUM(IF(io_type=1,(io_price*ct_qty),((ct_price+io_price)*ct_qty))) AS od_price
           FROM {$g5['g5_shop_cart_table']}
          WHERE od_id=:cid AND ct_select='1'",
        [':cid' => $tmp_cart_id]
    );
    $od_cart_price    = (int)($row['od_price'] ?? 0);
    $od_send_cost     = (int)get_sendcost($tmp_cart_id);
    $od_receipt_price = $od_cart_price + $od_send_cost;
}

pp_validate_amount($od_receipt_price, false);

$return_url = G5_SHOP_URL . '/stripe_return?od_id=' . urlencode($od_id) . '&session_id={CHECKOUT_SESSION_ID}';
$cancel_url = G5_SHOP_URL . '/cart?stripe_cancel=1';

try {
    $session = stripe_create_checkout_session($default, $od_id, $od_receipt_price, $return_url, $cancel_url);
} catch (RuntimeException $e) {
    pp_audit_log('stripe', 'checkout_error', $od_id,
        ['amount' => $od_receipt_price, 'error' => pp_mask_sensitive($e->getMessage())]);
    pp_error_exit('Stripe 결제 준비 중 오류가 발생했습니다. 잠시 후 다시 시도해주세요.', false,
        'stripe_create_checkout_session: ' . $e->getMessage());
}

set_session('ss_stripe_amount', $od_receipt_price);

pp_audit_log('stripe', 'checkout', $od_id,
    ['amount' => $od_receipt_price, 'session_id' => $session['id'],
     'from_orderform' => $from_orderform ? 1 : 0]);

goto_url($session['url']);
