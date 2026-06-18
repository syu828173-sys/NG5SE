<?php
if (!defined("_GNUBOARD_")) exit; // 개별 페이지 접근 불가

if (($od['od_pg'] ?? '') !== 'stripe') return;

include_once(G5_PLUGIN_PATH . '/stripe/stripe.lib.php');

$price = (int)($tax_mny + $free_mny);
if ($price <= 0) {
    alert('취소할 금액이 없습니다.');
}

try {
    $refund = stripe_refund($default, $od['od_tno'] ?? '', $price);
} catch (Exception $e) {
    alert('Stripe 환불 실패: ' . $e->getMessage());
}

// Refund amount may be in 'amount' (int) in smallest currency unit
$re_price = (int)($refund['amount'] ?? ($refund['data']['object']['amount'] ?? $price));

// Update order refund amount and memo
sql_pdo_query(
    "UPDATE {$g5['g5_shop_order_table']} SET
        od_refund_price = od_refund_price + :re_price,
        od_shop_memo = CONCAT(IFNULL(od_shop_memo,''), :memo)
     WHERE od_id = :oid",
    [':re_price' => $re_price, ':memo' => $mod_memo, ':oid' => $od['od_id']]
);

// Refresh order summary fields
$info = get_order_info($od['od_id']);
sql_pdo_query(
    "UPDATE {$g5['g5_shop_order_table']} SET
        od_misu = :od_misu, od_tax_mny = :od_tax_mny, od_vat_mny = :od_vat_mny, od_free_mny = :od_free_mny
     WHERE od_id = :oid2",
    [':od_misu' => $info['od_misu'], ':od_tax_mny' => $info['od_tax_mny'], ':od_vat_mny' => $info['od_vat_mny'], ':od_free_mny' => $info['od_free_mny'], ':oid2' => $od['od_id']]
);

pp_audit_log('stripe', 'admin_partial_refund', $od['od_id'], ['refund_id' => $refund['id'] ?? '', 'amount' => $re_price]);
