<?php
/**
 * PayPal / PayPay 미완료주문 액션 (AJAX)
 * app/admin/shop_admin/pp_incomplete_action.php
 *
 * 액션:
 *   check_status    API 실시간 결제 상태 조회
 *   force_complete  API 검증 후 강제 완료
 *   refund_paypal   PayPal 환불 + 쿠폰·포인트 복원
 *   cancel_paypay   PayPay 취소/환불 + 쿠폰·포인트 복원
 *   cancel          DB 취소 처리 + 쿠폰·포인트 복원
 *   delete          레코드 삭제
 *   bulk_cancel     선택 일괄 취소
 *   bulk_delete     선택 일괄 삭제
 */
$sub_menu = '400415';
require_once __DIR__ . '/_common.php';
admin_require_login();
auth_check_menu($auth, $sub_menu, 'w');

foreach ([
    G5_PLUGIN_PATH . '/paypal/paypal.lib.php',
    G5_PLUGIN_PATH . '/paypay/paypay.lib.php',
    G5_PLUGIN_PATH . '/stripe/stripe.lib.php',
    G5_PLUGIN_PATH . '/alipay/alipay.lib.php',
    G5_PLUGIN_PATH . '/wechat/wechat.lib.php',
    G5_PLUGIN_PATH . '/other/other_refund.lib.php',
    G5_LIB_PATH    . '/pp_security.lib.php',
] as $_f) {
    if (file_exists($_f)) include_once($_f);
}

header('Content-Type: application/json; charset=utf-8');

check_write_token('pp_admin_action');

// ── 공통 헬퍼 ─────────────────────────────────────────────
function pp_ok(array $d): void { echo json_encode(['error' => ''] + $d); exit; }
function pp_err(string $m): void { echo json_encode(['error' => $m]);     exit; }

function pp_get_order(string $od_id): array
{
    global $g5;
    if (!preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $od_id)) pp_err('잘못된 주문번호 형식');
    $row = sql_pdo_fetch(
        "SELECT od_id, od_pg, od_status, od_tno, od_receipt_price,
                od_receipt_point, mb_id, od_other_pay_type
           FROM {$g5['g5_shop_order_table']}
          WHERE od_id = :oid AND od_pg IN ('paypal','paypay','stripe','unionpay','alipay','tenpay','wechat','bankpay')",
        [':oid' => $od_id]
    );
    if (!$row || !$row['od_id']) pp_err('주문 정보를 찾을 수 없거나 지원되지 않는 PG 주문입니다.');
    return $row;
}

/** 쿠폰·포인트 복원 (취소/환불 시 공통 호출) */
function pp_restore_coupon_point(string $od_id, array $order): void
{
    global $g5;
    // 포인트 복원
    if (!empty($order['od_receipt_point']) && (int)$order['od_receipt_point'] > 0) {
        $mb_id = $order['mb_id'] ?? '';
        if ($mb_id) {
            insert_point($mb_id, (int)$order['od_receipt_point'],
                "주문번호 {$od_id} 취소 포인트 복원", '@shop_order', $od_id, 'cancel');
        }
    }
    // 쿠폰 복원 (coupon_log 삭제 → 쿠폰 재사용 가능)
    sql_pdo_query(
        "DELETE FROM {$g5['g5_shop_coupon_log_table']} WHERE od_id = :oid",
        [':oid' => $od_id], false
    );
}

$action = trim($_POST['action'] ?? '');

