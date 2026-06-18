<?php
// dbconfig.php exits when included directly; use known credentials from that file
try {
    require_once __DIR__ . '/db_loader.php';
    $dbcfg = load_db_config();
    $host = $dbcfg['host'];
    $db   = $dbcfg['db'];
    $user = $dbcfg['user'];
    $pass = $dbcfg['pass'];
    $dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
    $pdo = new PDO($dsn, $user, $pass, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
    $tbl = 'g5_shop_order';
    $sql = "SELECT od_id, od_pg, od_status, od_tno, od_receipt_price, od_cancel_price, od_refund_price, mb_id, od_time
            FROM {$tbl} ORDER BY od_time DESC LIMIT 10";
    $stmt = $pdo->query($sql);
    $rows = $stmt->fetchAll();
    if (!$rows) { echo "No orders found.\n"; exit(0); }
    foreach ($rows as $r) {
        echo sprintf("%s | pg=%s | status=%s | tno=%s | price=%s | cancel=%s | refund=%s | mb=%s | time=%s\n",
            $r['od_id'],$r['od_pg'],$r['od_status'],$r['od_tno'],$r['od_receipt_price'],$r['od_cancel_price'],$r['od_refund_price'],$r['mb_id'],$r['od_time']);
    }
} catch (Exception $e) {
    echo "DB error: " . $e->getMessage() . "\n";
    exit(1);
}
