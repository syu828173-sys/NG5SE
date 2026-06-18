<?php
// tools/insert_test_order.php
// Usage: php insert_test_order.php [--od=OD_ID] [--pg=alipay|wechat|stripe|paypay] [--mb=guest] [--price=1000]
$opts = [];
foreach ($argv as $a) {
    if (strpos($a, '--') === 0) {
        $p = substr($a, 2);
        if (strpos($p, '=') !== false) list($k,$v) = explode('=', $p, 2); else { $k=$p; $v=true; }
        $opts[$k] = $v;
    }
}
$od = $opts['od'] ?? null;
$pg = $opts['pg'] ?? 'alipay';
$mb = $opts['mb'] ?? 'guest';
$price = isset($opts['price']) ? (int)$opts['price'] : 1000;

$host = 'localhost'; $db = 'ore01'; $user = 'root'; $pass = 'mysql';
require_once __DIR__ . '/db_loader.php';
$dbcfg = load_db_config();
$host = $dbcfg['host']; $db = $dbcfg['db']; $user = $dbcfg['user']; $pass = $dbcfg['pass'];
$dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
} catch (Exception $e) {
    echo "DB connect error: " . $e->getMessage() . "\n"; exit(1);
}
$tbl = 'g5_shop_order';
// Determine od_id column type
$col = $pdo->prepare("SELECT COLUMN_TYPE FROM INFORMATION_SCHEMA.COLUMNS WHERE TABLE_SCHEMA=DATABASE() AND TABLE_NAME=:tbl AND COLUMN_NAME='od_id'");
$col->execute([':tbl'=>$tbl]);
$ctype = $col->fetchColumn();
if (!$od) {
    if (stripos($ctype, 'int') !== false || stripos($ctype, 'bigint') !== false) {
        // numeric od_id: choose next max + 1
        $next = $pdo->query("SELECT COALESCE(MAX(od_id),0)+1 FROM {$tbl}")->fetchColumn();
        $od = (int)$next;
    } else {
        $od = 'TEST'.time().rand(100,999);
    }
}

// Provide values for commonly required NOT NULL columns with safe defaults
$sql = "INSERT INTO {$tbl} (
    od_id, mb_id, od_name, od_email, od_tel, od_hp,
    od_zip1, od_zip2, od_addr1, od_addr2, od_addr3, od_addr_jibeon,
    od_deposit_name, od_b_name, od_b_tel, od_b_hp,
    od_b_zip1, od_b_zip2, od_b_addr1, od_b_addr2, od_b_addr3, od_b_addr_jibeon,
    od_memo, od_cart_count, od_cart_price, od_cart_coupon,
    od_send_cost, od_send_cost2, od_send_coupon, od_receipt_price,
    od_cancel_price, od_receipt_point, od_refund_price, od_bank_account,
    od_coupon, od_misu, od_shop_memo, od_mod_history,
    od_status, od_settle_case, od_other_pay_type, od_test, od_mobile,
    od_pg, od_tno, od_app_no, od_escrow, od_tax_flag, od_tax_mny, od_vat_mny, od_free_mny,
    od_delivery_company, od_invoice, od_cash, od_cash_no, od_cash_info, od_time, od_pwd, od_ip
) VALUES (
    :od, :mb, :name, :email, :tel, :hp,
    :zip1, :zip2, :addr1, :addr2, :addr3, :addrj,
    :deposit, :bname, :btel, :bhp,
    :bzip1, :bzip2, :baddr1, :baddr2, :baddr3, :baddrj,
    :memo, :cart_count, :cart_price, :cart_coupon,
    :send_cost, :send_cost2, :send_coupon, :price,
    0, 0, 0, '',
    0, 0, :shop_memo, '',
    :status, 'card', '', 0, 0,
    :pg, :tno, '', 0, 0, 0, 0, 0,
    '', '', 0, '', '', NOW(), '', ''
)";

$stmt = $pdo->prepare($sql);
try {
    $stmt->execute([
        ':od'=>$od,
        ':mb'=>$mb,
        ':name'=>'Test',
        ':email'=>'test@example.com',
        ':tel'=>'000-0000-0000',
        ':hp'=>'000-0000-0000',
        ':zip1'=>'000', ':zip2'=>'000', ':addr1'=>'', ':addr2'=>'', ':addr3'=>'', ':addrj'=>'',
        ':deposit'=>'', ':bname'=>'', ':btel'=>'', ':bhp'=>'', ':bzip1'=>'000', ':bzip2'=>'000', ':baddr1'=>'', ':baddr2'=>'', ':baddr3'=>'', ':baddrj'=>'',
        ':memo'=>'', ':cart_count'=>1, ':cart_price'=>$price, ':cart_coupon'=>0,
        ':send_cost'=>0, ':send_cost2'=>0, ':send_coupon'=>0, ':price'=>$price,
        ':shop_memo'=>'', ':status'=>'결제완료', ':pg'=>$pg, ':tno'=>'TNO'.time()
    ]);
    echo "Inserted order: {$od}\n";
} catch (Exception $e) {
    echo "Insert failed: " . $e->getMessage() . "\n"; exit(1);
}