// ── check_status ──────────────────────────────────────────
if ($action === 'check_status') {
    $od_id = trim($_POST['od_id'] ?? '');
    $pg    = trim($_POST['pg']    ?? '');
    $order = pp_get_order($od_id);
    $result = [];
    $hint   = '';

    if ($pg === 'paypal' && !empty($default['de_paypal_use'])) {
        try {
            $token = paypal_get_access_token($default);
            preg_match('/PP:([A-Z0-9]+)/', $order['od_tno'] ?? '', $m);
            $pp_oid = $m[1] ?? $order['od_tno'] ?? '';
            if (!$pp_oid) { $result = ['오류' => 'PayPal Order ID 없음']; $hint = '취소 처리 권장'; }
            else {
                $info = paypal_get_order($default, $pp_oid);
                $cap  = $info['captures'][0] ?? [];
                $result = [
                    'PayPal Order ID' => $pp_oid,
                    '결제상태'         => $info['status'],
                    '캡처ID'           => $cap['id'] ?? '-',
                    '캡처상태'         => $cap['status'] ?? '-',
                    '캡처금액'         => isset($cap['amount']) ? number_format((int)$cap['amount']['value']) . '円' : '-',
                    'G5 상태'          => $order['od_status'],
                    'G5 금액'          => number_format((int)$order['od_receipt_price']) . '円',
                ];
                $hint = $info['status'] === 'COMPLETED'
                    ? '✅ PayPal 결제 완료 — 강제완료 처리 권장'
                    : ($info['status'] === 'APPROVED' ? '⚠ 승인됨(미캡처) — 강제완료 시도' : '결제 미완료 — 취소 권장');
            }
        } catch (RuntimeException $e) {
            $result = ['오류' => 'API 조회 실패'];
            error_log('[pp_admin:check_status] ' . pp_mask_sensitive($e->getMessage()));
        }
    } elseif ($pg === 'paypay' && !empty($default['de_paypay_use'])) {
        try {
            $st = paypay_get_payment_status($default, $od_id);
            $result = [
                'PayPay 상태' => $st['status'],
                '결제금액'    => number_format($st['amount']) . '円',
                'PayPay TID' => $st['pay_pay_payment_id'] ?: '-',
                'G5 상태'     => $order['od_status'],
                'G5 금액'     => number_format((int)$order['od_receipt_price']) . '円',
            ];
            $hint = $st['status'] === 'COMPLETED'
                ? '✅ PayPay 결제 완료 — 강제완료 처리 권장'
                : (in_array($st['status'], ['CANCELED','EXPIRED','FAILED'])
                    ? '❌ 결제 실패/취소 — 취소 처리 권장'
                    : '결제 미완료 상태: ' . $st['status']);
        } catch (RuntimeException $e) {
            $result = ['오류' => 'API 조회 실패'];
            error_log('[pp_admin:check_status_paypay] ' . pp_mask_sensitive($e->getMessage()));
        }
    } else {
        $result = ['오류' => '해당 PG 설정이 비활성화되어 있습니다.'];
    }
    pp_ok(['data' => $result, 'action_hint' => $hint]);
}

