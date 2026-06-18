<?php
/*
 * /admin/seo_sitemap — Sitemap.xml / Robots.txt / llms.txt 관리
 * 원본 admin 패턴 완전 준수
 */
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100620';
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Location: '.G5_ADMIN_URL, true, 302);
    exit;
}

require_once __DIR__.'/admin.lib.php';

// DB에서 설정 로드
$config = sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");

// 파일 존재 여부 & 크기
$sitemap_path  = G5_PATH.'/sitemap.xml';
$robots_path   = G5_PATH.'/robots.txt';
$llms_path     = G5_PATH.'/llms.txt';

$sitemap_info = file_exists($sitemap_path)
    ? ['exists' => true, 'size' => filesize($sitemap_path), 'time' => filemtime($sitemap_path)]
    : ['exists' => false];
$robots_info  = file_exists($robots_path)
    ? ['exists' => true, 'size' => filesize($robots_path),  'time' => filemtime($robots_path)]
    : ['exists' => false];
$llms_info    = file_exists($llms_path)
    ? ['exists' => true, 'size' => filesize($llms_path),    'time' => filemtime($llms_path)]
    : ['exists' => false];

// sitemap URL 개수 추정
$sitemap_url_count = 0;
if ($sitemap_info['exists']) {
    $content = file_get_contents($sitemap_path);
    $sitemap_url_count = substr_count($content, '<url>');
}

$g5['title'] = 'Sitemap / Robots.txt 관리';
admin_layout_start($g5['title'], 'seo_sitemap');
?>
<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
<header class="flex flex-wrap items-center gap-3 mb-5">
    <h2 class="text-xl font-bold tracking-tight"><?php echo get_text($g5['title']) ?></h2>
    <div class="ml-auto flex gap-2">
        <a href="<?php echo G5_ADMIN_URL ?>/seo_form"
           class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg border text-xs font-medium"
           style="border-color:var(--admin-primary-200);color:var(--admin-primary-700);text-decoration:none;">
            ← SEO 설정으로
        </a>
        <a href="<?php echo G5_ADMIN_URL ?>/seo_form#anc_analytics"
           class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg border text-xs font-medium"
           style="border-color:var(--admin-primary-200);color:var(--admin-primary-700);text-decoration:none;">
            방문자 분석
        </a>
    </div>
</header>

