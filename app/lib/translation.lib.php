<?php
/**
 * /lib/translation.lib.php — 다국어 번역 라이브러리
 * 
 * Admin 페이지, Theme Widget, Shop 결제 등 전체 시스템의 번역 관리
 * - DB 기반 번역 (g5_translation_admin, g5_translation_theme, g5_translation_shop)
 * - JSON 기반 번역 (data/lang/ 폴더)
 * - 캐싱 + 성능 최적화
 */

if (!defined('_GNUBOARD_')) exit;

// 번역 상수 정의
define('G5_TRANSLATION_CONTEXT_ADMIN', 'admin');
define('G5_TRANSLATION_CONTEXT_THEME', 'theme');
define('G5_TRANSLATION_CONTEXT_SHOP', 'shop');

/**
 * 번역 텍스트 가져오기 (Admin)
 * @param string $key 번역 키
 * @param string $lang_code 언어 코드 (기본: 'ko')
 * @param string $default 기본값
 * @return string 번역된 텍스트 또는 기본값
 */
function get_translation($key, $lang_code = 'ko', $default = '') {
    global $g5;
    static $cache = [];
    
    $cache_key = "{$lang_code}:{$key}";
    
    // 캐시 확인
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }
    
    // DB에서 조회
    $result = sql_pdo_fetch(
        "SELECT trans_value FROM {$g5['translation_admin_table']} 
         WHERE trans_key = :key AND lang_code = :lang AND trans_active = 1",
        [':key' => $key, ':lang' => $lang_code]
    );
    
    $text = $result ? $result['trans_value'] : $default;
    $cache[$cache_key] = $text;
    
    return $text;
}

/**
 * 테마 위젯 번역 가져오기
 * @param string $theme_name 테마 이름
 * @param string $widget_name 위젯 이름
 * @param string $key 번역 키
 * @param string $lang_code 언어 코드
 * @param string $default 기본값
 * @return string 번역된 텍스트
 */
function get_theme_widget_translation($theme_name, $widget_name, $key, $lang_code = 'ko', $default = '') {
    global $g5;
    static $cache = [];
    
    $cache_key = "{$theme_name}:{$widget_name}:{$lang_code}:{$key}";
    
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }
    
    $result = sql_pdo_fetch(
        "SELECT trans_value FROM {$g5['translation_theme_table']} 
         WHERE theme_name = :theme AND widget_name = :widget 
         AND trans_key = :key AND lang_code = :lang AND trans_active = 1",
        [':theme' => $theme_name, ':widget' => $widget_name, ':key' => $key, ':lang' => $lang_code]
    );
    
    $text = $result ? $result['trans_value'] : $default;
    $cache[$cache_key] = $text;
    
    return $text;
}

/**
 * Shop 번역 가져오기 (결제, 배송, 상태 등)
 * @param string $section 섹션 (payment|shipping|coupon|order_status)
 * @param string $key 번역 키
 * @param string $lang_code 언어 코드
 * @param string $default 기본값
 * @return string 번역된 텍스트
 */
function get_shop_translation($section, $key, $lang_code = 'ko', $default = '') {
    global $g5;
    static $cache = [];
    
    $cache_key = "{$section}:{$lang_code}:{$key}";
    
    if (isset($cache[$cache_key])) {
        return $cache[$cache_key];
    }
    
    $result = sql_pdo_fetch(
        "SELECT trans_value FROM {$g5['translation_shop_table']} 
         WHERE section = :section AND trans_key = :key 
         AND lang_code = :lang AND trans_active = 1",
        [':section' => $section, ':key' => $key, ':lang' => $lang_code]
    );
    
    $text = $result ? $result['trans_value'] : $default;
    $cache[$cache_key] = $text;
    
    return $text;
}

/**
 * 모든 언어별 번역 가져오기 (Admin)
 * @param string $key 번역 키
 * @return array [lang_code => trans_value] 형식
 */
function get_all_translations($key) {
    global $g5;
    
    $result = sql_pdo_query(
        "SELECT lang_code, trans_value FROM {$g5['translation_admin_table']} 
         WHERE trans_key = :key AND trans_active = 1
         ORDER BY lang_code",
        [':key' => $key]
    );
    
    $translations = [];
    while ($row = sql_fetch_array($result)) {
        $translations[$row['lang_code']] = $row['trans_value'];
    }
    
    return $translations;
}

/**
 * 번역 저장 (Admin)
 * @param string $key 번역 키
 * @param array $translations 언어별 번역 [lang_code => text]
 * @param string $label 라벨
 * @param int $active 활성화 여부
 * @return bool 성공 여부
 */
