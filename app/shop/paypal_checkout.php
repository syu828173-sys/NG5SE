<?php
/**
 * PayPal Checkout — PayPal Order 생성
 * app/shop/paypal_checkout.php
 *
 * 진입 경로 2가지:
 *   A) orderformupdate → 여기 (쿠폰·포인트 적용된 od_receipt_price를 DB에서 읽음)
 *   B) boxcart 직접결제 → 여기 (카트 합산 금액, 쿠폰·포인트 미적용)
 *
 * 두 경우 모두 ss_order_id 세션이 설정되어 있어야 함.
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_LIB_PATH . '/paypal.lib.php');

// A) orderformupdate 경유 판별 (ss_pp_pay_via 세션 + 이미 DB에 주문 존재)
$from_orderform = (get_session('ss_pp_pay_via') === 'paypal');
$is_ajax        = !$from_orderform
                && (!empty($_POST['ajax'])
                    || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'));

pp_secure_headers();
pp_require_https();

// A경로: GET redirect, B경로: POST
if (!$from_orderform) {
    pp_require_post($is_ajax);
    pp_verify_origin();
    check_write_token('paypal_pay');
}

pp_require_login($is_ajax);
pp_rate_limit('paypal_checkout', $is_ajax, 5, 60);

if (empty($default['de_paypal_use'])) {
    pp_error_exit('PayPal 결제가 현재 이용 불가합니다.', $is_ajax);
}

$od_id = get_session('ss_order_id');
if (!$od_id) {
    pp_error_exit('주문 세션이 만료되었습니다. 장바구니로 돌아가 다시 시도해주세요.', $is_ajax,
        'ss_order_id empty');
}

// B경로: POST od_id 일치 검증
if (!$from_orderform) {
    $post_od_id = trim($_POST['od_id'] ?? '');
    if ($post_od_id && !hash_equals($od_id, $post_od_id)) {
        pp_error_exit('주문 정보가 일치하지 않습니다.', $is_ajax,
            'od_id mismatch sess=' . $od_id . ' post=' . $post_od_id);
    }
}

// 기존 PayPal order 재사용 (새로고침 중복 방지)
$existing_pp_order = get_session('ss_paypal_order_id');
if ($existing_pp_order) {
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => '', 'paypal_order_id' => $existing_pp_order]);
        exit;
    }
}

// ── 결제 금액 결정 ───────────────────────────────────────────────
if ($from_orderform) {
    // A경로: orderformupdate가 이미 쿠폰·포인트 적용한 od_receipt_price를 DB에서 읽음
    $order_row = sql_pdo_fetch(
        "SELECT od_receipt_price, od_status
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid
            AND mb_id = :mid",
        [':oid' => $od_id, ':mid' => $member['mb_id']]
    );
    if (empty($order_row['od_id'] ?? '') && empty($order_row['od_receipt_price'])) {
        pp_error_exit('주문 정보를 찾을 수 없습니다. 다시 시도해주세요.', false,
            'order not found after orderformupdate: ' . $od_id);
    }
    if (($order_row['od_status'] ?? '') === '결제완료') {
        // 이미 결제된 경우 (새로고침 등)
        goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
    }
    $od_receipt_price = (int)$order_row['od_receipt_price'];
    // ss_pp_pay_via 세션 소모 (1회용)
    set_session('ss_pp_pay_via', '');
} else {
    // B경로: boxcart 직접결제 — 카트에서 계산 (쿠폰·포인트 미적용)
    $tmp_cart_id = get_session('ss_cart_id');
    if (!$tmp_cart_id) {
        pp_error_exit('장바구니 세션이 없습니다.', $is_ajax, 'ss_cart_id empty');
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

pp_validate_amount($od_receipt_price, $is_ajax);

// ── PayPal Order 생성 ────────────────────────────────────────────
$return_url = G5_SHOP_URL . '/paypal_return?od_id=' . urlencode($od_id);
$cancel_url = G5_SHOP_URL . '/cart?paypal_cancel=1';

try {
    $pp = paypal_create_order($default, $od_id, $od_receipt_price, $return_url, $cancel_url);
} catch (RuntimeException $e) {
    pp_audit_log('paypal', 'checkout_error', $od_id,
        ['amount' => $od_receipt_price, 'error' => pp_mask_sensitive($e->getMessage())]);
    pp_error_exit('PayPal 결제 준비 중 오류가 발생했습니다. 잠시 후 다시 시도해주세요.',
        $is_ajax, 'paypal_create_order: ' . $e->getMessage());
}

set_session('ss_paypal_order_id', $pp['id']);
set_session('ss_paypal_amount',   $od_receipt_price);

pp_audit_log('paypal', 'checkout', $od_id,
    ['amount' => $od_receipt_price, 'pp_id' => $pp['id'],
     'from_orderform' => $from_orderform ? 1 : 0]);

if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => '', 'paypal_order_id' => $pp['id']]);
    exit;
}
goto_url($pp['approve_url']);