<div class="legacy-admin-content space-y-6">

    <!-- 파일 상태 카드 -->
    <div style="display:grid;grid-template-columns:repeat(auto-fit,minmax(240px,1fr));gap:1rem;">
        <?php
        $file_cards = [
            [
                'title'  => 'sitemap.xml',
                'icon'   => '<polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/>',
                'color'  => '#4f46e5',
                'bg'     => 'rgba(79,70,229,.08)',
                'info'   => $sitemap_info,
                'url'    => G5_URL.'/sitemap.xml',
                'count'  => $sitemap_url_count.' 개 URL',
                'action' => 'gen_sitemap',
                'btn'    => 'sitemap 생성',
            ],
            [
                'title'  => 'robots.txt',
                'icon'   => '<path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>',
                'color'  => '#10b981',
                'bg'     => 'rgba(16,185,129,.08)',
                'info'   => $robots_info,
                'url'    => G5_URL.'/robots.txt',
                'count'  => '',
                'action' => 'gen_robots',
                'btn'    => 'robots.txt 생성',
            ],
            [
                'title'  => 'llms.txt',
                'icon'   => '<circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/>',
                'color'  => '#f59e0b',
                'bg'     => 'rgba(245,158,11,.08)',
                'info'   => $llms_info,
                'url'    => G5_URL.'/llms.txt',
                'count'  => 'AI 크롤러 안내',
                'action' => 'view_llms',
                'btn'    => 'SEO 설정에서 편집',
                'link'   => G5_ADMIN_URL.'/seo_form#anc_geo',
            ],
        ];
        foreach ($file_cards as $card): ?>
        <div style="background:#fff;border:1px solid #e2e8f0;border-radius:.75rem;padding:1.25rem;box-shadow:0 1px 3px rgba(0,0,0,.06);">
            <div style="display:flex;align-items:center;gap:.75rem;margin-bottom:.75rem;">
                <div style="width:2.25rem;height:2.25rem;border-radius:.5rem;display:flex;align-items:center;justify-content:center;background:<?php echo $card['bg'] ?>;">
                    <svg width="16" height="16" viewBox="0 0 24 24" fill="none"
                         stroke="<?php echo $card['color'] ?>" stroke-width="2"
                         stroke-linecap="round" stroke-linejoin="round">
                        <?php echo $card['icon'] ?>
                    </svg>
                </div>
                <div>
                    <div style="font-weight:700;font-size:.875rem;color:#1e293b;"><?php echo $card['title'] ?></div>
                    <?php if ($card['count']): ?>
                    <div style="font-size:.75rem;color:#64748b;"><?php echo $card['count'] ?></div>
                    <?php endif; ?>
                </div>
                <div style="margin-left:auto;">
                    <?php if ($card['info']['exists']): ?>
                    <span style="display:inline-flex;align-items:center;gap:.25rem;padding:.2rem .5rem;background:rgba(16,185,129,.1);color:#10b981;border-radius:9999px;font-size:.6875rem;font-weight:600;">
                        ● 존재
                    </span>
                    <?php else: ?>
                    <span style="display:inline-flex;align-items:center;gap:.25rem;padding:.2rem .5rem;background:rgba(239,68,68,.1);color:#ef4444;border-radius:9999px;font-size:.6875rem;font-weight:600;">
                        ○ 없음
                    </span>
                    <?php endif; ?>
                </div>
            </div>
            <?php if ($card['info']['exists']): ?>
            <div style="font-size:.75rem;color:#94a3b8;margin-bottom:.75rem;">
                크기: <?php echo number_format($card['info']['size'] / 1024, 1) ?>KB &nbsp;·&nbsp;
                수정: <?php echo date('Y-m-d H:i', $card['info']['time']) ?>
            </div>
            <?php endif; ?>
            <div style="display:flex;gap:.5rem;flex-wrap:wrap;">
                <?php if (!empty($card['link'])): ?>
                <a href="<?php echo htmlspecialchars($card['link'], ENT_QUOTES) ?>"
                   class="btn_frmline" style="font-size:.75rem;padding:.3rem .75rem;text-decoration:none;">
                    <?php echo $card['btn'] ?>
                </a>
                <?php elseif ($card['action'] !== 'view_llms'): ?>
                <button type="button"
                        onclick="doFileAction('<?php echo $card['action'] ?>', this)"
                        class="btn_frmline" style="font-size:.75rem;padding:.3rem .75rem;">
                    <?php echo $card['btn'] ?>
                </button>
                <?php endif; ?>
                <?php if ($card['info']['exists']): ?>
                <a href="<?php echo htmlspecialchars($card['url'], ENT_QUOTES) ?>"
                   target="_blank" class="btn_frmline"
                   style="font-size:.75rem;padding:.3rem .75rem;text-decoration:none;">
                    보기 →
                </a>
                <?php endif; ?>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- Sitemap 설정 폼 -->
    <form name="fsitemapform" id="fsitemapform" method="post"
          action="<?php echo G5_ADMIN_URL ?>/seo_form_update"
          onsubmit="return confirm('설정을 저장하시겠습니까?');">
        <input type="hidden" name="token" value="<?php echo get_admin_token() ?>">
        <!-- seo_form 필드 보존 (빈 값으로 덮어쓰지 않도록 hidden으로 기존 값 전달) -->
        <?php
        $preserve = [
            'cf_seo_title','cf_seo_description','cf_seo_keywords','cf_seo_author','cf_seo_canonical',
            'cf_aeo_brand','cf_aeo_description','cf_aeo_keywords','cf_aeo_schema_org','cf_aeo_faq','cf_aeo_howto',
            'cf_geo_summary','cf_geo_keywords','cf_geo_entity','cf_geo_llms_txt',
            'cf_google_search_key','cf_google_analytics','cf_bing_verify_key',
            'cf_naver_site_key','cf_naver_analytics','cf_kakao_pixel_key','cf_daum_verify_key',
        ];
        foreach ($preserve as $k):
        ?>
        <input type="hidden" name="<?php echo $k ?>" value="<?php echo htmlspecialchars($config[$k] ?? '', ENT_QUOTES, 'UTF-8') ?>">
        <?php endforeach; ?>

        <h2 class="h2_frm">Sitemap.xml 자동 생성 설정</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>Sitemap 설정</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row">Sitemap 사용</th>
                    <td>
                        <label>
                            <input type="checkbox" name="cf_sitemap_use" value="1"
                                   <?php echo !empty($config['cf_sitemap_use']) ? 'checked' : '' ?>>
                            sitemap.xml 자동 생성 사용
                        </label>
                        <p class="small" style="color:#64748b;font-size:.8125rem;margin-top:.25rem;">
                            게시물 등록 시 sitemap.xml을 자동으로 갱신합니다.
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_sitemap_changefreq">변경 빈도</label></th>
                    <td>
                        <select name="cf_sitemap_changefreq" id="cf_sitemap_changefreq" class="frm_input">
                            <?php
                            $freqs = ['always'=>'항상','hourly'=>'매시간','daily'=>'매일','weekly'=>'매주','monthly'=>'매월','yearly'=>'매년','never'=>'변경없음'];
                            foreach ($freqs as $val => $label): ?>
                            <option value="<?php echo $val ?>" <?php echo ($config['cf_sitemap_changefreq'] ?? 'weekly') === $val ? 'selected' : '' ?>>
                                <?php echo $label ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_sitemap_priority">기본 우선순위</label></th>
                    <td>
                        <select name="cf_sitemap_priority" id="cf_sitemap_priority" class="frm_input">
                            <?php foreach (['0.1','0.2','0.3','0.4','0.5','0.6','0.7','0.8','0.9','1.0'] as $p): ?>
                            <option value="<?php echo $p ?>" <?php echo ($config['cf_sitemap_priority'] ?? '0.8') === $p ? 'selected' : '' ?>>
                                <?php echo $p ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                        <span style="font-size:.8125rem;color:#64748b;margin-left:.5rem;">0.1(낮음) ~ 1.0(높음)</span>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>

        <h2 class="h2_frm">robots.txt 추가 규칙</h2>
        <div class="tbl_frm01 tbl_wrap">
            <table>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_robots_extra">추가 차단/허용 규칙</label></th>
                    <td>
                        <textarea name="cf_robots_extra" id="cf_robots_extra"
                                  class="frm_input" rows="6"
                                  style="width:100%;max-width:560px;font-family:monospace;font-size:.8rem;"><?php echo htmlspecialchars(stripslashes($config['cf_robots_extra'] ?? ''), ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;font-size:.8125rem;margin-top:.25rem;">
                            기본 규칙 아래에 추가됩니다. 예: <code>Disallow: /private/</code>
                        </p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>

        <div style="display:flex;gap:.75rem;align-items:center;flex-wrap:wrap;margin-top:1rem;">
            <input type="submit" value="설정 저장" class="btn_submit">
            <button type="button" onclick="doFileAction('gen_sitemap')" class="btn_frmline">
                sitemap.xml 지금 생성
            </button>
            <button type="button" onclick="doFileAction('gen_robots')" class="btn_frmline">
                robots.txt 지금 생성
            </button>
        </div>
    </form>

    <!-- 미리보기 -->
    <div>
        <h2 class="h2_frm">파일 미리보기</h2>
        <div style="display:flex;gap:.5rem;margin-bottom:.75rem;flex-wrap:wrap;">
            <button type="button" onclick="previewFile('sitemap')" class="btn_frmline" style="font-size:.8125rem;">sitemap.xml 미리보기</button>
            <button type="button" onclick="previewFile('robots')"  class="btn_frmline" style="font-size:.8125rem;">robots.txt 미리보기</button>
        </div>
        <div id="file-preview"
             style="background:#0f172a;color:#e2e8f0;border-radius:.5rem;padding:1rem;
                    font-family:monospace;font-size:.8rem;white-space:pre-wrap;
                    max-height:300px;overflow:auto;display:none;"></div>
    </div>

</div><!-- /.legacy-admin-content -->

<script>
var ADMIN_URL  = <?php echo json_encode(G5_ADMIN_URL) ?>;
var SITE_URL   = <?php echo json_encode(G5_URL) ?>;
var AJAX_TOKEN = <?php echo json_encode(get_admin_token()) ?>;

function doFileAction(action, btn) {
    if (btn) btn.disabled = true;
    fetch(ADMIN_URL + '/seo_ajax', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'action='+encodeURIComponent(action)+'&token='+encodeURIComponent(AJAX_TOKEN)
    })
    .then(function(r){ return r.json(); })
    .then(function(d) {
        if (btn) btn.disabled = false;
        if (d.ok) {
            var msg = '생성 완료: ' + d.path;
            if (d.count) msg += ' (' + d.count + ')';
            alert(msg);
            location.reload();
        } else {
            alert('오류: ' + d.msg);
        }
    })
    .catch(function(e) {
        if (btn) btn.disabled = false;
        alert('서버 통신 오류: ' + e.message);
    });
}

function previewFile(type) {
    var url = type === 'sitemap' ? SITE_URL + '/sitemap.xml' : SITE_URL + '/robots.txt';
    fetch(url)
    .then(function(r) {
        if (!r.ok) throw new Error('파일 없음 (HTTP ' + r.status + ')');
        return r.text();
    })
    .then(function(text) {
        var el = document.getElementById('file-preview');
        el.textContent = text.length > 5000 ? text.substring(0, 5000) + '\n... (이하 생략)' : text;
        el.style.display = 'block';
        el.scrollIntoView({behavior:'smooth', block:'nearest'});
    })
    .catch(function(e) {
        alert(e.message || '파일을 불러올 수 없습니다.');
    });
}
</script>
</main>
<?php admin_layout_end(); ?>