function save_translation($key, $translations, $label = '', $active = 1) {
    global $g5;
    
    foreach ($translations as $lang_code => $trans_value) {
        $lang_code = trim($lang_code);
        if (!$lang_code || !preg_match('/^[a-z]{2}(-[A-Z]{2})?$/', $lang_code)) {
            continue;
        }
        
        // 기존 항목 확인
        $exists = sql_pdo_fetch(
            "SELECT id FROM {$g5['translation_admin_table']} 
             WHERE trans_key = :key AND lang_code = :lang LIMIT 1",
            [':key' => $key, ':lang' => $lang_code]
        );
        
        if ($exists) {
            // UPDATE
            sql_pdo_query(
                "UPDATE {$g5['translation_admin_table']} 
                 SET trans_value = :value, trans_label = :label, trans_active = :active, updated_at = NOW()
                 WHERE trans_key = :key AND lang_code = :lang",
                [
                    ':value' => $trans_value,
                    ':label' => $label,
                    ':active' => $active,
                    ':key' => $key,
                    ':lang' => $lang_code
                ]
            );
        } else {
            // INSERT
            sql_pdo_query(
                "INSERT INTO {$g5['translation_admin_table']} 
                 (trans_key, lang_code, trans_value, trans_label, trans_active, created_at, updated_at)
                 VALUES (:key, :lang, :value, :label, :active, NOW(), NOW())",
                [
                    ':key' => $key,
                    ':lang' => $lang_code,
                    ':value' => $trans_value,
                    ':label' => $label,
                    ':active' => $active
                ]
            );
        }
    }
    
    return true;
}

/**
 * 테마 위젯 번역 저장
 * @param string $theme_name 테마 이름
 * @param string $widget_name 위젯 이름
 * @param string $key 번역 키
 * @param array $translations 언어별 번역
 * @return bool 성공 여부
 */
function save_theme_widget_translation($theme_name, $widget_name, $key, $translations) {
    global $g5;
    
    foreach ($translations as $lang_code => $trans_value) {
        $lang_code = trim($lang_code);
        if (!$lang_code) continue;
        
        $exists = sql_pdo_fetch(
            "SELECT id FROM {$g5['translation_theme_table']} 
             WHERE theme_name = :theme AND widget_name = :widget 
             AND trans_key = :key AND lang_code = :lang LIMIT 1",
            [':theme' => $theme_name, ':widget' => $widget_name, ':key' => $key, ':lang' => $lang_code]
        );
        
        if ($exists) {
            sql_pdo_query(
                "UPDATE {$g5['translation_theme_table']} 
                 SET trans_value = :value, updated_at = NOW()
                 WHERE theme_name = :theme AND widget_name = :widget 
                 AND trans_key = :key AND lang_code = :lang",
                [
                    ':value' => $trans_value,
                    ':theme' => $theme_name,
                    ':widget' => $widget_name,
                    ':key' => $key,
                    ':lang' => $lang_code
                ]
            );
        } else {
            sql_pdo_query(
                "INSERT INTO {$g5['translation_theme_table']} 
                 (theme_name, widget_name, trans_key, lang_code, trans_value, created_at, updated_at)
                 VALUES (:theme, :widget, :key, :lang, :value, NOW(), NOW())",
                [
                    ':theme' => $theme_name,
                    ':widget' => $widget_name,
                    ':key' => $key,
                    ':lang' => $lang_code,
                    ':value' => $trans_value
                ]
            );
        }
    }
    
    return true;
}

/**
 * Shop 번역 저장
 * @param string $section 섹션
 * @param string $key 번역 키
 * @param array $translations 언어별 번역
 * @return bool 성공 여부
 */
function save_shop_translation($section, $key, $translations) {
    global $g5;
    
    foreach ($translations as $lang_code => $trans_value) {
        $lang_code = trim($lang_code);
        if (!$lang_code) continue;
        
        $exists = sql_pdo_fetch(
            "SELECT id FROM {$g5['translation_shop_table']} 
             WHERE section = :section AND trans_key = :key AND lang_code = :lang LIMIT 1",
            [':section' => $section, ':key' => $key, ':lang' => $lang_code]
        );
        
        if ($exists) {
            sql_pdo_query(
                "UPDATE {$g5['translation_shop_table']} 
                 SET trans_value = :value, updated_at = NOW()
                 WHERE section = :section AND trans_key = :key AND lang_code = :lang",
                [
                    ':value' => $trans_value,
                    ':section' => $section,
                    ':key' => $key,
                    ':lang' => $lang_code
                ]
            );
        } else {
            sql_pdo_query(
                "INSERT INTO {$g5['translation_shop_table']} 
                 (section, trans_key, lang_code, trans_value, created_at, updated_at)
                 VALUES (:section, :key, :lang, :value, NOW(), NOW())",
                [
                    ':section' => $section,
                    ':key' => $key,
                    ':lang' => $lang_code,
                    ':value' => $trans_value
                ]
            );
        }
    }
    
    return true;
}

/**
 * 지원 언어 목록
 * @return array [lang_code => lang_name]
 */
function get_supported_languages() {
    return [
        'ko' => '한국어',
        'en' => 'English',
        'ja' => '日本語',
        'zh' => '中文',
        'es' => 'Español',
        'fr' => 'Français',
        'de' => 'Deutsch',
        'ru' => 'Русский'
    ];
}

/**
 * 번역 키 목록 가져오기 (Admin)
 * @param int $offset 페이지 오프셋
 * @param int $limit 페이지 크기
 * @return array 번역 항목들
 */
