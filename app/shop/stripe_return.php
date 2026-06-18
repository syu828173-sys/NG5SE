<?php
/**
 * Stripe Checkout 성공 리턴 핸들러
 * app/shop/stripe_return.php
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_PLUGIN_PATH . '/stripe/stripe.lib.php');

pp_secure_headers();
pp_require_https();

$session_id = trim($_GET['session_id'] ?? '');
$od_id      = trim($_GET['od_id'] ?? '');
if (!$od_id || !$session_id) {
    alert('잘못된 접근입니다.', G5_SHOP_URL . '/cart');
}
if (!preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $od_id)) {
    alert('잘못된 주문번호 형식입니다.', G5_SHOP_URL . '/cart');
}
if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $session_id)) {
    alert('잘못된 Stripe 세션입니다.', G5_SHOP_URL . '/cart');
}
if (empty($default['de_stripe_use'])) {
    alert('Stripe 결제가 현재 이용 불가합니다.', G5_SHOP_URL . '/cart');
}

$sess_od_id = get_session('ss_order_id');
if (!$sess_od_id || !hash_equals($sess_od_id, $od_id)) {
    alert('주문 세션이 유효하지 않습니다.', G5_SHOP_URL . '/cart');
}

$expected_amount = (int)get_session('ss_stripe_amount');

if (!pp_acquire_lock($od_id, 10)) {
    alert('결제 처리 중입니다. 잠시 후 다시 시도해주세요.', G5_SHOP_URL . '/cart');
}

try {
    $session = stripe_retrieve_session($default, $session_id);
    if (($session['payment_status'] ?? '') !== 'paid') {
        pp_audit_log('stripe', 'payment_not_paid', $od_id, ['session_id' => $session_id]);
        alert('결제가 확인되지 않았습니다. 관리자에게 문의해주세요.', G5_SHOP_URL . '/cart');
    }
    $amount_paid = (int)($session['amount_total'] ?? 0);
    if ($expected_amount > 0 && $amount_paid !== $expected_amount) {
        pp_audit_log('stripe', 'amount_mismatch', $od_id,
            ['session_id' => $session_id, 'paid' => $amount_paid, 'expected' => $expected_amount]);
        alert('결제금액 불일치가 감지되었습니다. 관리자에게 문의해주세요.', G5_SHOP_URL . '/cart');
    }

    $exists = sql_pdo_fetch(
        "SELECT od_id, od_status, od_receipt_price
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid",
        [':oid' => $od_id]
    );

    $payment_intent = $session['payment_intent'] ?? '';
    $remote_ip = $_SERVER['REMOTE_ADDR'] ?? '';

    $g5['connect_db']->beginTransaction();
    try {
        if ($exists && $exists['od_status'] === '결제완료') {
            pp_audit_log('stripe', 'duplicate', $od_id, ['session_id' => $session_id]);
            $g5['connect_db']->commit();
            goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
        }

        if ($exists && $exists['od_id']) {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status = '결제완료',
                     od_tno = :tno,
                     od_app_no = :app_no,
                     od_pg = 'stripe',
                     od_other_pay_type = 'stripe',
                     od_receipt_time = :now,
                     od_ip = :ip
                 WHERE od_id = :oid
                   AND od_status NOT IN ('결제완료','배송중','배송완료')",
                [':tno'    => $payment_intent,
                 ':app_no' => $session_id,
                 ':now'    => G5_TIME_YMDHIS,
                 ':ip'     => $remote_ip,
                 ':oid'    => $od_id]
            );
        } else {
            $tmp_cart_id = get_session('ss_cart_id');
            $row = sql_pdo_fetch(
                "SELECT SUM(IF(io_type=1,(io_price*ct_qty),((ct_price+io_price)*ct_qty))) AS od_price,
                        COUNT(DISTINCT it_id) AS cart_count
                   FROM {$g5['g5_shop_cart_table']}
                  WHERE od_id=:cid AND ct_select='1'",
                [':cid' => $tmp_cart_id]
            );
            $od_cart_price    = (int)($row['od_price'] ?? 0);
            $od_cart_count    = (int)($row['cart_count'] ?? 0);
            $od_send_cost     = (int)get_sendcost($tmp_cart_id);
            $od_receipt_price = $od_cart_price + $od_send_cost;
            $od_pwd           = $member['mb_password'] ?? get_encrypt_string((string)mt_rand());

            sql_pdo_query(
                "INSERT {$g5['g5_shop_order_table']}
                 SET od_id=:od_id, mb_id=:mb_id, od_pwd=:od_pwd,
                     od_name=:od_name, od_email=:od_email,
                     od_tel=:od_tel, od_hp=:od_hp,
                     od_zip1=:od_zip1, od_zip2='',
                     od_addr1=:od_addr1, od_addr2=:od_addr2,
                     od_addr3='', od_addr_jibeon='',
                     od_b_name=:od_name, od_b_tel=:od_tel, od_b_hp=:od_hp,
                     od_b_zip1=:od_zip1, od_b_zip2='', od_b_addr1=:od_addr1,
                     od_b_addr2=:od_addr2, od_b_addr3='', od_b_addr_jibeon='',
                     od_deposit_name='', od_memo=:od_memo,
                     od_cart_count=:od_cart_count,
                     od_cart_price=:od_cart_price, od_cart_coupon=0,
                     od_send_cost=:od_send_cost, od_send_coupon=0, od_send_cost2=0,
                     od_coupon=0,
                     od_receipt_price=:od_receipt_price, od_receipt_point=0,
                     od_bank_account='',
                     od_receipt_time=:od_receipt_time, od_misu=0,
                     od_pg='stripe', od_tno=:od_tno, od_app_no=:od_app_no, od_escrow=0,
                     od_tax_flag=0, od_tax_mny=0, od_vat_mny=0,
                     od_free_mny=:od_free_mny,
                     od_status='결제완료', od_shop_memo='',
                     od_hope_date='', od_time=:od_time, od_ip=:od_ip,
                     od_settle_case='', od_other_pay_type='stripe',
                     od_cash=0, od_cash_no='', od_cash_info='',
                     od_test=:od_test",
                [':od_id'            => $od_id,
                 ':mb_id'            => $member['mb_id']   ?? '',
                 ':od_pwd'           => $od_pwd,
                 ':od_name'          => $member['mb_name'] ?? '',
                 ':od_email'         => $member['mb_email'] ?? '',
                 ':od_tel'           => $member['mb_tel']  ?: ($member['mb_hp'] ?? ''),
                 ':od_hp'            => $member['mb_hp']   ?: ($member['mb_tel'] ?? ''),
                 ':od_zip1'          => $member['mb_zip1'] ?? '',
                 ':od_addr1'         => $member['mb_addr1'] ?? '',
                 ':od_addr2'         => $member['mb_addr2'] ?? '',
                 ':od_memo'          => 'Stripe:' . $session_id,
                 ':od_cart_count'    => $od_cart_count,
                 ':od_cart_price'    => $od_cart_price,
                 ':od_send_cost'     => $od_send_cost,
                 ':od_receipt_price' => $od_receipt_price,
                 ':od_free_mny'      => $od_cart_price,
                 ':od_tno'           => $payment_intent,
                 ':od_app_no'        => $session_id,
                 ':od_receipt_time'  => G5_TIME_YMDHIS,
                 ':od_time'          => G5_TIME_YMDHIS,
                 ':od_ip'            => $remote_ip,
                 ':od_test'          => !empty($default['de_card_test']) ? 1 : 0]
            );

            if ($tmp_cart_id) {
                sql_pdo_query(
                    "UPDATE {$g5['g5_shop_cart_table']}
                     SET od_id=:od_id, ct_status='결제완료', mb_id=:mb_id
                     WHERE od_id=:cid AND ct_select='1'",
                    [':od_id' => $od_id,
                     ':mb_id' => $member['mb_id'] ?? '',
                     ':cid'   => $tmp_cart_id]
                );
            }
        }
        $g5['connect_db']->commit();
    } catch (Exception $e) {
        $g5['connect_db']->rollBack();
        pp_audit_log('stripe', 'db_error', $od_id, ['error' => pp_mask_sensitive($e->getMessage())]);
        alert('주문 저장 중 오류가 발생했습니다. 관리자에게 문의해주세요.', G5_SHOP_URL . '/cart');
    }

    run_event('order_complete', $od_id);
    set_session('ss_stripe_amount', '');
    set_session('ss_order_id', '');
} catch (RuntimeException $e) {
    pp_audit_log('stripe', 'verify_error', $od_id, ['error' => pp_mask_sensitive($e->getMessage())]);
    alert('Stripe 결제를 확인하는 중 오류가 발생했습니다. 관리자에게 문의해주세요.', G5_SHOP_URL . '/cart');
} finally {
    pp_release_lock($od_id);
}

goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