// ── force_complete ────────────────────────────────────────
if ($action === 'force_complete') {
    $od_id = trim($_POST['od_id'] ?? '');
    $pg    = trim($_POST['pg']    ?? '');
    $order = pp_get_order($od_id);

    if ($order['od_status'] === '결제완료') pp_err('이미 결제완료 처리된 주문입니다.');
    if (!pp_acquire_lock($od_id, 5)) pp_err('처리 중인 요청이 있습니다. 잠시 후 다시 시도해주세요.');

    try {
        $tid = '';
        if ($pg === 'paypal' && !empty($default['de_paypal_use'])) {
            preg_match('/PP:([A-Z0-9]+)/', $order['od_tno'] ?? '', $m);
            $pp_oid = $m[1] ?? $order['od_tno'] ?? '';
            if (!$pp_oid) { pp_release_lock($od_id); pp_err('PayPal Order ID 없음'); }
            try {
                $cap = paypal_capture_order($default, $pp_oid);
                $tid = $cap['capture_id'];
            } catch (RuntimeException $e) {
                pp_release_lock($od_id);
                error_log('[pp_admin:force_complete] ' . pp_mask_sensitive($e->getMessage()));
                pp_err('PayPal 캡처 실패. API 확인 버튼으로 상태를 먼저 확인하세요.');
            }
        } elseif ($pg === 'paypay' && !empty($default['de_paypay_use'])) {
            try {
                $st = paypay_get_payment_status($default, $od_id);
                if (!in_array($st['status'], ['COMPLETED','AUTHORIZED'], true)) {
                    pp_release_lock($od_id);
                    pp_err('PayPay 결제 미완료 상태: ' . $st['status']);
                }
                $tid = $st['pay_pay_payment_id'] ?: $od_id;
            } catch (RuntimeException $e) {
                pp_release_lock($od_id);
                pp_err('PayPay 상태 조회 실패.');
            }
        } else {
            pp_release_lock($od_id); pp_err('PG 설정이 비활성화되어 있습니다.');
        }

        $g5['connect_db']->beginTransaction();
        try {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status='결제완료', od_tno=:tno,
                     od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                 WHERE od_id=:oid AND od_status NOT IN ('결제완료','배송중','배송완료')",
                [':tno' => $tid, ':oid' => $od_id,
                 ':memo' => "\n[관리자강제완료 " . date('Y-m-d H:i:s') . "]"]
            );
            $g5['connect_db']->commit();
        } catch (Exception $e) {
            $g5['connect_db']->rollBack();
            pp_release_lock($od_id);
            pp_err('DB 업데이트 실패.');
        }
        run_event('order_complete', $od_id);
        pp_audit_log($pg, 'admin_force_complete', $od_id,
            ['tid' => $tid, 'admin' => $member['mb_id'] ?? 'admin']);
    } finally { pp_release_lock($od_id); }
    pp_ok(['message' => "[{$od_id}] 결제완료 처리 완료"]);
}

