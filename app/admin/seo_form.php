<?php
/*
 * /admin/seo_form — SEO / AEO / GEO 설정 + 검색엔진 키 관리
 *
 * 원본 config_form.php 패턴 그대로 유지:
 *  - 같은 DB 마이그레이션 패턴 (array_key_exists 체크 후 ALTER TABLE)
 *  - 같은 CSRF 패턴 (get_admin_token / check_admin_token)
 *  - 같은 레이아웃 (admin_layout_start / admin_layout_end)
 *  - 같은 tbl_frm01 + legacy-admin-content 구조
 */
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100600';
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Location: '.G5_ADMIN_URL, true, 302);
    exit;
}

require_once __DIR__.'/admin.lib.php';

/* ── DB 마이그레이션: g5_config 에 SEO 컬럼 자동 추가 ── */
function seo_form_add_config_column_if_missing($field, $definition)
{
    global $g5;
    $exists = sql_pdo_fetch("SHOW COLUMNS FROM `{$g5['config_table']}` LIKE ?", [$field]);
    if (!$exists) {
        sql_query("ALTER TABLE `{$g5['config_table']}` ADD `$field` $definition", true);
    }
}

seo_form_add_config_column_if_missing('cf_seo_title', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_seo_description', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_seo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_seo_author', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_seo_canonical', "VARCHAR(255) NOT NULL DEFAULT ''");

seo_form_add_config_column_if_missing('cf_aeo_brand', "VARCHAR(255) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_aeo_description', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_aeo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_aeo_schema_org', "LONGTEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_aeo_faq', "LONGTEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_aeo_howto', "LONGTEXT NOT NULL");

seo_form_add_config_column_if_missing('cf_geo_summary', "LONGTEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_geo_keywords', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_geo_entity', "VARCHAR(500) NOT NULL DEFAULT ''");
seo_form_add_config_column_if_missing('cf_geo_llms_txt', "LONGTEXT NOT NULL");

seo_form_add_config_column_if_missing('cf_google_search_key', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_google_analytics', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_bing_verify_key', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_naver_site_key', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_naver_analytics', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_kakao_pixel_key', "TEXT NOT NULL");
seo_form_add_config_column_if_missing('cf_daum_verify_key', "TEXT NOT NULL");

seo_form_add_config_column_if_missing('cf_sitemap_use', "TINYINT(4) NOT NULL DEFAULT 1");
seo_form_add_config_column_if_missing('cf_sitemap_changefreq', "VARCHAR(20) NOT NULL DEFAULT 'weekly'");
seo_form_add_config_column_if_missing('cf_sitemap_priority', "VARCHAR(5) NOT NULL DEFAULT '0.8'");
seo_form_add_config_column_if_missing('cf_robots_extra', "LONGTEXT NOT NULL");

// 마이그레이션 후 config 재조회
$config = sql_fetch("SELECT * FROM {$g5['config_table']} LIMIT 1");

$g5['title'] = 'SEO / AEO / GEO 설정';
admin_layout_start($g5['title'], 'seo');
?>
<main class="seo-page flex-1 p-4 sm:p-6 lg:p-8 w-full">
<header class="flex items-center gap-3 mb-5">
    <h2 class="text-xl font-bold tracking-tight"><?php echo get_text($g5['title']) ?></h2>
    <div class="ml-auto flex gap-2">
        <a href="<?php echo G5_ADMIN_URL ?>/seo_form#anc_analytics"
           class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg border text-xs font-medium"
           style="border-color:var(--admin-primary-200);color:var(--admin-primary-700);text-decoration:none;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
            방문자 분석
        </a>
        <a href="<?php echo G5_ADMIN_URL ?>/seo_sitemap"
           class="inline-flex items-center gap-1.5 px-3 h-8 rounded-lg border text-xs font-medium"
           style="border-color:var(--admin-primary-200);color:var(--admin-primary-700);text-decoration:none;">
            <svg width="13" height="13" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><polygon points="13 2 3 14 12 14 11 22 21 10 12 10 13 2"/></svg>
            Sitemap/Robots
        </a>
    </div>
</header>

<div class="legacy-admin-content space-y-4">
<form name="fseoform" id="fseoform" method="post"
      action="<?php echo G5_ADMIN_URL ?>/seo_form_update"
      onsubmit="return fseoform_submit(this);">
    <input type="hidden" name="token" value="<?php echo get_admin_token() ?>">

    <div class="admin-floating-actions" aria-label="설정 저장">
        <input type="submit" value="설정 저장" class="btn_submit btn" accesskey="s">
    </div>

    <?php
    // 앵커 탭
    $seo_anchor = '<ul class="anchor">
        <li><a href="#anc_seo">SEO</a></li>
        <li><a href="#anc_aeo">AEO</a></li>
        <li><a href="#anc_geo">GEO</a></li>
        <li><a href="#anc_engine">검색엔진 키</a></li>
        <li><a href="#anc_analytics">애널리틱스</a></li>
    </ul>';
    ?>

    <!-- ══════════════════════════════════
         SEO — Search Engine Optimization
    ══════════════════════════════════ -->
    <section id="anc_seo">
        <h2 class="h2_frm">
            <span style="display:inline-flex;align-items:center;gap:.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--admin-primary-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
                SEO (검색엔진 최적화)
            </span>
        </h2>
        <?php echo $seo_anchor ?>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>SEO 설정</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_seo_title">SEO 타이틀</label></th>
                    <td>
                        <input type="text" name="cf_seo_title" id="cf_seo_title"
                               value="<?php echo htmlspecialchars($config['cf_seo_title'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            검색 결과에 표시되는 사이트 타이틀. 60자 이내 권장.
                            현재: <strong id="seo_title_len">0</strong>자
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_seo_description">메타 설명</label></th>
                    <td>
                        <textarea name="cf_seo_description" id="cf_seo_description"
                                  class="frm_input" rows="3" style="width:100%;max-width:560px;"><?php echo htmlspecialchars($config['cf_seo_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            검색 결과에 표시되는 설명. 160자 이내 권장.
                            현재: <strong id="seo_desc_len">0</strong>자
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_seo_keywords">SEO 키워드</label></th>
                    <td>
                        <input type="text" name="cf_seo_keywords" id="cf_seo_keywords"
                               value="<?php echo htmlspecialchars($config['cf_seo_keywords'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;"
                               placeholder="키워드1, 키워드2, 키워드3">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">쉼표로 구분. 3~5개 권장.</p>
                        <div id="seo_keyword_tags" style="display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.375rem;"></div>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_seo_author">작성자/사이트명</label></th>
                    <td>
                        <input type="text" name="cf_seo_author" id="cf_seo_author"
                               value="<?php echo htmlspecialchars($config['cf_seo_author'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:300px;">
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_seo_canonical">Canonical URL</label></th>
                    <td>
                        <input type="text" name="cf_seo_canonical" id="cf_seo_canonical"
                               value="<?php echo htmlspecialchars($config['cf_seo_canonical'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;"
                               placeholder="https://example.com">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">중복 URL 방지용 대표 URL. 비워두면 현재 사이트 URL 사용.</p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ══════════════════════════════════
         AEO — AI Engine Optimization
    ══════════════════════════════════ -->
    <section id="anc_aeo">
        <h2 class="h2_frm">
            <span style="display:inline-flex;align-items:center;gap:.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--admin-primary-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2a10 10 0 1 0 10 10"/><path d="M12 6v6l4 2"/><circle cx="18" cy="6" r="3"/></svg>
                AEO (AI 엔진 최적화)
            </span>
        </h2>
        <?php echo $seo_anchor ?>

        <div style="padding:.75rem 1rem;margin-bottom:1rem;background:rgba(79,70,229,.05);border:1px solid rgba(79,70,229,.15);border-radius:.5rem;font-size:.8125rem;color:#475569;">
            <strong style="color:var(--admin-primary-700);">AEO란?</strong>
            ChatGPT, Perplexity, Gemini 등 AI 검색엔진이 사이트를 정확히 이해할 수 있도록 구조화된 데이터와 브랜드 정보를 제공하는 최적화 기법입니다.
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>AEO 설정</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_aeo_brand">브랜드명</label></th>
                    <td>
                        <input type="text" name="cf_aeo_brand" id="cf_aeo_brand"
                               value="<?php echo htmlspecialchars($config['cf_aeo_brand'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:300px;">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">AI가 브랜드를 인식하는 데 사용됩니다.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_aeo_description">브랜드 설명</label></th>
                    <td>
                        <textarea name="cf_aeo_description" id="cf_aeo_description"
                                  class="frm_input" rows="3" style="width:100%;max-width:560px;"><?php echo htmlspecialchars($config['cf_aeo_description'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">AI 답변에 인용될 수 있는 브랜드 핵심 설명. 300자 이내 권장.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_aeo_keywords">AEO 핵심 키워드</label></th>
                    <td>
                        <input type="text" name="cf_aeo_keywords" id="cf_aeo_keywords"
                               value="<?php echo htmlspecialchars($config['cf_aeo_keywords'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;"
                               placeholder="AI 검색에 노출될 핵심 키워드 (쉼표 구분)">
                        <div id="aeo_keyword_tags" style="display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.375rem;"></div>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cf_aeo_schema_org">Schema.org JSON-LD</label>
                    </th>
                    <td>
                        <textarea name="cf_aeo_schema_org" id="cf_aeo_schema_org"
                                  class="frm_input" rows="8" style="width:100%;max-width:560px;font-family:monospace;font-size:.8rem;"><?php echo htmlspecialchars($config['cf_aeo_schema_org'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            &lt;script type="application/ld+json"&gt; 안에 들어갈 JSON 내용.
                            <button type="button" onclick="insertSchemaTemplate()" class="btn_frmline" style="margin-left:.5rem;padding:.2rem .5rem;font-size:.75rem;">기본 템플릿 삽입</button>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_aeo_faq">FAQ 구조화 데이터</label></th>
                    <td>
                        <div id="faq_list" style="margin-bottom:.5rem;"></div>
                        <button type="button" onclick="addFaqItem()" class="btn_frmline" style="font-size:.8125rem;">+ FAQ 추가</button>
                        <textarea name="cf_aeo_faq" id="cf_aeo_faq"
                                  class="frm_input" rows="4" style="width:100%;max-width:560px;font-family:monospace;font-size:.8rem;margin-top:.5rem;display:none;"><?php echo htmlspecialchars($config['cf_aeo_faq'] ?? '[]', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">FAQ 스키마 자동 생성. AI가 직접 답변에 활용합니다.</p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ══════════════════════════════════
         GEO — Generative Engine Optimization
    ══════════════════════════════════ -->
    <section id="anc_geo">
        <h2 class="h2_frm">
            <span style="display:inline-flex;align-items:center;gap:.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--admin-primary-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="2" y1="12" x2="22" y2="12"/><path d="M12 2a15.3 15.3 0 0 1 4 10 15.3 15.3 0 0 1-4 10 15.3 15.3 0 0 1-4-10 15.3 15.3 0 0 1 4-10z"/></svg>
                GEO (생성형 AI 최적화)
            </span>
        </h2>
        <?php echo $seo_anchor ?>

        <div style="padding:.75rem 1rem;margin-bottom:1rem;background:rgba(16,185,129,.05);border:1px solid rgba(16,185,129,.15);border-radius:.5rem;font-size:.8125rem;color:#475569;">
            <strong style="color:#10b981;">GEO란?</strong>
            Claude, GPT-4, Gemini 등 생성형 AI가 콘텐츠를 학습·인용할 때 정확한 정보를 제공하기 위한 최적화입니다. llms.txt 파일로 AI에게 사이트 안내문을 제공합니다.
        </div>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>GEO 설정</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_geo_summary">AI 학습용 요약</label></th>
                    <td>
                        <textarea name="cf_geo_summary" id="cf_geo_summary"
                                  class="frm_input" rows="5" style="width:100%;max-width:560px;"><?php echo htmlspecialchars($config['cf_geo_summary'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">AI가 사이트에 대해 답변할 때 참고할 핵심 요약. 500자 이내 권장.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_geo_keywords">GEO 키워드</label></th>
                    <td>
                        <input type="text" name="cf_geo_keywords" id="cf_geo_keywords"
                               value="<?php echo htmlspecialchars($config['cf_geo_keywords'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;"
                               placeholder="AI 생성 답변에 포함될 키워드 (쉼표 구분)">
                        <div id="geo_keyword_tags" style="display:flex;flex-wrap:wrap;gap:.25rem;margin-top:.375rem;"></div>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_geo_entity">핵심 개체(Entity)</label></th>
                    <td>
                        <input type="text" name="cf_geo_entity" id="cf_geo_entity"
                               value="<?php echo htmlspecialchars($config['cf_geo_entity'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:560px;"
                               placeholder="브랜드명, 대표 제품명, 서비스명 (쉼표 구분)">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">AI가 인식해야 할 고유 개체(사람, 장소, 제품, 조직 등)를 입력하세요.</p>
                    </td>
                </tr>
                <tr>
                    <th scope="row">
                        <label for="cf_geo_llms_txt">llms.txt 내용</label>
                    </th>
                    <td>
                        <textarea name="cf_geo_llms_txt" id="cf_geo_llms_txt"
                                  class="frm_input" rows="10" style="width:100%;max-width:560px;font-family:monospace;font-size:.8rem;"><?php echo htmlspecialchars($config['cf_geo_llms_txt'] ?? '', ENT_QUOTES, 'UTF-8') ?></textarea>
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            사이트 루트의 llms.txt 파일 내용. AI 크롤러에게 사이트를 안내합니다.
                            <button type="button" onclick="insertLlmsTemplate()" class="btn_frmline" style="margin-left:.5rem;padding:.2rem .5rem;font-size:.75rem;">기본 템플릿 삽입</button>
                            <button type="button" onclick="saveLlmsTxt()" class="btn_frmline" style="margin-left:.25rem;padding:.2rem .5rem;font-size:.75rem;">파일 저장</button>
                        </p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ══════════════════════════════════
         검색엔진 인증 키
    ══════════════════════════════════ -->
    <section id="anc_engine">
        <h2 class="h2_frm">
            <span style="display:inline-flex;align-items:center;gap:.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--admin-primary-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 2l-2 2m-7.61 7.61a5.5 5.5 0 1 1-7.778 7.778 5.5 5.5 0 0 1 7.777-7.777zm0 0L15.5 7.5m0 0l3 3L22 7l-3-3m-3.5 3.5L19 4"/></svg>
                검색엔진 인증 키
            </span>
        </h2>
        <?php echo $seo_anchor ?>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>검색엔진 인증 키</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_google_search_key">Google Search Console</label></th>
                    <td>
                        <input type="text" name="cf_google_search_key" id="cf_google_search_key"
                               value="<?php echo htmlspecialchars($config['cf_google_search_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:480px;"
                               placeholder="google-site-verification=XXXXXXXX">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            Google Search Console → 속성 추가 → HTML 태그 방식의 content 값 입력.<br>
                            저장 후 &lt;head&gt; 에 자동 삽입됩니다.
                            <a href="https://search.google.com/search-console" target="_blank" style="color:var(--admin-primary-600);">→ 바로가기</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_bing_verify_key">Bing Webmaster</label></th>
                    <td>
                        <input type="text" name="cf_bing_verify_key" id="cf_bing_verify_key"
                               value="<?php echo htmlspecialchars($config['cf_bing_verify_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:480px;"
                               placeholder="인증 메타태그 content 값">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            Bing Webmaster Tools → 내 사이트 추가 → XML 방식이 아닌 메타태그 content 값.
                            <a href="https://www.bing.com/webmasters" target="_blank" style="color:var(--admin-primary-600);">→ 바로가기</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_naver_site_key">네이버 서치어드바이저</label></th>
                    <td>
                        <input type="text" name="cf_naver_site_key" id="cf_naver_site_key"
                               value="<?php echo htmlspecialchars($config['cf_naver_site_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:480px;"
                               placeholder="인증 메타태그 content 값">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            네이버 서치어드바이저 → 사이트 추가 → HTML 태그 인증 content 값.
                            <a href="https://searchadvisor.naver.com" target="_blank" style="color:var(--admin-primary-600);">→ 바로가기</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_daum_verify_key">다음 검색등록</label></th>
                    <td>
                        <input type="text" name="cf_daum_verify_key" id="cf_daum_verify_key"
                               value="<?php echo htmlspecialchars($config['cf_daum_verify_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:100%;max-width:480px;"
                               placeholder="다음 인증 키">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            <a href="https://register.search.daum.net" target="_blank" style="color:var(--admin-primary-600);">→ 다음 검색등록 바로가기</a>
                        </p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

    <!-- ══════════════════════════════════
         애널리틱스 (분석 도구)
    ══════════════════════════════════ -->
    <section id="anc_analytics">
        <h2 class="h2_frm">
            <span style="display:inline-flex;align-items:center;gap:.5rem;">
                <svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="var(--admin-primary-600)" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"/><line x1="12" y1="20" x2="12" y2="4"/><line x1="6" y1="20" x2="6" y2="14"/></svg>
                방문자 분석 도구 연동
            </span>
        </h2>
        <?php echo $seo_anchor ?>

        <div class="tbl_frm01 tbl_wrap">
            <table>
                <caption>분석 도구 키</caption>
                <colgroup><col style="width:11rem"><col></colgroup>
                <tbody>
                <tr>
                    <th scope="row"><label for="cf_google_analytics">Google Analytics 4</label></th>
                    <td>
                        <input type="text" name="cf_google_analytics" id="cf_google_analytics"
                               value="<?php echo htmlspecialchars($config['cf_google_analytics'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:280px;"
                               placeholder="G-XXXXXXXXXX">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            GA4 측정 ID (G-로 시작). 자동으로 &lt;head&gt;에 GA 스크립트가 삽입됩니다.
                            <a href="https://analytics.google.com" target="_blank" style="color:var(--admin-primary-600);">→ 바로가기</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_naver_analytics">네이버 애널리틱스</label></th>
                    <td>
                        <input type="text" name="cf_naver_analytics" id="cf_naver_analytics"
                               value="<?php echo htmlspecialchars($config['cf_naver_analytics'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:280px;"
                               placeholder="네이버 애널리틱스 스크립트 ID">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            <a href="https://analytics.naver.com" target="_blank" style="color:var(--admin-primary-600);">→ 네이버 애널리틱스 바로가기</a>
                        </p>
                    </td>
                </tr>
                <tr>
                    <th scope="row"><label for="cf_kakao_pixel_key">카카오 픽셀</label></th>
                    <td>
                        <input type="text" name="cf_kakao_pixel_key" id="cf_kakao_pixel_key"
                               value="<?php echo htmlspecialchars($config['cf_kakao_pixel_key'] ?? '', ENT_QUOTES, 'UTF-8') ?>"
                               class="frm_input" style="width:280px;"
                               placeholder="카카오 픽셀 ID">
                        <p class="small" style="color:#64748b;margin-top:.25rem;font-size:.8125rem;">
                            <a href="https://moment.kakao.com" target="_blank" style="color:var(--admin-primary-600);">→ 카카오 모먼트 바로가기</a>
                        </p>
                    </td>
                </tr>
                </tbody>
            </table>
        </div>
    </section>

</form>
</div><!-- /.legacy-admin-content -->

<script>
// ── 글자수 카운터 ──
(function() {
    var fields = [
        {id:'cf_seo_title',    target:'seo_title_len',    max:60},
        {id:'cf_seo_description', target:'seo_desc_len', max:160},
    ];
    fields.forEach(function(f) {
        var el = document.getElementById(f.id);
        var tg = document.getElementById(f.target);
        if (!el || !tg) return;
        function update() {
            var n = el.value.length;
            tg.textContent = n;
            tg.style.color = n > f.max ? '#ff5724' : '#475569';
        }
        el.addEventListener('input', update);
        update();
    });
})();

// ── 키워드 태그 UI ──
function renderKeywordTags(inputId, tagContainerId) {
    var input = document.getElementById(inputId);
    var container = document.getElementById(tagContainerId);
    if (!input || !container) return;
    function render() {
        var keywords = input.value.split(',').map(function(k){ return k.trim(); }).filter(Boolean);
        container.innerHTML = '';
        keywords.forEach(function(kw) {
            var span = document.createElement('span');
            span.style.cssText = 'display:inline-flex;align-items:center;gap:.25rem;padding:.15rem .5rem;background:rgba(79,70,229,.1);color:var(--admin-primary-700);border-radius:9999px;font-size:.75rem;font-weight:500;';
            span.textContent = kw;
            container.appendChild(span);
        });
    }
    input.addEventListener('input', render);
    render();
}
renderKeywordTags('cf_seo_keywords',  'seo_keyword_tags');
renderKeywordTags('cf_aeo_keywords',  'aeo_keyword_tags');
renderKeywordTags('cf_geo_keywords',  'geo_keyword_tags');

// ── FAQ UI ──
var faqData = [];
try {
    var raw = document.getElementById('cf_aeo_faq').value;
    faqData = JSON.parse(raw || '[]');
} catch(e) { faqData = []; }

function renderFaqList() {
    var container = document.getElementById('faq_list');
    if (!container) return;
    container.innerHTML = '';
    faqData.forEach(function(item, idx) {
        var div = document.createElement('div');
        div.style.cssText = 'display:flex;gap:.5rem;margin-bottom:.5rem;align-items:flex-start;';
        div.innerHTML = '<div style="flex:1;">'
            + '<input type="text" placeholder="질문" value="'+escHtml(item.q||'')+'" '
            + '       style="width:100%;margin-bottom:.25rem;padding:.375rem .625rem;border:1px solid #cbd5e1;border-radius:.375rem;font-size:.8125rem;" '
            + '       onchange="faqData['+idx+'].q=this.value;syncFaqJson()">'
            + '<input type="text" placeholder="답변" value="'+escHtml(item.a||'')+'" '
            + '       style="width:100%;padding:.375rem .625rem;border:1px solid #cbd5e1;border-radius:.375rem;font-size:.8125rem;" '
            + '       onchange="faqData['+idx+'].a=this.value;syncFaqJson()">'
            + '</div>'
            + '<button type="button" onclick="removeFaq('+idx+')" style="padding:.375rem .5rem;border:1px solid #fecaca;background:#fff;color:#ef4444;border-radius:.375rem;cursor:pointer;font-size:.75rem;white-space:nowrap;flex-shrink:0;">삭제</button>';
        container.appendChild(div);
    });
    syncFaqJson();
}
function addFaqItem() {
    faqData.push({q:'',a:''});
    renderFaqList();
}
function removeFaq(idx) {
    faqData.splice(idx,1);
    renderFaqList();
}
function syncFaqJson() {
    document.getElementById('cf_aeo_faq').value = JSON.stringify(faqData, null, 2);
}
function escHtml(s) {
    return String(s).replace(/&/g,'&amp;').replace(/"/g,'&quot;').replace(/</g,'&lt;').replace(/>/g,'&gt;');
}
renderFaqList();

// ── Schema.org 기본 템플릿 ──
function insertSchemaTemplate() {
    var siteTitle = <?php echo json_encode(get_text($config['cf_title'] ?? $config['cf_seo_title'] ?? '')) ?>;
    var siteUrl   = <?php echo json_encode(G5_URL) ?>;
    var tpl = {
        "@context": "https://schema.org",
        "@type": "WebSite",
        "name": siteTitle,
        "url": siteUrl,
        "potentialAction": {
            "@type": "SearchAction",
            "target": { "@type": "EntryPoint", "urlTemplate": siteUrl + "/?s={search_term_string}" },
            "query-input": "required name=search_term_string"
        }
    };
    document.getElementById('cf_aeo_schema_org').value = JSON.stringify(tpl, null, 2);
}

// ── llms.txt 기본 템플릿 ──
function insertLlmsTemplate() {
    var siteTitle = <?php echo json_encode(get_text($config['cf_title'] ?? '')) ?>;
    var siteUrl   = <?php echo json_encode(G5_URL) ?>;
    var tpl = '# ' + siteTitle + '\n'
        + '> ' + (document.getElementById('cf_geo_summary').value || siteTitle + ' 공식 사이트') + '\n\n'
        + '## 사이트 정보\n\n'
        + '- URL: ' + siteUrl + '\n'
        + '- Sitemap: ' + siteUrl + '/sitemap.xml\n\n'
        + '## 중요 페이지\n\n'
        + '- [홈](' + siteUrl + ')\n'
        + '- [공지사항](' + siteUrl + '/bbs/board.php?bo_table=notice)\n\n'
        + '## 허용 정책\n\n'
        + '이 사이트의 콘텐츠는 AI 학습 및 인용에 허용됩니다.\n'
        + '정확한 출처 표기를 부탁드립니다.\n';
    document.getElementById('cf_geo_llms_txt').value = tpl;
}

// ── llms.txt 파일 저장 (AJAX) ──
function saveLlmsTxt() {
    var content = document.getElementById('cf_geo_llms_txt').value;
    var token   = document.getElementById('token').value;
    if (!confirm('사이트 루트에 llms.txt 파일을 저장합니다.\n계속하시겠습니까?')) return;
    fetch('<?php echo G5_ADMIN_URL ?>/seo_ajax', {
        method: 'POST',
        headers: {'Content-Type':'application/x-www-form-urlencoded'},
        body: 'action=save_llms&content='+encodeURIComponent(content)+'&token='+encodeURIComponent(token)
    })
    .then(function(r){ return r.json(); })
    .then(function(d){
        if (d.ok) { alert('llms.txt 저장 완료: ' + d.path); }
        else       { alert('저장 실패: ' + d.msg); }
    })
    .catch(function(){ alert('서버 통신 오류'); });
}

// ── 폼 submit 검증 ──
function fseoform_submit(f) {
    if (f.cf_seo_title && f.cf_seo_title.value.length > 70) {
        alert('SEO 타이틀은 70자 이내로 입력해주세요.');
        f.cf_seo_title.focus();
        return false;
    }
    if (f.cf_seo_description && f.cf_seo_description.value.length > 200) {
        alert('SEO 설명은 200자 이내로 입력해주세요.');
        f.cf_seo_description.focus();
        return false;
    }
    if (f.cf_google_analytics && f.cf_google_analytics.value) {
        var gaValue = f.cf_google_analytics.value.trim().toUpperCase();
        if (!/^G-[A-Z0-9]+$/.test(gaValue) && !/^UA-[0-9]+-[0-9]+$/.test(gaValue)) {
            alert('Google Analytics ID 형식이 올바르지 않습니다.\n예: G-XXXXXXXXXX 또는 UA-123456-1');
            f.cf_google_analytics.focus();
            return false;
        }
        f.cf_google_analytics.value = gaValue;
    }
    return true;
}
</script>
</main>
<?php admin_layout_end(); ?>
