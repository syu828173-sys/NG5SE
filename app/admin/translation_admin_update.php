<?php
/**
 * /admin/translation_admin_update.php — Admin 번역 저장 처리
 */

require_once __DIR__.'/_common.php';
admin_require_login();

if ($is_admin !== 'super') {
    die('{"status": "error", "message": "최고관리자만 접근 가능합니다."}');
}

check_admin_token();

require_once G5_LIB_PATH.'/translation.lib.php';

$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$trans_key = isset($_POST['trans_key']) ? trim($_POST['trans_key']) : '';
$new_trans_key = isset($_POST['new_trans_key']) ? trim($_POST['new_trans_key']) : '';
$trans_label = isset($_POST['trans_label']) ? trim($_POST['trans_label']) : '';
$trans_value = isset($_POST['trans_value']) && is_array($_POST['trans_value']) ? $_POST['trans_value'] : [];
$trans_active = isset($_POST['trans_active']) ? 1 : 0;

if (!$action || !$new_trans_key) {
    alert('필수 정보가 누락되었습니다.');
    exit;
}

if (!preg_match('/^[a-zA-Z0-9._-]+$/', $new_trans_key)) {
    alert('번역 키 형식이 올바르지 않습니다. (영문, 숫자, 점, 언더스코어, 하이픈만 가능)');
    exit;
}

try {
    // 키 변경 시 기존 항목 삭제
    if ($action === 'update' && $trans_key !== $new_trans_key) {
        sql_pdo_query(
            "DELETE FROM {$g5['translation_admin_table']} WHERE trans_key = :key",
            [':key' => $trans_key]
        );
    }
    
    // 번역 저장
    save_translation($new_trans_key, $trans_value, $trans_label, $trans_active);
    
    alert('저장되었습니다.', G5_ADMIN_URL.'/translation_admin_list.php');
    
} catch (Exception $e) {
    alert('오류가 발생했습니다: '.$e->getMessage());
}

?>