// ── refund_paypal — 환불 + 쿠폰·포인트 복원 ──────────────
if ($action === 'refund_paypal') {
    $od_id  = trim($_POST['od_id']  ?? '');
    $amount = (int)($_POST['amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '관리자 환불');
    $order  = pp_get_order($od_id);

    if ($order['od_status'] !== '결제완료') pp_err('결제완료 상태인 주문만 환불할 수 있습니다.');

    $capture_id = $order['od_tno'] ?? '';
    if (!$capture_id || !preg_match('/^[A-Z0-9]{4,30}$/', $capture_id)) {
        pp_err('Capture ID를 찾을 수 없습니다. (od_tno=' . $capture_id . ')');
    }
    if (!pp_acquire_lock($od_id, 5)) pp_err('처리 중인 요청이 있습니다.');

    try {
        try {
            $refund = paypal_refund_capture($default, $capture_id, $amount,
                $reason . ' | ' . date('Y-m-d H:i:s'));
        } catch (RuntimeException $e) {
            pp_release_lock($od_id);
            error_log('[pp_admin:refund_paypal] ' . pp_mask_sensitive($e->getMessage()));
            pp_err('PayPal 환불 API 오류. 관리자 로그를 확인하세요.');
        }
        $refunded = $refund['refunded_amount'] ?: ($amount ?: (int)$order['od_receipt_price']);

        $g5['connect_db']->beginTransaction();
        try {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status='환불', od_cancel_price=:cp,
                     od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                 WHERE od_id=:oid",
                [':cp' => $refunded, ':oid' => $od_id,
                 ':memo' => "\n[PayPal환불 " . date('Y-m-d H:i:s') . " {$refunded}円]"]
            );
            pp_restore_coupon_point($od_id, $order);
            $g5['connect_db']->commit();
        } catch (Exception $e) {
            $g5['connect_db']->rollBack();
            pp_release_lock($od_id);
            pp_err('DB 업데이트 실패.');
        }
        pp_audit_log('paypal', 'admin_refund', $od_id,
            ['refund_id' => $refund['refund_id'], 'amount' => $refunded,
             'admin' => $member['mb_id'] ?? 'admin']);
    } finally { pp_release_lock($od_id); }
    pp_ok(['message' => "[{$od_id}] PayPal 환불 완료 ({$refunded}円). 쿠폰·포인트가 복원되었습니다."]);
}

// ── refund_stripe — Stripe 환불 + 쿠폰·포인트 복원 ──────
if ($action === 'refund_stripe') {
    $od_id  = trim($_POST['od_id']  ?? '');
    $amount = (int)($_POST['amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '관리자 환불');
    $order  = pp_get_order($od_id);

    if ($order['od_status'] !== '결제완료') pp_err('결제완료 상태인 주문만 환불할 수 있습니다.');

    $payment_id = $order['od_tno'] ?? '';
    if (!$payment_id) pp_err('결제 식별자(od_tno)를 찾을 수 없습니다.');
    if (!pp_acquire_lock($od_id, 5)) pp_err('처리 중인 요청이 있습니다.');

    try {
        try {
            $refund = stripe_refund($default, $payment_id, $amount ?: null);
        } catch (RuntimeException $e) {
            pp_release_lock($od_id);
            error_log('[pp_admin:refund_stripe] ' . pp_mask_sensitive($e->getMessage()));
            pp_err('Stripe 환불 API 오류. 관리자 로그를 확인하세요.');
        }
        // Stripe refund object may contain 'amount' or 'data' fields; best-effort
        $refunded = $refund['amount'] ?? ($refund['data']['object']['amount'] ?? ($amount ?: (int)$order['od_receipt_price']));

        $g5['connect_db']->beginTransaction();
        try {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status='환불', od_cancel_price=:cp,
                     od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                 WHERE od_id=:oid",
                [':cp' => $refunded, ':oid' => $od_id,
                 ':memo' => "\n[Stripe환불 " . date('Y-m-d H:i:s') . " {$refunded}円]"]
            );
            pp_restore_coupon_point($od_id, $order);
            $g5['connect_db']->commit();
        } catch (Exception $e) {
            $g5['connect_db']->rollBack();
            pp_release_lock($od_id);
            pp_err('DB 업데이트 실패.');
        }
        pp_audit_log('stripe', 'admin_refund', $od_id,
            ['refund_id' => $refund['id'] ?? ($refund['refund'] ?? ''), 'amount' => $refunded,
             'admin' => $member['mb_id'] ?? 'admin']);
    } finally { pp_release_lock($od_id); }
    pp_ok(['message' => "[{$od_id}] Stripe 환불 완료 ({$refunded}円). 쿠폰·포인트가 복원되었습니다."]);    
}

// ── refund_other — 범용 PG 환불 (플러그인 함수 호출)
if ($action === 'refund_other') {
    $od_id  = trim($_POST['od_id']  ?? '');
    $amount = (int)($_POST['amount'] ?? 0);
    $reason = trim($_POST['reason'] ?? '관리자 환불');
    $pg     = trim($_POST['pg'] ?? '');
    $order  = pp_get_order($od_id);

    if ($order['od_status'] !== '결제완료') pp_err('결제완료 상태인 주문만 환불할 수 있습니다.');
    if (!pp_acquire_lock($od_id, 5)) pp_err('처리 중인 요청이 있습니다.');

    try {
        $func = $pg . '_refund_payment';
        if (!function_exists($func)) {
            pp_release_lock($od_id);
            pp_err('해당 PG 환불 함수가 존재하지 않습니다: ' . $func);
        }
        try {
            $refund = $func($default, $od_id, $amount, $reason);
        } catch (RuntimeException $e) {
            pp_release_lock($od_id);
            error_log('[pp_admin:refund_other] ' . pp_mask_sensitive($e->getMessage()));
            pp_err(ucfirst($pg) . ' 환불 API 오류. 관리자 로그를 확인하세요.');
        }

        $refunded = $refund['refunded_amount'] ?? ($refund['amount'] ?? ($amount ?: (int)$order['od_receipt_price']));

        $g5['connect_db']->beginTransaction();
        try {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status='환불', od_cancel_price=:cp,
                     od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                 WHERE od_id=:oid",
                [':cp' => $refunded, ':oid' => $od_id,
                 ':memo' => "\n[{$pg}환불 " . date('Y-m-d H:i:s') . " {$refunded}円]"]
            );
            pp_restore_coupon_point($od_id, $order);
            $g5['connect_db']->commit();
        } catch (Exception $e) {
            $g5['connect_db']->rollBack();
            pp_release_lock($od_id);
            pp_err('DB 업데이트 실패.');
        }
        pp_audit_log($pg, 'admin_refund', $od_id,
            ['refund_id' => $refund['refund_id'] ?? ($refund['id'] ?? ''), 'amount' => $refunded,
             'admin' => $member['mb_id'] ?? 'admin']);
    } finally { pp_release_lock($od_id); }
    pp_ok(['message' => "[{$od_id}] {$pg} 환불 완료 ({$refunded}円). 쿠폰·포인트가 복원되었습니다."]);    
}

// ── cancel_paypay — 취소/환불 + 쿠폰·포인트 복원 ─────────
if ($action === 'cancel_paypay') {
    $od_id  = trim($_POST['od_id']  ?? '');
    $reason = trim($_POST['reason'] ?? '管理者キャンセル');
    $order  = pp_get_order($od_id);

    if (!pp_acquire_lock($od_id, 5)) pp_err('처리 중인 요청이 있습니다.');

    try {
        $api_msg = '';
        if (!empty($default['de_paypay_use'])) {
            try {
                if ($order['od_status'] === '결제완료') {
                    $ref_id = $od_id . '_R' . time();
                    $ref    = paypay_refund_payment($default, $od_id, $ref_id,
                                  (int)$order['od_receipt_price'], $reason);
                    $api_msg = '환불완료 ' . $ref['refunded_amount'] . '円';
                } else {
                    paypay_cancel_payment($default, $od_id);
                    $api_msg = '취소완료';
                }
            } catch (RuntimeException $e) {
                error_log('[pp_admin:cancel_paypay] ' . pp_mask_sensitive($e->getMessage()));
                $api_msg = 'API오류(DB취소처리): ' . $e->getMessage();
            }
        }

        $g5['connect_db']->beginTransaction();
        try {
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_order_table']}
                 SET od_status='취소', od_cancel_price=od_receipt_price,
                     od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                 WHERE od_id=:oid AND od_status NOT IN ('배송중','배송완료')",
                [':oid' => $od_id, ':memo' => "\n[PayPay취소 " . date('Y-m-d H:i:s') . " {$api_msg}]"]
            );
            pp_restore_coupon_point($od_id, $order);
            sql_pdo_query(
                "UPDATE {$g5['g5_shop_cart_table']} SET ct_status='취소' WHERE od_id=:oid",
                [':oid' => $od_id], false
            );
            $g5['connect_db']->commit();
        } catch (Exception $e) {
            $g5['connect_db']->rollBack();
            pp_release_lock($od_id);
            pp_err('DB 업데이트 실패.');
        }
        pp_audit_log('paypay', 'admin_cancel', $od_id,
            ['api_msg' => $api_msg, 'admin' => $member['mb_id'] ?? 'admin']);
    } finally { pp_release_lock($od_id); }
    pp_ok(['message' => "[{$od_id}] PayPay 취소/환불 완료. {$api_msg}\n쿠폰·포인트가 복원되었습니다."]);
}