function get_translation_keys($offset = 0, $limit = 20) {
    global $g5;
    
    $result = sql_pdo_query(
        "SELECT DISTINCT trans_key FROM {$g5['translation_admin_table']} 
         ORDER BY trans_key
         LIMIT :offset, :limit",
        [':offset' => (int)$offset, ':limit' => (int)$limit]
    );
    
    $keys = [];
    while ($row = sql_fetch_array($result)) {
        $keys[] = $row['trans_key'];
    }
    
    return $keys;
}

/**
 * 번역 항목 총 개수
 * @param string $context 컨텍스트 (admin|theme|shop)
 * @return int
 */
function get_translation_count($context = 'admin') {
    global $g5;
    
    $table = $context === 'admin' ? $g5['translation_admin_table'] :
             ($context === 'theme' ? $g5['translation_theme_table'] :
              $g5['translation_shop_table']);
    
    $result = sql_pdo_fetch("SELECT COUNT(*) AS cnt FROM $table");
    
    return $result['cnt'] ?? 0;
}

/**
 * 테이블 초기화 확인 및 생성
 */
function init_translation_tables() {
    global $g5;
    
    // DB 연결 확인
    if (!isset($g5['connect_db']) || !$g5['connect_db']) {
        return false;  // DB 연결 전이면 스킵
    }
    
    // Admin 번역 테이블
    if (!isset($g5['translation_admin_table'])) {
        $g5['translation_admin_table'] = G5_TABLE_PREFIX . 'translation_admin';
    }
    
    $check = sql_pdo_fetch(
        "SELECT table_name FROM information_schema.tables 
         WHERE table_schema = DATABASE() AND table_name = :tbl",
        [':tbl' => $g5['translation_admin_table']]
    );
    
    if (!$check) {
        sql_pdo_query(
            "CREATE TABLE {$g5['translation_admin_table']} (
                id INT PRIMARY KEY AUTO_INCREMENT,
                trans_key VARCHAR(255) NOT NULL,
                lang_code VARCHAR(10) NOT NULL DEFAULT 'ko',
                trans_value LONGTEXT NOT NULL,
                trans_label VARCHAR(255),
                trans_active TINYINT DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_admin_key_lang (trans_key, lang_code),
                KEY idx_lang (lang_code),
                KEY idx_active (trans_active)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    
    // Theme Widget 번역 테이블
    if (!isset($g5['translation_theme_table'])) {
        $g5['translation_theme_table'] = G5_TABLE_PREFIX . 'translation_theme';
    }
    
    $check = sql_pdo_fetch(
        "SELECT table_name FROM information_schema.tables 
         WHERE table_schema = DATABASE() AND table_name = :tbl",
        [':tbl' => $g5['translation_theme_table']]
    );
    
    if (!$check) {
        sql_pdo_query(
            "CREATE TABLE {$g5['translation_theme_table']} (
                id INT PRIMARY KEY AUTO_INCREMENT,
                theme_name VARCHAR(255) NOT NULL,
                widget_name VARCHAR(255) NOT NULL,
                trans_key VARCHAR(255) NOT NULL,
                lang_code VARCHAR(10) NOT NULL DEFAULT 'ko',
                trans_value LONGTEXT NOT NULL,
                trans_active TINYINT DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_theme_widget_key (theme_name, widget_name, trans_key, lang_code),
                KEY idx_theme (theme_name),
                KEY idx_widget (widget_name),
                KEY idx_lang (lang_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    
    // Shop 번역 테이블
    if (!isset($g5['translation_shop_table'])) {
        $g5['translation_shop_table'] = G5_TABLE_PREFIX . 'translation_shop';
    }
    
    $check = sql_pdo_fetch(
        "SELECT table_name FROM information_schema.tables 
         WHERE table_schema = DATABASE() AND table_name = :tbl",
        [':tbl' => $g5['translation_shop_table']]
    );
    
    if (!$check) {
        sql_pdo_query(
            "CREATE TABLE {$g5['translation_shop_table']} (
                id INT PRIMARY KEY AUTO_INCREMENT,
                section VARCHAR(50) NOT NULL DEFAULT 'payment',
                trans_key VARCHAR(255) NOT NULL,
                lang_code VARCHAR(10) NOT NULL DEFAULT 'ko',
                trans_value LONGTEXT NOT NULL,
                trans_active TINYINT DEFAULT 1,
                created_at DATETIME DEFAULT CURRENT_TIMESTAMP,
                updated_at DATETIME DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
                UNIQUE KEY uk_shop_section_key (section, trans_key, lang_code),
                KEY idx_section (section),
                KEY idx_lang (lang_code)
            ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci"
        );
    }
    
    return true;
}

// 지연 초기화 (필요할 때만) - common.php 에서 명시적으로 호출됨
if (!defined('_GNUBOARD_TRANSLATION_INIT_')) {
    define('_GNUBOARD_TRANSLATION_INIT_', true);
    // 자동 초기화는 하지 않음 (init_translation_tables()를 필요할 때만 호출)
}

?>
