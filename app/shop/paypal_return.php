<?php
/**
 * PayPal Return Handler — 캡처 + 주문 완료 처리
 * app/shop/paypal_return.php
 *
 * A경로(orderformupdate 경유): 주문이 이미 DB에 있음 → UPDATE od_status만
 * B경로(boxcart 직접결제)   : 주문이 DB에 없음 → INSERT
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_LIB_PATH . '/paypal.lib.php');

pp_secure_headers();
pp_require_https();

$is_ajax = ($_SERVER['REQUEST_METHOD'] === 'POST')
        && (!empty($_POST['ajax']) || (($_SERVER['HTTP_X_REQUESTED_WITH'] ?? '') === 'XMLHttpRequest'));

if (!$is_ajax && isset($_GET['paypal_cancel'])) {
    alert('PayPal 결제를 취소했습니다.', G5_SHOP_URL . '/cart');
}

if ($is_ajax) {
    pp_verify_origin();
    check_write_token('paypal_pay');
    $od_id           = trim($_POST['od_id']           ?? '');
    $paypal_order_id = trim($_POST['paypal_order_id'] ?? '');
} else {
    $od_id           = trim($_GET['od_id']  ?? '');
    $paypal_order_id = trim($_GET['token']  ?? '');
}

if (!$od_id || !$paypal_order_id)
    ppr_err('잘못된 접근입니다.', $is_ajax);
if (!preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $od_id))
    ppr_err('잘못된 주문번호 형식입니다.', $is_ajax);
if (!preg_match('/^[A-Z0-9]{4,30}$/', $paypal_order_id))
    ppr_err('잘못된 결제 코드 형식입니다.', $is_ajax);
if (empty($default['de_paypal_use']))
    ppr_err('PayPal 결제가 현재 이용 불가합니다.', $is_ajax);

// 세션 소유권 검증
$sess_od_id = get_session('ss_order_id');
if (!$sess_od_id || !hash_equals($sess_od_id, $od_id))
    ppr_err('주문 세션이 유효하지 않습니다.', $is_ajax,
        'session mismatch sess=' . $sess_od_id . ' req=' . $od_id);

$expected_amount = (int)get_session('ss_paypal_amount');

function ppr_err(string $msg, bool $ajax, string $log = ''): void {
    if ($log) error_log('[ppr_err] ' . pp_mask_sensitive($log));
    if ($ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $msg, 'redirect' => '']);
        exit;
    }
    alert($msg, G5_SHOP_URL . '/cart');
}

// ── MySQL 잠금 (이중결제 방지) ────────────────────────────
if (!pp_acquire_lock($od_id, 10))
    ppr_err('결제 처리 중입니다. 잠시 후 다시 시도해주세요.', $is_ajax,
        'lock failed od_id=' . $od_id);

try {
    // ── 기존 주문 DB 조회 ────────────────────────────────
    $exists = sql_pdo_fetch(
        "SELECT od_id, od_status, od_receipt_price, od_pg
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid",
        [':oid' => $od_id]
    );

    // 이미 결제완료 → 중복 방지
    if ($exists && $exists['od_status'] === '결제완료') {
        pp_audit_log('paypal', 'duplicate_capture', $od_id);
        $done = G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id);
        pp_release_lock($od_id);
        if ($is_ajax) {
            header('Content-Type: application/json; charset=utf-8');
            echo json_encode(['error' => '', 'redirect' => $done]);
            exit;
        }
        goto_url($done);
    }

    // ── PayPal 캡처 ───────────────────────────────────────
    try {
        $capture = paypal_capture_order($default, $paypal_order_id);
    } catch (RuntimeException $e) {
        pp_audit_log('paypal', 'capture_error', $od_id,
            ['error' => pp_mask_sensitive($e->getMessage())]);
        ppr_err('결제 처리 중 오류가 발생했습니다. 결제가 완료되지 않았습니다.',
            $is_ajax, 'capture: ' . $e->getMessage());
    }

    // ── 금액 검증 ─────────────────────────────────────────
    $captured      = (int)$capture['captured_amount'];
    $verify_amount = $exists
                     ? (int)$exists['od_receipt_price']   // A경로: DB의 확정금액
                     : $expected_amount;                  // B경로: 세션 저장 금액

    if ($verify_amount > 0 && $captured !== $verify_amount) {
        pp_audit_log('paypal', 'amount_mismatch', $od_id,
            ['captured' => $captured, 'expected' => $verify_amount]);
        ppr_err('결제금액 불일치가 감지되었습니다. 관리자에게 문의해주세요.',
            $is_ajax, "mismatch captured={$captured} expected={$verify_amount}");
    }

    $capture_id = $capture['capture_id'];
    $remote_ip  = $_SERVER['REMOTE_ADDR'] ?? '';

    $g5['connect_db']->beginTransaction();
    try {
        if ($exists && $exists['od_id']) {
            // ── A경로: orderformupdate가 이미 주문 생성 → UPDATE만 ──────
            // 쿠폰·포인트는 orderformupdate에서 이미 처리 완료
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status   = '결제완료',
                     od_tno      = :tno,
                     od_app_no   = :app_no,
                     od_pg       = 'paypal',
                     od_other_pay_type = 'paypal',
                     od_receipt_time   = :now,
                     od_ip             = :ip
                 WHERE od_id = :oid
                 AND od_status NOT IN ('결제완료','배송중','배송완료')",
                [':tno'    => $capture_id,
                 ':app_no' => $paypal_order_id,
                 ':now'    => G5_TIME_YMDHIS,
                 ':ip'     => $remote_ip,
                 ':oid'    => $od_id]
            );
        } else {
            // ── B경로: boxcart 직접결제 → 카트에서 재계산 후 INSERT ──────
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
                     od_pg='paypal', od_tno=:od_tno, od_app_no=:od_app_no, od_escrow=0,
                     od_tax_flag=0, od_tax_mny=0, od_vat_mny=0,
                     od_free_mny=:od_free_mny,
                     od_status='결제완료', od_shop_memo='',
                     od_hope_date='', od_time=:od_time, od_ip=:od_ip,
                     od_settle_case='', od_other_pay_type='paypal',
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
                 ':od_memo'          => 'PayPal:' . $capture_id,
                 ':od_cart_count'    => $od_cart_count,
                 ':od_cart_price'    => $od_cart_price,
                 ':od_send_cost'     => $od_send_cost,
                 ':od_receipt_price' => $od_receipt_price,
                 ':od_free_mny'      => $od_cart_price,
                 ':od_tno'           => $capture_id,
                 ':od_app_no'        => $paypal_order_id,
                 ':od_receipt_time'  => G5_TIME_YMDHIS,
                 ':od_time'          => G5_TIME_YMDHIS,
                 ':od_ip'            => $remote_ip,
                 ':od_test'          => !empty($default['de_card_test']) ? 1 : 0]
            );

            // B경로에서만 카트 상태 업데이트 (A경로는 orderformupdate에서 처리)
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
        pp_audit_log('paypal', 'db_error', $od_id,
            ['error' => pp_mask_sensitive($e->getMessage())]);
        ppr_err('주문 저장 중 오류가 발생했습니다. 관리자에게 문의해주세요.',
            $is_ajax, 'DB tx: ' . $e->getMessage());
    }

    run_event('order_complete', $od_id);

    set_session('ss_paypal_order_id', '');
    set_session('ss_paypal_amount',   '');
    set_session('ss_order_id',        '');

    pp_audit_log('paypal', 'capture_success', $od_id,
        ['capture_id' => $capture_id,
         'from_orderform' => $exists ? 1 : 0]);

} finally {
    pp_release_lock($od_id);
}

$done_url = G5_SHOP_URL . '/order_done?od_id=' . urlencode($od_id);
if ($is_ajax) {
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['error' => '', 'redirect' => $done_url]);
    exit;
}
goto_url($done_url);