// ── cancel — DB 취소 + 쿠폰·포인트 복원 ─────────────────
if ($action === 'cancel') {
    $od_id = trim($_POST['od_id'] ?? '');
    $order = pp_get_order($od_id);

    $g5['connect_db']->beginTransaction();
    try {
        sql_pdo_query(
            "UPDATE {$g5['g5_shop_order_table']}
             SET od_status='취소', od_cancel_price=od_receipt_price,
                 od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
             WHERE od_id=:oid AND od_status NOT IN ('결제완료','배송중','배송완료')",
            [':oid' => $od_id, ':memo' => "\n[관리자취소 " . date('Y-m-d H:i:s') . "]"]
        );
        pp_restore_coupon_point($od_id, $order);
        $g5['connect_db']->commit();
    } catch (Exception $e) {
        $g5['connect_db']->rollBack();
        pp_err('DB 업데이트 실패.');
    }
    pp_audit_log('', 'admin_cancel', $od_id, ['admin' => $member['mb_id'] ?? 'admin']);
    pp_ok(['message' => "[{$od_id}] 취소 처리 완료. 쿠폰·포인트가 복원되었습니다."]);
}

// ── delete ────────────────────────────────────────────────
if ($action === 'delete') {
    $od_id = trim($_POST['od_id'] ?? '');
    pp_get_order($od_id);
    $chk = sql_pdo_fetch(
        "SELECT od_status FROM {$g5['g5_shop_order_table']} WHERE od_id=:oid", [':oid' => $od_id]
    );
    if ($chk && in_array($chk['od_status'], ['결제완료','배송중','배송완료'], true)) {
        pp_err('완료된 주문은 삭제할 수 없습니다. 먼저 취소/환불 처리 후 삭제하세요.');
    }
    sql_pdo_query(
        "DELETE FROM {$g5['g5_shop_order_table']} WHERE od_id=:oid AND od_pg IN ('paypal','paypay')",
        [':oid' => $od_id]
    );
    pp_audit_log('', 'admin_delete', $od_id, ['admin' => $member['mb_id'] ?? 'admin']);
    pp_ok(['message' => "[{$od_id}] 삭제 완료"]);
}

