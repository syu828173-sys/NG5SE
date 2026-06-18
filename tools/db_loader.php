<?php
function load_db_config(): array {
    // Defaults
    $cfg = ['host'=>'localhost','db'=>'ore01','user'=>'root','pass'=>'mysql'];

    // 1) Environment variables override
    $envHost = getenv('DB_HOST') ?: getenv('G5_MYSQL_HOST');
    $envDb   = getenv('DB_NAME') ?: getenv('G5_MYSQL_DB');
    $envUser = getenv('DB_USER') ?: getenv('G5_MYSQL_USER');
    $envPass = getenv('DB_PASS') ?: getenv('G5_MYSQL_PASSWORD');
    if ($envHost) $cfg['host'] = $envHost;
    if ($envDb)   $cfg['db']   = $envDb;
    if ($envUser) $cfg['user'] = $envUser;
    if ($envPass) $cfg['pass'] = $envPass;

    // 2) Try to parse data/dbconfig.php (do not include to avoid exit guards)
    $dbfile = __DIR__ . '/../data/dbconfig.php';
    if (is_file($dbfile) && is_readable($dbfile)) {
        $txt = file_get_contents($dbfile);
        if (preg_match("/define\(\s*'G5_MYSQL_HOST'\s*,\s*'([^']+)'\s*\)/", $txt, $m)) $cfg['host'] = $m[1];
        if (preg_match("/define\(\s*'G5_MYSQL_USER'\s*,\s*'([^']+)'\s*\)/", $txt, $m)) $cfg['user'] = $m[1];
        if (preg_match("/define\(\s*'G5_MYSQL_PASSWORD'\s*,\s*'([^']*)'\s*\)/", $txt, $m)) $cfg['pass'] = $m[1];
        if (preg_match("/define\(\s*'G5_MYSQL_DB'\s*,\s*'([^']+)'\s*\)/", $txt, $m)) $cfg['db'] = $m[1];
    }

    return $cfg;
}

?>
