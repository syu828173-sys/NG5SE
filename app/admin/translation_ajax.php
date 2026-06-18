<?php
/**
 * /admin/translation_ajax.php — 번역 AJAX 저장
 */
if (!defined('_GNUBOARD_')) exit;

require_once __DIR__.'/_common.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Content-Type: application/json; charset=utf-8');
    die(json_encode(['success' => false, 'message' => 'Permission denied']));
}

// JSON payload 지원
$contentType = $_SERVER['CONTENT_TYPE'] ?? '';
if (strpos($contentType, 'application/json') !== false) {
    $json = file_get_contents('php://input');
    $data = json_decode($json, true);
    if (is_array($data)) {
        foreach ($data as $k => $v) {
            if (!isset($_POST[$k])) {
                $_POST[$k] = $v;
            }
        }
    }
}

header('Content-Type: application/json; charset=utf-8');

$action = $_POST['action'] ?? '';
$response = ['success' => false];

if ($action === 'get_translations') {
    $key = trim($_POST['key'] ?? '');
    $context = trim($_POST['context'] ?? '');
    
    $table_map = [
        'admin' => $GLOBALS['g5']['translation_admin_table'],
        'theme' => $GLOBALS['g5']['translation_theme_table'],
        'shop'  => $GLOBALS['g5']['translation_shop_table'],
    ];
    
    $table = $table_map[$context] ?? null;
    if ($table && $key) {
        $stmt = sql_pdo_query(
            "SELECT lang_code, trans_value FROM {$table} WHERE trans_key = ? ORDER BY lang_code",
            [$key]
        );
        
        $response = [];
        while ($row = sql_fetch_array($stmt)) {
            $response[$row['lang_code']] = $row['trans_value'];
        }
    }
    
} elseif ($action === 'save_translations_batch') {
    $key = trim($_POST['key'] ?? '');
    $context = trim($_POST['context'] ?? '');
    $translations = $_POST['translations'] ?? [];
    
    $table_map = [
        'admin' => $GLOBALS['g5']['translation_admin_table'],
        'theme' => $GLOBALS['g5']['translation_theme_table'],
        'shop'  => $GLOBALS['g5']['translation_shop_table'],
    ];
    
    $table = $table_map[$context] ?? null;
    if ($table && $key && is_array($translations)) {
        foreach ($translations as $item) {
            $lang = trim($item['lang'] ?? '');
            $value = trim($item['value'] ?? '');
            
            if (!$lang) continue;
            
            $exists = sql_pdo_fetch(
                "SELECT trans_id FROM {$table} WHERE trans_key = ? AND lang_code = ?",
                [$key, $lang]
            );
            
            if ($exists) {
                sql_pdo_query(
                    "UPDATE {$table} SET trans_value = ? WHERE trans_key = ? AND lang_code = ?",
                    [$value, $key, $lang]
                );
            } else {
                sql_pdo_query(
                    "INSERT INTO {$table} (trans_key, trans_label, lang_code, trans_value, trans_active) VALUES (?, ?, ?, ?, 1)",
                    [$key, '', $lang, $value]
                );
            }
        }
        $response = ['success' => true];
    }

} elseif ($action === 'save_translations') {
    $updates = $_POST['updates'] ?? [];
    
    foreach ($updates as $item) {
        $key = trim($item['key'] ?? '');
        $context = trim($item['context'] ?? '');
        $lang = trim($item['lang'] ?? 'ko');
        $value = trim($item['value'] ?? '');
        $active = isset($item['active']) ? (int)$item['active'] : 1;
        
        if (!$key || !$context) continue;
        
        $table_map = [
            'admin' => $GLOBALS['g5']['translation_admin_table'],
            'theme' => $GLOBALS['g5']['translation_theme_table'],
            'shop'  => $GLOBALS['g5']['translation_shop_table'],
        ];
        
        $table = $table_map[$context] ?? null;
        if (!$table) continue;
        
        $exists = sql_pdo_fetch(
            "SELECT trans_id FROM {$table} WHERE trans_key = ? AND lang_code = ?",
            [$key, $lang]
        );
        
        if ($exists) {
            sql_pdo_query(
                "UPDATE {$table} SET trans_value = ?, trans_active = ? WHERE trans_key = ? AND lang_code = ?",
                [$value, $active, $key, $lang]
            );
        } else {
            sql_pdo_query(
                "INSERT INTO {$table} (trans_key, trans_label, lang_code, trans_value, trans_active) VALUES (?, ?, ?, ?, ?)",
                [$key, '', $lang, $value, $active]
            );
        }
    }
    
    $response = ['success' => true];
    
} elseif ($action === 'save_single') {
    $key = trim($_POST['key'] ?? '');
    $context = trim($_POST['context'] ?? '');
    $lang = trim($_POST['lang'] ?? 'ko');
    $value = trim($_POST['value'] ?? '');
    $active = isset($_POST['active']) ? (int)$_POST['active'] : 1;
    
    if ($key && $context) {
        $table_map = [
            'admin' => $GLOBALS['g5']['translation_admin_table'],
            'theme' => $GLOBALS['g5']['translation_theme_table'],
            'shop'  => $GLOBALS['g5']['translation_shop_table'],
        ];
        
        $table = $table_map[$context] ?? null;
        if ($table) {
            $exists = sql_pdo_fetch(
                "SELECT trans_id FROM {$table} WHERE trans_key = ? AND lang_code = ?",
                [$key, $lang]
            );
            
            if ($exists) {
                sql_pdo_query(
                    "UPDATE {$table} SET trans_value = ?, trans_active = ? WHERE trans_key = ? AND lang_code = ?",
                    [$value, $active, $key, $lang]
                );
            } else {
                sql_pdo_query(
                    "INSERT INTO {$table} (trans_key, trans_label, lang_code, trans_value, trans_active) VALUES (?, ?, ?, ?, ?)",
                    [$key, '', $lang, $value, $active]
                );
            }
            
            $response = ['success' => true];
        }
    }
}

echo json_encode($response, JSON_UNESCAPED_UNICODE);
exit;