// ── bulk ──────────────────────────────────────────────────
if ($action === 'bulk_cancel' || $action === 'bulk_delete') {
    $od_ids = $_POST['od_ids'] ?? [];
    if (!is_array($od_ids) || empty($od_ids)) pp_err('항목을 선택하세요.');
    $od_ids = array_slice(array_map('trim', $od_ids), 0, 50);
    $done   = 0;
    foreach ($od_ids as $oid) {
        if (!preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $oid)) continue;
        if ($action === 'bulk_cancel') {
            $row = sql_pdo_fetch(
                "SELECT od_receipt_point, mb_id FROM {$g5['g5_shop_order_table']}
                 WHERE od_id=:oid AND od_pg IN ('paypal','paypay')", [':oid' => $oid]
            );
            if ($row) {
                sql_pdo_query(
                    "UPDATE {$g5['g5_shop_order_table']}
                     SET od_status='취소', od_cancel_price=od_receipt_price,
                         od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo)
                     WHERE od_id=:oid AND od_pg IN ('paypal','paypay')
                     AND od_status NOT IN ('결제완료','배송중','배송완료')",
                    [':oid' => $oid, ':memo' => "\n[일괄취소 " . date('Y-m-d H:i:s') . "]"]
                );
                pp_restore_coupon_point($oid, $row);
            }
        } else {
            $chk = sql_pdo_fetch(
                "SELECT od_status FROM {$g5['g5_shop_order_table']} WHERE od_id=:oid", [':oid' => $oid]
            );
            if ($chk && in_array($chk['od_status'], ['결제완료','배송중','배송완료'], true)) continue;
            sql_pdo_query(
                "DELETE FROM {$g5['g5_shop_order_table']}
                 WHERE od_id=:oid AND od_pg IN ('paypal','paypay')",
                [':oid' => $oid]
            );
        }
        $done++;
    }
    pp_ok(['message' => "{$done}건 처리 완료되었습니다."]);
}

pp_err('알 수 없는 액션: ' . htmlspecialchars($action));
