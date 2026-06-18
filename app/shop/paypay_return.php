<?php
/**
 * PayPay Return Handler — 상태 검증 + 주문 완료 처리
 * app/shop/paypay_return.php
 *
 * A경로(orderformupdate 경유): 주문 DB 존재 → UPDATE od_status만
 *   쿠폰·포인트는 orderformupdate에서 이미 처리 완료
 * B경로(boxcart 직접결제)   : 주문 DB 없음 → INSERT
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_LIB_PATH . '/paypay.lib.php');

pp_secure_headers();
pp_require_https();
pp_require_login(false);

$od_id = trim($_GET['od_id'] ?? '');
if (!$od_id || !preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $od_id))
    pp_error_exit('잘못된 접근입니다.', false, 'invalid od_id: ' . $od_id);
if (empty($default['de_paypay_use']))
    pp_error_exit('PayPay 결제가 현재 이용 불가합니다.', false);

$sess_od_id = get_session('ss_order_id');
if (!$sess_od_id || !hash_equals($sess_od_id, $od_id))
    pp_error_exit('주문 세션이 유효하지 않습니다.', false,
        'session mismatch sess=' . $sess_od_id . ' req=' . $od_id);

$expected_amount = (int)get_session('ss_paypay_amount');

if (!pp_acquire_lock($od_id, 10))
    pp_error_exit('결제 처리 중입니다. 잠시 후 다시 시도해주세요.', false,
        'lock failed: ' . $od_id);

try {
    $exists = sql_pdo_fetch(
        "SELECT od_id, od_status, od_receipt_price
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid",
        [':oid' => $od_id]
    );

    if ($exists && $exists['od_status'] === '결제완료') {
        pp_audit_log('paypay', 'duplicate', $od_id);
        pp_release_lock($od_id);
        goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
    }

    // 서버사이드 결제 상태 조회 (클라이언트 파라미터 신뢰 불가)
    try {
        $status_data = paypay_get_payment_status($default, $od_id);
    } catch (RuntimeException $e) {
        pp_audit_log('paypay', 'status_error', $od_id,
            ['error' => pp_mask_sensitive($e->getMessage())]);
        pp_error_exit('결제 확인 중 오류가 발생했습니다. 관리자에게 문의해주세요.', false,
            'get_status: ' . $e->getMessage());
    }

    $pay_status = $status_data['status'] ?? '';
    if (in_array($pay_status, ['CANCELED', 'EXPIRED', 'FAILED'], true)) {
        pp_audit_log('paypay', 'payment_failed', $od_id, ['status' => $pay_status]);
        pp_error_exit('PayPay 결제가 완료되지 않았습니다.', false, 'status: ' . $pay_status);
    }
    if (!in_array($pay_status, ['COMPLETED', 'AUTHORIZED'], true))
        pp_error_exit('결제 처리 중입니다. 잠시 후 다시 시도해주세요.', false,
            'unexpected status: ' . $pay_status);

    // 금액 검증
    $paypay_amount = (int)$status_data['amount'];
    $verify_amount = $exists
                     ? (int)$exists['od_receipt_price']   // A경로: DB 확정금액
                     : $expected_amount;                  // B경로: 세션 저장 금액

    if ($verify_amount > 0 && $paypay_amount !== $verify_amount) {
        pp_audit_log('paypay', 'amount_mismatch', $od_id,
            ['paypay' => $paypay_amount, 'expected' => $verify_amount]);
        pp_error_exit('결제금액 불일치가 감지되었습니다. 관리자에게 문의해주세요.', false,
            "mismatch paypay={$paypay_amount} expected={$verify_amount}");
    }

    $paypay_tid = $status_data['pay_pay_payment_id'] ?: $od_id;
    $remote_ip  = $_SERVER['REMOTE_ADDR'] ?? '';

    $g5['connect_db']->beginTransaction();
    try {
        if ($exists && $exists['od_id']) {
            // ── A경로: UPDATE od_status만 (쿠폰·포인트는 orderformupdate에서 처리 완료) ──
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status         = '결제완료',
                     od_tno            = :tno,
                     od_pg             = 'paypay',
                     od_other_pay_type = 'paypay',
                     od_receipt_time   = :now,
                     od_ip             = :ip
                 WHERE od_id = :oid
                 AND od_status NOT IN ('결제완료','배송중','배송완료')",
                [':tno' => $paypay_tid, ':now' => G5_TIME_YMDHIS,
                 ':ip'  => $remote_ip,  ':oid' => $od_id]
            );
        } else {
            // ── B경로: boxcart 직접결제 → 카트 재계산 후 INSERT ──────────
            $tmp_cart_id = get_session('ss_cart_id');
            $row = sql_pdo_fetch(
                "SELECT SUM(IF(io_type=1,(io_price*ct_qty),((ct_price+io_price)*ct_qty))) AS od_price,
                        COUNT(DISTINCT it_id) AS cart_count
                   FROM {$g5['g5_shop_cart_table']}
                  WHERE od_id=:cid AND ct_select='1'",
                [':cid' => $tmp_cart_id]
            );
            $od_cart_price    = (int)($row['od_price']   ?? 0);
            $od_cart_count    = (int)($row['cart_count'] ?? 0);
            $od_send_cost     = (int)get_sendcost($tmp_cart_id);
            $od_receipt_price = $od_cart_price + $od_send_cost;
            $od_pwd           = $is_member
                                ? $member['mb_password']
                                : get_encrypt_string((string)mt_rand());

            sql_pdo_query(
                "INSERT {$g5['g5_shop_order_table']}
                 SET od_id=:od_id, mb_id=:mb_id, od_pwd=:od_pwd,
                     od_name=:od_name, od_email=:od_email,
                     od_tel=:od_tel, od_hp=:od_hp,
                     od_zip1=:od_zip1, od_zip2='',
                     od_addr1=:od_addr1, od_addr2=:od_addr2,
                     od_addr3='', od_addr_jibeon='',
                     od_b_name=:od_name, od_b_tel=:od_tel, od_b_hp=:od_hp,
                     od_b_zip1=:od_zip1, od_b_zip2='',
                     od_b_addr1=:od_addr1, od_b_addr2=:od_addr2,
                     od_b_addr3='', od_b_addr_jibeon='',
                     od_deposit_name='', od_memo=:od_memo,
                     od_cart_count=:od_cart_count,
                     od_cart_price=:od_cart_price, od_cart_coupon=0,
                     od_send_cost=:od_send_cost, od_send_coupon=0, od_send_cost2=0,
                     od_coupon=0,
                     od_receipt_price=:od_receipt_price, od_receipt_point=0,
                     od_bank_account='',
                     od_receipt_time=:od_receipt_time, od_misu=0,
                     od_pg='paypay', od_tno=:od_tno, od_app_no=:od_app_no, od_escrow=0,
                     od_tax_flag=0, od_tax_mny=0, od_vat_mny=0,
                     od_free_mny=:od_free_mny,
                     od_status='결제완료', od_shop_memo='',
                     od_hope_date='', od_time=:od_time, od_ip=:od_ip,
                     od_settle_case='', od_other_pay_type='paypay',
                     od_cash=0, od_cash_no='', od_cash_info='',
                     od_test=:od_test",
                [':od_id'            => $od_id,
                 ':mb_id'            => $member['mb_id']   ?? '',
                 ':od_pwd'           => $od_pwd,
                 ':od_name'          => $member['mb_name'] ?? '',
                 ':od_email'         => $member['mb_email']?? '',
                 ':od_tel'           => $member['mb_tel']  ?: ($member['mb_hp'] ?? ''),
                 ':od_hp'            => $member['mb_hp']   ?: ($member['mb_tel'] ?? ''),
                 ':od_zip1'          => $member['mb_zip1'] ?? '',
                 ':od_addr1'         => $member['mb_addr1']?? '',
                 ':od_addr2'         => $member['mb_addr2']?? '',
                 ':od_memo'          => 'PayPay:' . $paypay_tid,
                 ':od_cart_count'    => $od_cart_count,
                 ':od_cart_price'    => $od_cart_price,
                 ':od_send_cost'     => $od_send_cost,
                 ':od_receipt_price' => $od_receipt_price,
                 ':od_free_mny'      => $od_cart_price,
                 ':od_tno'           => $paypay_tid,
                 ':od_app_no'        => $od_id,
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
        pp_audit_log('paypay', 'db_error', $od_id,
            ['error' => pp_mask_sensitive($e->getMessage())]);
        pp_error_exit('주문 저장 중 오류가 발생했습니다. 관리자에게 문의해주세요.', false,
            'DB tx: ' . $e->getMessage());
    }

    run_event('order_complete', $od_id);

    set_session('ss_paypay_amount', '');
    set_session('ss_order_id',      '');

    pp_audit_log('paypay', 'capture_success', $od_id,
        ['tid' => $paypay_tid, 'from_orderform' => $exists ? 1 : 0]);

} finally {
    pp_release_lock($od_id);
}

goto_url(G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id));
