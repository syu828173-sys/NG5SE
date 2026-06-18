<?php
/*
 * /admin/seo_ajax — SEO 관련 AJAX 처리
 * - llms.txt 저장
 * - sitemap.xml 즉시 생성
 * - robots.txt 즉시 생성
 * - 방문자 통계 데이터 반환
 */
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100600';
require_once __DIR__.'/_common.php';
admin_require_login();

if ($is_admin !== 'super') {
    http_response_code(403);
    header('Content-Type: application/json; charset=utf-8');
    echo json_encode(['ok' => false, 'msg' => '권한 없음']);
    exit;
}

// CSRF 검증
require_once __DIR__.'/admin.lib.php';
// AJAX CSRF 검증 — check_admin_token() 은 die()로 종료해버리므로 AJAX용 직접 검증
$_token = $_POST['token'] ?? $_GET['token'] ?? '';
if (!check_admin_token_safe($_token)) {
    http_response_code(403);
    echo json_encode(['ok' => false, 'msg' => 'CSRF 토큰 오류']);
    exit;
}

header('Content-Type: application/json; charset=utf-8');

$action = trim($_POST['action'] ?? $_GET['action'] ?? '');


/**
 * AJAX용 CSRF 토큰 검증 — die() 없이 bool 반환
 */
if (!function_exists('check_admin_token_safe')) {
    function check_admin_token_safe(string $token): bool {
        $stored = $_SESSION['admin_token'] ?? '';
        if (!$stored || !$token) return false;
        return hash_equals($stored, $token);
    }
}

switch ($action) {

    // ── llms.txt 저장 ──
    case 'save_llms':
        $content = $_POST['content'] ?? '';
        $path    = G5_PATH.'/llms.txt';
        if (file_put_contents($path, $content) !== false) {
            echo json_encode(['ok' => true, 'path' => '/llms.txt']);
        } else {
            echo json_encode(['ok' => false, 'msg' => '파일 쓰기 실패. data/ 디렉토리 권한을 확인하세요.']);
        }
        break;

    // ── sitemap.xml 즉시 생성 ──
    case 'gen_sitemap':
        $result = _seo_generate_sitemap();
        echo json_encode($result);
        break;

    // ── robots.txt 즉시 생성 ──
    case 'gen_robots':
        $result = _seo_generate_robots();
        echo json_encode($result);
        break;

    // ── 방문자 분석 데이터 반환 ──
    case 'analytics':
        $days = max(7, min(90, (int)($_GET['days'] ?? 30)));
        echo json_encode(_seo_get_analytics($days));
        break;

    default:
        http_response_code(400);
        echo json_encode(['ok' => false, 'msg' => '알 수 없는 action']);
}
exit;

/* ═══════════════════════════════════════════════════════
   sitemap.xml 생성 함수
═══════════════════════════════════════════════════════ */
function _seo_generate_sitemap(): array {
    global $g5, $config;

    $config = $config ?: sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");
    $base   = rtrim(G5_URL, '/');
    $freq   = $config['cf_sitemap_changefreq'] ?? 'weekly';
    $pri    = $config['cf_sitemap_priority']   ?? '0.8';
    $today  = date('Y-m-d');

    $urls   = [];

    // 1) 홈
    $urls[] = ['loc' => $base.'/', 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '1.0'];

    // 2) 게시판 목록 페이지
    $boards = sql_query("SELECT bo_table, bo_subject FROM {$g5['board_table']} WHERE bo_use_list = 1 ORDER BY bo_order ASC");
    while ($bo = sql_fetch_array($boards)) {
        $urls[] = [
            'loc'        => $base.'/board/'.htmlspecialchars($bo['bo_table'], ENT_XML1),
            'lastmod'    => $today,
            'changefreq' => $freq,
            'priority'   => '0.7',
        ];
    }

    // 3) 게시물 (최근 500개, g5_board_new 활용)
    $writes = sql_query(
        "SELECT n.bo_table, n.wr_id, n.bn_datetime
         FROM {$g5['board_new_table']} n
         ORDER BY n.bn_datetime DESC LIMIT 500"
    );
    while ($w = sql_fetch_array($writes)) {
        $lastmod = substr($w['bn_datetime'], 0, 10);
        $urls[] = [
            'loc'        => $base.'/board/'.htmlspecialchars($w['bo_table'], ENT_XML1).'/'.intval($w['wr_id']),
            'lastmod'    => $lastmod,
            'changefreq' => 'monthly',
            'priority'   => $pri,
        ];
    }

    // 4) 쇼핑몰 상품 (있을 경우)
    if (sql_query("SELECT it_id FROM {$g5['item_table']} LIMIT 1", false)) {
        $items = sql_query(
            "SELECT it_id, it_update FROM {$g5['item_table']}
             WHERE it_use = '1' ORDER BY it_update DESC LIMIT 200"
        );
        while ($it = sql_fetch_array($items)) {
            $lastmod = substr($it['it_update'] ?? $today, 0, 10);
            $urls[] = [
                'loc'        => $base.'/shop/item/'.htmlspecialchars($it['it_id'], ENT_XML1),
                'lastmod'    => $lastmod,
                'changefreq' => 'weekly',
                'priority'   => '0.8',
            ];
        }
    }

    // XML 생성
    $xml  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
    $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"'."\n";
    $xml .= '        xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"'."\n";
    $xml .= '        xsi:schemaLocation="http://www.sitemaps.org/schemas/sitemap/0.9'."\n";
    $xml .= '          http://www.sitemaps.org/schemas/sitemap/0.9/sitemap.xsd">'."\n";

    foreach ($urls as $u) {
        $xml .= "  <url>\n";
        $xml .= "    <loc>".htmlspecialchars($u['loc'], ENT_XML1)."</loc>\n";
        $xml .= "    <lastmod>{$u['lastmod']}</lastmod>\n";
        $xml .= "    <changefreq>{$u['changefreq']}</changefreq>\n";
        $xml .= "    <priority>{$u['priority']}</priority>\n";
        $xml .= "  </url>\n";
    }
    $xml .= '</urlset>';

    $path = G5_PATH.'/sitemap.xml';
    if (file_put_contents($path, $xml) !== false) {
        return ['ok' => true, 'path' => '/sitemap.xml', 'count' => count($urls)];
    }
    return ['ok' => false, 'msg' => '파일 쓰기 실패. 루트 디렉토리 권한을 확인하세요.'];
}

