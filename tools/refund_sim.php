<?php
// tools/refund_sim.php
// Usage: php refund_sim.php --od=ORDER_ID --pg=alipay|wechat|stripe --amount=1234 --reason="관리자 환불" [--apply]

$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--') === 0) {
        $p = substr($a, 2);
        if (strpos($p, '=') !== false) list($k,$v) = explode('=', $p, 2); else { $k=$p; $v=true; }
        $opts[$k] = $v;
    }
}

if (empty($opts['od']) || empty($opts['pg'])) {
    echo "Usage: php refund_sim.php --od=OD_ID --pg=alipay|wechat|stripe|paypay|unionpay|tenpay|bankpay [--amount=AMOUNT] [--reason=TEXT] [--apply]\n";
    exit(1);
}
$od = $opts['od'];
$pg = $opts['pg'];
$amount = isset($opts['amount']) ? (int)$opts['amount'] : 0;
$reason = isset($opts['reason']) ? $opts['reason'] : '관리자 환불';
$apply = !empty($opts['apply']);

// DB creds (same as tools/list_orders.php)
    require_once __DIR__ . '/db_loader.php';
    $dbcfg = load_db_config();
    $host = $dbcfg['host'];
    $db   = $dbcfg['db'];
    $user = $dbcfg['user'];
    $pass = $dbcfg['pass'];
    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

$tbl = 'g5_shop_order';
$order = $pdo->prepare("SELECT * FROM {$tbl} WHERE od_id = :oid");
$order->execute([':oid'=>$od]);
$row = $order->fetch();
if (!$row) { echo "Order not found: {$od}\n"; exit(1); }

if ($row['od_status'] !== '결제완료') {
    echo "Order status is not '결제완료' (current: {$row['od_status']}). Aborting.\n";
}

// Try to call plugin refund function if exists
$refund = null;
$func = $pg . '_refund_payment';
if (function_exists($func)) {
    try {
        $refund = $func([], $od, $amount, $reason);
        echo "Plugin refund function returned:\n" . json_encode($refund, JSON_UNESCAPED_UNICODE) . "\n";
    } catch (Throwable $e) {
        echo "Plugin refund function threw: " . $e->getMessage() . "\n";
    }
} else {
    echo "No plugin refund function found (`{$func}`) — using simulated refund.\n";
    $refund = ['refund_id' => $pg . '-sim-' . time(), 'amount' => ($amount>0?$amount:(int)$row['od_receipt_price']), 'refunded_amount' => ($amount>0?$amount:(int)$row['od_receipt_price'])];
}

$refunded = (int)($refund['refunded_amount'] ?? $refund['amount'] ?? ($amount>0?$amount:(int)$row['od_receipt_price']));

// Prepare SQL to run
$memo = "[{$pg}환불 " . date('Y-m-d H:i:s') . " {$refunded}円]";
$updateSql = "UPDATE {$tbl} SET od_status='환불', od_cancel_price=:cp, od_shop_memo=CONCAT(IFNULL(od_shop_memo,''),:memo) WHERE od_id=:oid";
$deleteCouponSql = "DELETE FROM g5_shop_coupon_log WHERE od_id = :oid";

echo "\n--- DRY RUN SQL ---\n";
echo "-- Update order:\n" . $updateSql . "\n";
echo "-- Params: cp={$refunded}, oid={$od}, memo={$memo}\n";
echo "-- Delete coupon log:\n" . $deleteCouponSql . "\n";

if ($apply) {
    echo "\nApplying changes...\n";
    try {
        $pdo->beginTransaction();
        $stmt = $pdo->prepare($updateSql);
        $stmt->execute([':cp'=>$refunded, ':memo'=>$memo, ':oid'=>$od]);
        $pdo->prepare($deleteCouponSql)->execute([':oid'=>$od]);
        // try to restore points if function exists
        if (function_exists('insert_point') && !empty($row['mb_id']) && !empty($row['od_receipt_point'])) {
            insert_point($row['mb_id'], (int)$row['od_receipt_point'], "주문번호 {$od} 취소 포인트 복원", '@shop_order', $od, 'cancel');
            echo "Points restored via insert_point().\n";
        } else {
            if (!empty($row['od_receipt_point'])) echo "Note: 포인트 복원 필요 (mb_id={$row['mb_id']}). insert_point() not available in CLI.\n";
        }
        $pdo->commit();
        echo "DB updated: order marked as 환불, coupon log deleted.\n";
        // log audit if function exists
        if (function_exists('pp_audit_log')) pp_audit_log($pg, 'admin_refund_sim', $od, ['refund_id'=>$refund['refund_id'] ?? '', 'amount'=>$refunded]);
            // Append to refund log file
            try {
                $logDir = __DIR__ . '/../logs';
                if (!is_dir($logDir)) mkdir($logDir, 0755, true);
                $entry = [
                    'od_id' => $od,
                    'pg' => $pg,
                    'refund_id' => $refund['refund_id'] ?? '',
                    'amount' => $refunded,
                    'reason' => $reason,
                    'admin' => $member['mb_id'] ?? 'admin',
                    'time' => date('Y-m-d H:i:s'),
                    'raw' => $refund['raw'] ?? null,
                ];
                file_put_contents($logDir . '/refund_log.json', json_encode($entry, JSON_UNESCAPED_UNICODE) . "\n", FILE_APPEND | LOCK_EX);
            } catch (Exception $e) {
                // ignore logging errors
            }
    } catch (Exception $e) {
        $pdo->rollBack();
        echo "DB error: " . $e->getMessage() . "\n";
    }
} else {
    echo "\nNo changes applied. Re-run with --apply to perform DB update.\n";
}
