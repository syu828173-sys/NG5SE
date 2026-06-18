<?php
/**
 * /admin/translation_theme_update.php — 테마 위젯 번역 저장 처리
 */

require_once __DIR__.'/_common.php';
admin_require_login();

if ($is_admin !== 'super') {
    die('{"status": "error", "message": "최고관리자만 접근 가능합니다."}');
}

check_admin_token();

require_once G5_LIB_PATH.'/translation.lib.php';

$action = isset($_POST['action']) ? trim($_POST['action']) : '';
$theme = isset($_POST['theme']) ? trim($_POST['theme']) : '';
$widget = isset($_POST['new_widget']) ? trim($_POST['new_widget']) : '';
$old_trans_key = isset($_POST['old_trans_key']) ? trim($_POST['old_trans_key']) : '';
$new_trans_key = isset($_POST['new_trans_key']) ? trim($_POST['new_trans_key']) : '';
$trans_value = isset($_POST['trans_value']) && is_array($_POST['trans_value']) ? $_POST['trans_value'] : [];

if (!$action || !$theme || !$widget || !$new_trans_key) {
    alert('필수 정보가 누락되었습니다.');
    exit;
}

$themes = get_theme_dir();
if (!in_array($theme, $themes)) {
    alert('존재하지 않는 테마입니다.');
    exit;
}

try {
    // 키 변경 시 기존 항목 삭제
    if ($action === 'update' && $old_trans_key !== $new_trans_key) {
        sql_pdo_query(
            "DELETE FROM {$g5['translation_theme_table']} 
             WHERE theme_name = :theme AND widget_name = :widget AND trans_key = :key",
            [':theme' => $theme, ':widget' => $widget, ':key' => $old_trans_key]
        );
    }
    
    // 번역 저장
    save_theme_widget_translation($theme, $widget, $new_trans_key, $trans_value);
    
    alert('저장되었습니다.', G5_ADMIN_URL.'/translation_theme_list.php?theme='.urlencode($theme));
    
} catch (Exception $e) {
    alert('오류가 발생했습니다: '.$e->getMessage());
}

?>