/* ═══════════════════════════════════════════════════════
   robots.txt 생성 함수
═══════════════════════════════════════════════════════ */
function _seo_generate_robots(): array {
    global $g5, $config;

    $config = $config ?: sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");
    $base   = rtrim(G5_URL, '/');

    $robots  = "User-agent: *\n";
    $robots .= "Allow: /\n";
    $robots .= "\n";
    $robots .= "# Admin 접근 차단\n";
    $robots .= "Disallow: /admin/\n";
    $robots .= "Disallow: /adm/\n";
    $robots .= "Disallow: /app/\n";
    $robots .= "Disallow: /data/\n";
    $robots .= "Disallow: /extend/\n";
    $robots .= "\n";
    $robots .= "# 중복 쿼리스트링 차단\n";
    $robots .= "Disallow: /*?*sca=\n";
    $robots .= "Disallow: /*?*page=\n";
    $robots .= "\n";
    $robots .= "# 검색엔진 Sitemap\n";
    $robots .= "Sitemap: {$base}/sitemap.xml\n";
    $robots .= "\n";
    $robots .= "# 생성: ".date('Y-m-d H:i:s')."\n";

    // 사용자 추가 규칙
    if (!empty($config['cf_robots_extra'])) {
        $robots .= "\n# 사용자 추가 규칙\n";
        $robots .= stripslashes($config['cf_robots_extra'])."\n";
    }

    $path = G5_PATH.'/robots.txt';
    if (file_put_contents($path, $robots) !== false) {
        return ['ok' => true, 'path' => '/robots.txt'];
    }
    return ['ok' => false, 'msg' => '파일 쓰기 실패. 루트 디렉토리 권한을 확인하세요.'];
}

/* ═══════════════════════════════════════════════════════
   방문자 분석 데이터 반환
   - g5_visit / g5_board_new 조합
═══════════════════════════════════════════════════════ */
function _seo_get_analytics(int $days): array {
    global $g5;

    $dates = [];
    for ($i = $days - 1; $i >= 0; $i--) {
        $dates[] = date('Y-m-d', strtotime("-{$i} days"));
    }

    // 방문자 수 (g5_visit)
    $visit_data = [];
    if (sql_query("SELECT vi_id FROM {$g5['visit_table']} LIMIT 1", false)) {
        $res = sql_query(
            "SELECT LEFT(vi_date, 10) AS d, COUNT(*) AS cnt
             FROM {$g5['visit_table']}
             WHERE vi_date >= :start
             GROUP BY d ORDER BY d ASC",
            false,
            [':start' => $dates[0].' 00:00:00']
        );
        while ($r = sql_fetch_array($res)) {
            $visit_data[$r['d']] = (int)$r['cnt'];
        }
    }

    // 게시물 수 (g5_board_new)
    $post_data = [];
    $res2 = sql_query(
        "SELECT LEFT(bn_datetime, 10) AS d, COUNT(*) AS cnt
         FROM {$g5['board_new_table']}
         WHERE bn_datetime >= :start
         GROUP BY d ORDER BY d ASC",
        false,
        [':start' => $dates[0].' 00:00:00']
    );
    while ($r = sql_fetch_array($res2)) {
        $post_data[$r['d']] = (int)$r['cnt'];
    }

    // 가입 수 (g5_member)
    $join_data = [];
    $res3 = sql_query(
        "SELECT LEFT(mb_datetime, 10) AS d, COUNT(*) AS cnt
         FROM {$g5['member_table']}
         WHERE mb_datetime >= :start
         GROUP BY d ORDER BY d ASC",
        false,
        [':start' => $dates[0].' 00:00:00']
    );
    while ($r = sql_fetch_array($res3)) {
        $join_data[$r['d']] = (int)$r['cnt'];
    }

    // SEO 연관 지표 — 검색 유입 추정 (쿼리스트링 s= 포함 방문자)
    $search_data = [];
    if (sql_query("SELECT vi_id FROM {$g5['visit_table']} LIMIT 1", false)) {
        $res4 = sql_query(
            "SELECT LEFT(vi_date, 10) AS d, COUNT(*) AS cnt
             FROM {$g5['visit_table']}
             WHERE vi_date >= :start AND vi_referer LIKE '%google%'
             GROUP BY d ORDER BY d ASC",
            false,
            [':start' => $dates[0].' 00:00:00']
        );
        while ($r = sql_fetch_array($res4)) {
            $search_data[$r['d']] = (int)$r['cnt'];
        }
    }

    // 배열 합치기
    $result = [];
    foreach ($dates as $d) {
        $result[] = [
            'date'    => $d,
            'label'   => substr($d, 5),  // MM-DD
            'visit'   => $visit_data[$d]  ?? 0,
            'post'    => $post_data[$d]   ?? 0,
            'join'    => $join_data[$d]   ?? 0,
            'seo'     => $search_data[$d] ?? 0,
        ];
    }

    return ['ok' => true, 'data' => $result, 'days' => $days];
}
