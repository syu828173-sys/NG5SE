<?php
/*
 * extend/seo.extend.php — SEO/AEO/GEO 메타태그 자동 삽입 + Sitemap 자동 갱신
 *
 * g5se 버전 업데이트에 완전 독립:
 *  - 테마 파일 수정 없음
 *  - admin/ 파일 수정 없음
 *  - add_event('head') 훅으로 <head> 에 자동 삽입
 *  - add_event('admin_seo_form_update') 로 관리자 저장 시 sitemap 자동 갱신
 *  - add_event('write_update_after') 로 게시물 등록 시 sitemap 자동 갱신
 *
 * 설치: 이 파일을 /extend/seo.extend.php 에 복사하면 자동 로드됨
 *       .htaccess 가 extend/ 내 직접 HTTP 접근을 차단하므로 보안 안전
 */
if (!defined('_GNUBOARD_')) exit;

/* ───────────────────────────────────────────────
   1. 전역 <head> 에 SEO/AEO/GEO 메타태그 삽입
─────────────────────────────────────────────── */
add_event('head', function () {
    global $config, $board, $write;

    // $config 미로드 방어
    if (empty($config)) return;

    // ── SEO 기본 메타 ──
    $site_title  = get_text($config['cf_title'] ?? '');
    $seo_title   = get_text($config['cf_seo_title'] ?? $site_title);
    $seo_desc    = get_text($config['cf_seo_description'] ?? '');
    $seo_keywords= get_text($config['cf_seo_keywords'] ?? '');
    $seo_author  = get_text($config['cf_seo_author'] ?? $site_title);
    $canonical   = trim($config['cf_seo_canonical'] ?? '');
    if (!$canonical) $canonical = G5_URL . ($_SERVER['REQUEST_URI'] ?? '/');
    $canonical   = htmlspecialchars($canonical, ENT_QUOTES, 'UTF-8');

    // 게시물 페이지면 게시물 정보 우선 적용
    if (!empty($write['wr_subject'])) {
        $page_title = get_text($write['wr_subject']).' — '.$site_title;
        $page_desc  = mb_substr(strip_tags(get_text($write['wr_content'] ?? '')), 0, 160);
        $page_desc  = $page_desc ?: $seo_desc;
    } else {
        $page_title = $seo_title;
        $page_desc  = $seo_desc;
    }

    $page_title = htmlspecialchars($page_title, ENT_QUOTES, 'UTF-8');
    $page_desc  = htmlspecialchars($page_desc,  ENT_QUOTES, 'UTF-8');

    // ── 검색엔진 인증 키 ──
    $google_key  = trim($config['cf_google_search_key'] ?? '');
    $bing_key    = trim($config['cf_bing_verify_key']   ?? '');
    $naver_key   = trim($config['cf_naver_site_key']    ?? '');
    $daum_key    = trim($config['cf_daum_verify_key']   ?? '');

    // ── GA4 ID ──
    $ga_id       = trim($config['cf_google_analytics']  ?? '');
    $naver_aid   = trim($config['cf_naver_analytics']   ?? '');
    $kakao_pid   = trim($config['cf_kakao_pixel_key']   ?? '');

    // ── AEO Schema.org ──
    $schema_json  = stripslashes($config['cf_aeo_schema_org'] ?? '');
    $faq_json_raw = stripslashes($config['cf_aeo_faq']        ?? '[]');
    $faq_items    = json_decode($faq_json_raw, true);
    if (!is_array($faq_items)) $faq_items = [];

    // ── Open Graph 이미지 ──
    $og_image    = G5_URL.'/img/og-default.png';
    if (!empty($write['wr_1']) && is_file(G5_DATA_PATH.'/file/'.$write['bo_table'].'/'.$write['wr_1'])) {
        $og_image = G5_URL.'/data/file/'.$write['bo_table'].'/'.$write['wr_1'];
    }
    $og_image = htmlspecialchars($og_image, ENT_QUOTES, 'UTF-8');

    ob_start();
    ?>

    <!-- ════════════════════════════════════════
         SEO / AEO / GEO 자동 메타태그 — extend/seo.extend.php
    ════════════════════════════════════════ -->

    <!-- SEO 기본 메타 -->
    <meta name="description"   content="<?php echo $page_desc ?>">
    <?php if ($seo_keywords): ?>
    <meta name="keywords"      content="<?php echo htmlspecialchars($seo_keywords, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <meta name="author"        content="<?php echo htmlspecialchars($seo_author, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="robots"        content="index, follow, max-snippet:-1, max-image-preview:large, max-video-preview:-1">
    <link rel="canonical"      href="<?php echo $canonical ?>">

    <!-- Open Graph (SNS 공유) -->
    <meta property="og:type"         content="website">
    <meta property="og:url"          content="<?php echo $canonical ?>">
    <meta property="og:title"        content="<?php echo $page_title ?>">
    <meta property="og:description"  content="<?php echo $page_desc ?>">
    <meta property="og:image"        content="<?php echo $og_image ?>">
    <meta property="og:site_name"    content="<?php echo htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:locale"       content="ko_KR">

    <!-- Twitter Card -->
    <meta name="twitter:card"        content="summary_large_image">
    <meta name="twitter:title"       content="<?php echo $page_title ?>">
    <meta name="twitter:description" content="<?php echo $page_desc ?>">
    <meta name="twitter:image"       content="<?php echo $og_image ?>">

    <!-- 검색엔진 인증 -->
    <?php if ($google_key): ?>
    <meta name="google-site-verification" content="<?php echo htmlspecialchars($google_key, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if ($bing_key): ?>
    <meta name="msvalidate.01" content="<?php echo htmlspecialchars($bing_key, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if ($naver_key): ?>
    <meta name="naver-site-verification" content="<?php echo htmlspecialchars($naver_key, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>
    <?php if ($daum_key): ?>
    <meta name="daum-site-verification" content="<?php echo htmlspecialchars($daum_key, ENT_QUOTES, 'UTF-8') ?>">
    <?php endif; ?>

    <?php
    // AEO — Schema.org WebSite JSON-LD
    if ($schema_json && json_validate_g5se($schema_json)):
    ?>
    <script type="application/ld+json">
    <?php echo $schema_json ?>
    </script>
    <?php endif; ?>

    <?php
    // AEO — FAQ Schema.org JSON-LD
    if (!empty($faq_items)):
        $faq_schema = [
            '@context'   => 'https://schema.org',
            '@type'      => 'FAQPage',
            'mainEntity' => array_map(function($item) {
                return [
                    '@type'          => 'Question',
                    'name'           => $item['q'] ?? '',
                    'acceptedAnswer' => ['@type' => 'Answer', 'text' => $item['a'] ?? ''],
                ];
            }, $faq_items),
        ];
    ?>
    <script type="application/ld+json">
    <?php echo json_encode($faq_schema, JSON_UNESCAPED_UNICODE | JSON_PRETTY_PRINT) ?>
    </script>
    <?php endif; ?>

    <?php
    // ── 애널리틱스 스크립트 ──

    // Google Analytics 4
    if ($ga_id && preg_match('/^G-[A-Z0-9]+$/', $ga_id)):
    ?>
    <script async src="https://www.googletagmanager.com/gtag/js?id=<?php echo $ga_id ?>"></script>
    <script>
    window.dataLayer = window.dataLayer || [];
    function gtag(){dataLayer.push(arguments);}
    gtag('js', new Date());
    gtag('config', '<?php echo $ga_id ?>', { 'anonymize_ip': true });
    </script>
    <?php endif; ?>

    <?php
    // 네이버 애널리틱스
    if ($naver_aid && preg_match('/^[a-zA-Z0-9_\-]+$/', $naver_aid)):
    ?>
    <script type="text/javascript" src="//wcs.naver.net/wcslog.js"></script>
    <script type="text/javascript">
    if (!wcs_add) var wcs_add={};
    wcs_add["wa"] = "<?php echo $naver_aid ?>";
    if (!_nasa) var _nasa={};
    wcs.inflow("<?php echo htmlspecialchars(G5_URL, ENT_QUOTES, 'UTF-8') ?>");
    wcs_do(_nasa);
    </script>
    <?php endif; ?>

    <?php
    // 카카오 픽셀
    if ($kakao_pid && preg_match('/^[0-9]+$/', $kakao_pid)):
    ?>
    <script type="text/javascript" charset="UTF-8"
        src="//t1.daumcdn.net/kas/static/kp.js" async></script>
    <script>
    kakaoPixel('<?php echo $kakao_pid ?>').pageView();
    </script>
    <?php endif; ?>

    <!-- /.SEO/AEO/GEO 메타태그 끝 -->
    <?php
    echo ob_get_clean();
});


/* ───────────────────────────────────────────────
   2. 게시물 등록/수정 후 sitemap.xml 자동 갱신
─────────────────────────────────────────────── */
add_event('write_update_after', function ($bo_table, $wr_id, $w) {
    global $config, $g5;

    $config = $config ?: sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");
    if (empty($config['cf_sitemap_use'])) return;

    // 비동기 갱신 (응답 지연 방지) — 관리자 저장 후 백그라운드 실행
    _seo_extend_generate_sitemap($config, $g5);
});


/* ───────────────────────────────────────────────
   3. 관리자 SEO 설정 저장 후 자동 파일 갱신
─────────────────────────────────────────────── */
add_event('admin_seo_form_update', function () {
    global $config, $g5;
    $config = sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");

    // sitemap.xml 자동 생성
    _seo_extend_generate_sitemap($config, $g5);

    // robots.txt 자동 생성
    _seo_extend_generate_robots($config);
});


/* ───────────────────────────────────────────────
   4. 내부 헬퍼 함수
─────────────────────────────────────────────── */

/**
 * JSON 유효성 검사 (PHP 8.3 json_validate() 하위 호환)
 */
if (!function_exists('json_validate_g5se')) {
    function json_validate_g5se(string $json): bool {
        if (function_exists('json_validate')) return json_validate($json);
        json_decode($json);
        return json_last_error() === JSON_ERROR_NONE;
    }
}

/**
 * sitemap.xml 생성
 */
if (!function_exists('_seo_extend_generate_sitemap')) {
    function _seo_extend_generate_sitemap(array $config, array $g5): bool {
        $base  = rtrim(G5_URL, '/');
        $freq  = $config['cf_sitemap_changefreq'] ?? 'weekly';
        $pri   = $config['cf_sitemap_priority']   ?? '0.8';
        $today = date('Y-m-d');
        $urls  = [];

        // 홈
        $urls[] = ['loc' => $base.'/', 'lastmod' => $today, 'changefreq' => 'daily', 'priority' => '1.0'];

        // 게시판 목록
        $boards = sql_query("SELECT bo_table FROM `{$g5['board_table']}` WHERE bo_use_list = 1 ORDER BY bo_order ASC");
        while ($bo = sql_fetch_array($boards)) {
            $urls[] = ['loc' => $base.'/board/'.rawurlencode($bo['bo_table']), 'lastmod' => $today, 'changefreq' => $freq, 'priority' => '0.7'];
        }

        // 최근 게시물 500개
        $writes = sql_query(
            "SELECT bo_table, wr_id, LEFT(bn_datetime,10) AS dt
             FROM `{$g5['board_new_table']}` ORDER BY bn_datetime DESC LIMIT 500"
        );
        while ($w = sql_fetch_array($writes)) {
            $urls[] = ['loc' => $base.'/board/'.rawurlencode($w['bo_table']).'/'.intval($w['wr_id']),
                       'lastmod' => $w['dt'], 'changefreq' => 'monthly', 'priority' => $pri];
        }

        // 상품 (쇼핑몰)
        if (!empty($g5['item_table']) && sql_query("SELECT it_id FROM `{$g5['item_table']}` LIMIT 1", false)) {
            $items = sql_query("SELECT it_id, LEFT(it_update,10) AS dt FROM `{$g5['item_table']}` WHERE it_use='1' ORDER BY it_update DESC LIMIT 200");
            while ($it = sql_fetch_array($items)) {
                $urls[] = ['loc' => $base.'/shop/item/'.rawurlencode($it['it_id']),
                           'lastmod' => $it['dt'] ?: $today, 'changefreq' => 'weekly', 'priority' => '0.8'];
            }
        }

        // XML 생성
        $xml  = '<?xml version="1.0" encoding="UTF-8"?>'."\n";
        $xml .= '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'."\n";
        foreach ($urls as $u) {
            $xml .= "  <url>\n"
                  . "    <loc>".htmlspecialchars($u['loc'], ENT_XML1, 'UTF-8')."</loc>\n"
                  . "    <lastmod>{$u['lastmod']}</lastmod>\n"
                  . "    <changefreq>{$u['changefreq']}</changefreq>\n"
                  . "    <priority>{$u['priority']}</priority>\n"
                  . "  </url>\n";
        }
        $xml .= '</urlset>';

        return (bool)@file_put_contents(G5_PATH.'/sitemap.xml', $xml);
    }
}

/**
 * robots.txt 생성
 */
if (!function_exists('_seo_extend_generate_robots')) {
    function _seo_extend_generate_robots(array $config): bool {
        $base   = rtrim(G5_URL, '/');
        $robots = "User-agent: *\nAllow: /\n\n"
            . "Disallow: /admin/\nDisallow: /adm/\nDisallow: /app/\nDisallow: /data/\nDisallow: /extend/\n\n"
            . "Sitemap: {$base}/sitemap.xml\n\n"
            . "# Generated: ".date('Y-m-d H:i:s')."\n";

        if (!empty($config['cf_robots_extra'])) {
            $robots .= "\n".stripslashes($config['cf_robots_extra'])."\n";
        }

        return (bool)@file_put_contents(G5_PATH.'/robots.txt', $robots);
    }
}
