<?php
// install/create_shop_tables.php
// Usage: php create_shop_tables.php --host=localhost --db=ore01 --user=root --pass=mysql
// If no args provided, script will prompt interactively.

$options = [];
foreach ($argv as $a) {
    if (strpos($a, '--') === 0) {
        $p = substr($a, 2);
        if (strpos($p, '=') !== false) list($k,$v) = explode('=', $p, 2); else { $k=$p; $v=true; }
        $options[$k] = $v;
    }
}

function prompt($msg, $default = '') {
    echo $msg . ($default ? " [{$default}]" : '') . ': ';
    $line = trim(fgets(STDIN));
    return $line === '' ? $default : $line;
}

$defaults = ['host'=>'localhost','db'=>'ore01','user'=>'root','pass'=>'mysql'];
// try to auto-load existing config if any
if (is_file(__DIR__ . '/../tools/db_loader.php')) {
    require_once __DIR__ . '/../tools/db_loader.php';
    $loaded = load_db_config();
    $defaults = array_merge($defaults, $loaded);
}
$host = $options['host'] ?? prompt('MySQL host', $defaults['host']);
$db   = $options['db']   ?? prompt('Database name', $defaults['db']);
$user = $options['user'] ?? prompt('MySQL user', $defaults['user']);
$pass = $options['pass'] ?? prompt('MySQL password', $defaults['pass']);

$dsn = "mysql:host={$host};dbname={$db};charset=utf8mb4";
try {
    $pdo = new PDO($dsn, $user, $pass, [PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION]);
} catch (Exception $e) {
    echo "DB connection failed: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Connected to {$db} on {$host} as {$user}\n";

$queries = [];
$queries[] = <<<SQL
CREATE TABLE IF NOT EXISTS `g5_shop_order` (
  `od_id` varchar(40) NOT NULL,
  `od_pg` varchar(32) DEFAULT NULL,
  `od_status` varchar(32) DEFAULT NULL,
  `od_tno` varchar(255) DEFAULT NULL,
  `od_receipt_price` int DEFAULT 0,
  `od_cancel_price` int DEFAULT 0,
  `od_refund_price` int DEFAULT 0,
  `od_receipt_point` int DEFAULT 0,
  `mb_id` varchar(255) DEFAULT NULL,
  `od_other_pay_type` varchar(64) DEFAULT NULL,
  `od_shop_memo` text,
  `od_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`od_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

$queries[] = <<<SQL
CREATE TABLE IF NOT EXISTS `g5_shop_coupon_log` (
  `cl_id` int unsigned NOT NULL AUTO_INCREMENT,
  `od_id` varchar(40) NOT NULL,
  `cp_id` varchar(40) DEFAULT NULL,
  `use_date` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`cl_id`),
  INDEX (`od_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

$queries[] = <<<SQL
CREATE TABLE IF NOT EXISTS `g5_shop_point` (
  `pt_id` int unsigned NOT NULL AUTO_INCREMENT,
  `mb_id` varchar(255) NOT NULL,
  `pt_point` int DEFAULT 0,
  `pt_memo` varchar(255) DEFAULT NULL,
  `pt_time` datetime DEFAULT CURRENT_TIMESTAMP,
  PRIMARY KEY (`pt_id`),
  INDEX (`mb_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

$queries[] = <<<'SQL'
CREATE TABLE IF NOT EXISTS `g5_shop_paypay_log` (
    `id` int unsigned NOT NULL AUTO_INCREMENT,
    `od_id` varchar(40) NOT NULL,
    `paypay_payment_id` varchar(128) DEFAULT NULL,
    `status` varchar(32) DEFAULT NULL,
    `amount` int DEFAULT 0,
    `raw` longtext,
    `created_at` datetime DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (`id`),
    INDEX (`od_id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
SQL;

echo "About to create tables: g5_shop_order, g5_shop_coupon_log, g5_shop_point\n";
$confirm = prompt('Proceed to create these tables? (yes/no)', 'no');
if (strtolower($confirm) !== 'yes') { echo "Aborted by user.\n"; exit(0); }

try {
    foreach ($queries as $q) {
        $pdo->exec($q);
    }
    echo "Tables created or already existed.\n";
} catch (Exception $e) {
    echo "Failed to create tables: " . $e->getMessage() . "\n";
    exit(1);
}

echo "Done. You can now run sample queries or re-run installer if needed.\n";
