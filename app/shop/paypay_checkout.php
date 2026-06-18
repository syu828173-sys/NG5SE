<?php
/**
 * PayPay Checkout — QR Payment 생성
 * app/shop/paypay_checkout.php
 *
 * A경로(orderformupdate 경유): 쿠폰·포인트 적용된 od_receipt_price를 DB에서 읽음
 * B경로(boxcart 직접결제)   : 카트 합산 금액 (쿠폰·포인트 미적용)
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_LIB_PATH . '/paypay.lib.php');

$from_orderform = (get_session('ss_pp_pay_via') === 'paypay');

pp_secure_headers();
pp_require_https();

if (!$from_orderform) {
    pp_require_post(false);
    pp_verify_origin();
    check_write_token('paypal_pay');
}

pp_require_login(false);
pp_rate_limit('paypay_checkout', false, 5, 60);

if (empty($default['de_paypay_use']))
    pp_error_exit('PayPay 決済は現在ご利用いただけません。', false);

$od_id = get_session('ss_order_id');
if (!$od_id)
    pp_error_exit('주문 세션이 만료되었습니다. 장바구니로 돌아가 다시 시도해주세요.', false,
        'ss_order_id empty');

if (!$from_orderform) {
    $post_od_id = trim($_POST['od_id'] ?? '');
    if ($post_od_id && !hash_equals($od_id, $post_od_id))
        pp_error_exit('주문 정보가 일치하지 않습니다.', false,
            'od_id mismatch sess=' . $od_id . ' post=' . $post_od_id);
}

// ── 결제 금액 결정 ───────────────────────────────────────────────
if ($from_orderform) {
    // A경로: orderformupdate가 쿠폰·포인트 적용한 금액을 DB에서 직접 읽음
    $order_row = sql_pdo_fetch(
        "SELECT od_receipt_price, od_status
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid AND mb_id = :mid",
        [':oid' => $od_id, ':mid' => $member['mb_id']]
    );
    if (empty($order_row['od_receipt_price'] ?? 0))
        pp_error_exit('주문 정보를 찾을 수 없습니다. 다시 시도해주세요.', false,
            'order not found: ' . $od_id);
    if (($order_row['od_status'] ?? '') === '결제완료')
        goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));

    $od_receipt_price = (int)$order_row['od_receipt_price'];
    set_session('ss_pp_pay_via', '');   // 세션 소모
} else {
    // B경로: 카트에서 계산
    $tmp_cart_id = get_session('ss_cart_id');
    if (!$tmp_cart_id)
        pp_error_exit('장바구니 세션이 없습니다.', false, 'ss_cart_id empty');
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

$redirect_url = G5_SHOP_URL . '/paypay_return?od_id=' . urlencode($od_id);
$order_desc   = defined('G5_SHOP_NAME') ? G5_SHOP_NAME . 'の注文' : '商品購入';

try {
    $pp = paypay_create_payment($default, $od_id, $od_receipt_price, $order_desc, $redirect_url);
} catch (RuntimeException $e) {
    pp_audit_log('paypay', 'checkout_error', $od_id,
        ['amount' => $od_receipt_price, 'error' => pp_mask_sensitive($e->getMessage())]);
    pp_error_exit('PayPay 결제 준비 중 오류가 발생했습니다. 잠시 후 다시 시도해주세요.', false,
        'paypay_create_payment: ' . $e->getMessage());
}

set_session('ss_paypay_amount', $od_receipt_price);

pp_audit_log('paypay', 'checkout', $od_id,
    ['amount' => $od_receipt_price, 'from_orderform' => $from_orderform ? 1 : 0]);

goto_url($pp['url']);
