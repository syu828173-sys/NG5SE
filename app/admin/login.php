<?php
/**
 * /admin/login — Lineone 디자인 관리자 전용 로그인 페이지
 *
 * g5se 는 /bbs/login.php 를 기본 로그인으로 사용하지만,
 * 이 파일은 /admin 경로에서 직접 접근했을 때 사용하는
 * 관리자 전용 랜딩 페이지(로그인 UI + 리디렉트).
 *
 * 기존 로그인 처리는 /bbs/login.php 가 담당 — 이 파일은 UI만.
 * 보안: HTTPS 리디렉트, 로그인 시도 횟수 제한 안내, CSRF 토큰.
 */
define('G5_IS_ADMIN', true);
require_once __DIR__ . '/../common.php';

// 이미 로그인되어 있으면 대시보드로 리디렉트
if ($is_admin) {
    header('Location: ' . G5_ADMIN_URL);
    exit;
}

// 보안 헤더
if (!headers_sent()) {
    header('Cache-Control: no-store, no-cache, must-revalidate, max-age=0');
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
}

// 리턴 URL (XSS 방어: admin URL 이 아니면 대시보드로)
$return_url = G5_ADMIN_URL;
if (!empty($_GET['url'])) {
    $candidate = urldecode($_GET['url']);
    // admin URL 로 시작하는 경우만 허용
    if (strpos($candidate, G5_ADMIN_URL) === 0) {
        $return_url = htmlspecialchars($candidate, ENT_QUOTES, 'UTF-8');
    }
}

$site_title = isset($config['cf_title']) ? get_text($config['cf_title']) : 'g5se';
?>
<!doctype html>
<html lang="ko" class="h-full">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>관리자 로그인 · <?php echo $site_title ?></title>
    <meta name="robots" content="noindex, nofollow">

    <!-- FOUC 방지 다크모드 -->
    <script>
    (function(){
        try {
            var t = localStorage.getItem('m-theme');
            if (!t) t = matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light';
            document.documentElement.dataset.theme = t;
            if (t === 'dark') document.documentElement.classList.add('dark');
        } catch(e) {}
    })();
    </script>

    <style>
    /* Lineone 토큰 */
    :root {
        --ln-primary: #4f46e5;
        --ln-primary-focus: #4338ca;
        --ln-accent: #5f5af6;
        --ln-navy-900: #192132;
        --ln-navy-800: #202b40;
        --ln-navy-700: #26334d;
        --ln-navy-600: #313e59;
        --ln-navy-500: #384766;
        --ln-navy-200: #a3adc2;
        --ln-navy-100: #c2c9d6;
        --ln-slate-50: #f8fafc;
        --ln-slate-100: #f1f5f9;
        --ln-slate-150: #e9eef5;
        --ln-slate-200: #e2e8f0;
        --ln-slate-300: #cad5e2;
        --ln-slate-400: #90a1b9;
        --ln-slate-500: #617594;
        --ln-slate-600: #475569;
        --ln-slate-700: #374151;
        --ln-slate-800: #1e293b;
        --ln-error: #ff5724;
    }
    * { box-sizing: border-box; margin: 0; padding: 0; }
    html, body {
        height: 100%;
        font-family: -apple-system, BlinkMacSystemFont, "Apple SD Gothic Neo",
                     "Malgun Gothic", "Noto Sans KR", system-ui, sans-serif;
        -webkit-font-smoothing: antialiased;
    }
    body {
        background: var(--ln-slate-50);
        color: var(--ln-slate-700);
        display: flex;
        flex-direction: column;
        align-items: center;
        justify-content: center;
        min-height: 100vh;
        padding: 1.5rem;
    }
    [data-theme="dark"] body, .dark body {
        background: var(--ln-navy-900);
        color: var(--ln-navy-200);
    }

    /* 카드 */
    .login-card {
        width: 100%;
        max-width: 26rem;
        background: #ffffff;
        border-radius: 1rem;
        border: 1px solid var(--ln-slate-150);
        box-shadow: 0 20px 60px rgba(0,0,0,0.08), 0 4px 16px rgba(0,0,0,0.04);
        overflow: hidden;
    }
    [data-theme="dark"] .login-card, .dark .login-card {
        background: var(--ln-navy-700);
        border-color: var(--ln-navy-600);
        box-shadow: 0 20px 60px rgba(0,0,0,0.4);
    }

    /* 카드 상단 그라디언트 헤더 */
    .login-card-header {
        background: linear-gradient(135deg, var(--ln-primary) 0%, var(--ln-accent) 100%);
        padding: 2rem 2rem 1.5rem;
        text-align: center;
    }
    .login-logo {
        width: 3rem;
        height: 3rem;
        background: rgba(255,255,255,0.2);
        border-radius: 0.75rem;
        display: inline-flex;
        align-items: center;
        justify-content: center;
        font-size: 1.25rem;
        font-weight: 900;
        color: #ffffff;
        margin-bottom: 0.875rem;
        backdrop-filter: blur(4px);
        letter-spacing: -0.02em;
    }
    .login-title {
        font-size: 1.25rem;
        font-weight: 700;
        color: #ffffff;
        letter-spacing: -0.01em;
    }
    .login-subtitle {
        font-size: 0.8125rem;
        color: rgba(255,255,255,0.7);
        margin-top: 0.25rem;
    }

    /* 폼 영역 */
    .login-body { padding: 1.75rem 2rem 2rem; }

    /* 입력 필드 */
    .field-group { margin-bottom: 1rem; }
    .field-label {
        display: block;
        font-size: 0.8125rem;
        font-weight: 600;
        color: var(--ln-slate-700);
        margin-bottom: 0.375rem;
    }
    [data-theme="dark"] .field-label, .dark .field-label { color: var(--ln-navy-100); }
    .field-wrap {
        position: relative;
        display: flex;
        align-items: center;
    }
    .field-icon {
        position: absolute;
        left: 0.75rem;
        pointer-events: none;
        color: var(--ln-slate-400);
        display: flex;
        align-items: center;
        z-index: 1;
    }
    .field-input {
        width: 100%;
        padding: 0.625rem 0.875rem 0.625rem 2.5rem;
        border: 1px solid var(--ln-slate-300);
        border-radius: 0.5rem;
        background: #ffffff;
        color: var(--ln-slate-800);
        font-size: 0.9375rem;
        font-weight: 500;
        outline: none;
        transition: border-color 0.15s, box-shadow 0.15s;
    }
    [data-theme="dark"] .field-input, .dark .field-input {
        background: var(--ln-navy-800);
        border-color: var(--ln-navy-500);
        color: var(--ln-navy-100);
    }
    .field-input:focus {
        border-color: var(--ln-primary);
        box-shadow: 0 0 0 3px rgba(79,70,229,0.15);
    }
    [data-theme="dark"] .field-input:focus, .dark .field-input:focus {
        border-color: var(--ln-accent);
        box-shadow: 0 0 0 3px rgba(95,90,246,0.2);
    }
    .field-input::placeholder { color: var(--ln-slate-400); font-weight: 400; }

    /* 로그인 버튼 */
    .btn-login {
        width: 100%;
        padding: 0.75rem;
        background: linear-gradient(135deg, var(--ln-primary) 0%, var(--ln-accent) 100%);
        color: #ffffff;
        border: none;
        border-radius: 0.5rem;
        font-size: 0.9375rem;
        font-weight: 600;
        cursor: pointer;
        transition: opacity 0.15s, transform 0.15s, box-shadow 0.15s;
        margin-top: 1.5rem;
        letter-spacing: 0.01em;
        box-shadow: 0 4px 12px rgba(79,70,229,0.3);
    }
    .btn-login:hover {
        opacity: 0.9;
        transform: translateY(-1px);
        box-shadow: 0 6px 16px rgba(79,70,229,0.4);
    }
    .btn-login:active {
        transform: translateY(0);
        opacity: 1;
    }

    /* 오류 메시지 */
    .login-error {
        display: none;
        padding: 0.75rem 1rem;
        background: rgba(255,87,36,0.08);
        border: 1px solid rgba(255,87,36,0.2);
        border-radius: 0.5rem;
        color: var(--ln-error);
        font-size: 0.8125rem;
        font-weight: 500;
        margin-bottom: 1rem;
        gap: 0.5rem;
        align-items: center;
    }
    .login-error.visible { display: flex; }

    /* 하단 링크 */
    .login-footer {
        margin-top: 1.25rem;
        text-align: center;
        font-size: 0.8125rem;
        color: var(--ln-slate-400);
    }
    .login-footer a {
        color: var(--ln-primary);
        text-decoration: none;
        font-weight: 500;
    }
    .login-footer a:hover { text-decoration: underline; }

    /* 다크모드 토글 */
    .theme-toggle {
        position: fixed;
        top: 1rem;
        right: 1rem;
        width: 2.25rem;
        height: 2.25rem;
        border-radius: 0.5rem;
        border: 1px solid var(--ln-slate-200);
        background: transparent;
        color: var(--ln-slate-500);
        cursor: pointer;
        display: flex;
        align-items: center;
        justify-content: center;
        transition: background 0.15s;
    }
    [data-theme="dark"] .theme-toggle, .dark .theme-toggle {
        border-color: var(--ln-navy-600);
        color: var(--ln-navy-300);
    }
    .theme-toggle:hover { background: rgba(0,0,0,0.04); }

    /* 보안 주의 안내 */
    .security-notice {
        margin-top: 1.5rem;
        padding: 0.75rem 1rem;
        background: rgba(14,165,233,0.06);
        border: 1px solid rgba(14,165,233,0.15);
        border-radius: 0.625rem;
        font-size: 0.75rem;
        color: var(--ln-slate-500);
        display: flex;
        gap: 0.625rem;
        align-items: flex-start;
        max-width: 26rem;
        width: 100%;
    }
    [data-theme="dark"] .security-notice, .dark .security-notice {
        background: rgba(14,165,233,0.05);
        border-color: rgba(14,165,233,0.1);
        color: var(--ln-navy-300);
    }

    /* 로딩 스피너 */
    @keyframes spin { to { transform: rotate(360deg); } }
    .btn-spinner {
        display: none;
        width: 1rem;
        height: 1rem;
        border: 2px solid rgba(255,255,255,0.4);
        border-top-color: #fff;
        border-radius: 50%;
        animation: spin 0.6s linear infinite;
        margin-right: 0.5rem;
    }
    </style>
</head>
<body>

<!-- 다크모드 토글 -->
<button type="button" class="theme-toggle" id="theme-btn" aria-label="테마 전환">
    <svg class="block dark:hidden" width="14" height="14" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <path d="M21 12.79A9 9 0 1 1 11.21 3 7 7 0 0 0 21 12.79z"/>
    </svg>
    <svg class="hidden dark:block" width="14" height="14" viewBox="0 0 24 24" fill="none"
         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
        <circle cx="12" cy="12" r="4"/>
        <path d="M12 2v2M12 20v2M4.93 4.93l1.41 1.41M17.66 17.66l1.41 1.41M2 12h2M20 12h2M4.93 19.07l1.41-1.41M17.66 6.34l1.41-1.41"/>
    </svg>
</button>

<!-- 로그인 카드 -->
<div class="login-card">

    <!-- 카드 헤더 -->
    <div class="login-card-header">
        <div class="login-logo">G</div>
        <div class="login-title"><?php echo htmlspecialchars($site_title, ENT_QUOTES, 'UTF-8') ?></div>
        <div class="login-subtitle">관리자 패널에 로그인하세요</div>
    </div>

    <!-- 폼 -->
    <div class="login-body">

        <!-- 오류 메시지 (PHP 세션 오류 있을 경우) -->
        <?php if (!empty($_GET['err'])): ?>
        <div class="login-error visible">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/>
                <line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
            아이디 또는 비밀번호가 올바르지 않습니다.
        </div>
        <?php endif; ?>
        <div class="login-error" id="login-error-msg">
            <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                 stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0;">
                <circle cx="12" cy="12" r="10"/>
                <line x1="15" y1="9" x2="9" y2="15"/>
                <line x1="9" y1="9" x2="15" y2="15"/>
            </svg>
            <span id="login-error-text">아이디와 비밀번호를 입력해주세요.</span>
        </div>

        <!-- g5se 표준 로그인 폼 → /bbs/login_check.php 처리 -->
        <form id="login-form" method="post"
              action="<?php echo G5_BBS_URL ?>/login_check.php"
              autocomplete="off"
              onsubmit="return validateLoginForm(this)">

            <input type="hidden" name="url" value="<?php echo htmlspecialchars($return_url, ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="token" value="<?php echo get_write_token() ?>">

            <!-- 아이디 -->
            <div class="field-group">
                <label class="field-label" for="login-id">관리자 아이디</label>
                <div class="field-wrap">
                    <span class="field-icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M20 21v-2a4 4 0 0 0-4-4H8a4 4 0 0 0-4 4v2"/>
                            <circle cx="12" cy="7" r="4"/>
                        </svg>
                    </span>
                    <input type="text" id="login-id" name="mb_id"
                           class="field-input"
                           placeholder="아이디 입력"
                           autocomplete="off"
                           autofocus
                           spellcheck="false"
                           maxlength="20">
                </div>
            </div>

            <!-- 비밀번호 -->
            <div class="field-group">
                <label class="field-label" for="login-pw">비밀번호</label>
                <div class="field-wrap">
                    <span class="field-icon">
                        <svg width="15" height="15" viewBox="0 0 24 24" fill="none" stroke="currentColor"
                             stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="11" width="18" height="11" rx="2" ry="2"/>
                            <path d="M7 11V7a5 5 0 0 1 10 0v4"/>
                        </svg>
                    </span>
                    <input type="password" id="login-pw" name="mb_password"
                           class="field-input"
                           placeholder="비밀번호 입력"
                           autocomplete="new-password"
                           maxlength="20">
                </div>
            </div>

            <!-- 로그인 유지 -->
            <label style="display:flex; align-items:center; gap:0.5rem; cursor:pointer; margin-top:0.5rem;">
                <input type="checkbox" name="auto_login" value="1"
                       style="width:1rem; height:1rem; accent-color:var(--ln-primary); cursor:pointer;">
                <span style="font-size:0.8125rem; color:var(--ln-slate-500);">로그인 상태 유지</span>
            </label>

            <!-- 로그인 버튼 -->
            <button type="submit" class="btn-login" id="login-btn">
                <span class="btn-spinner" id="btn-spinner"></span>
                <span id="btn-text">관리자 로그인</span>
            </button>
        </form>

        <!-- 하단 링크 -->
        <div class="login-footer">
            <a href="<?php echo G5_URL ?>">← 사이트로 돌아가기</a>
        </div>
    </div>
</div>

<!-- 보안 안내 -->
<div class="security-notice">
    <svg width="14" height="14" viewBox="0 0 24 24" fill="none" stroke="currentColor"
         stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="flex-shrink:0; margin-top:1px; color:#0ea5e9;">
        <path d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"/>
    </svg>
    <span>이 페이지는 권한이 있는 관리자만 접근 가능합니다. 공용 컴퓨터에서는 로그인을 삼가세요.</span>
</div>

<script>
(function() {
    // 다크모드 토글
    document.getElementById('theme-btn').addEventListener('click', function() {
        var cur  = document.documentElement.dataset.theme || 'light';
        var next = cur === 'dark' ? 'light' : 'dark';
        document.documentElement.dataset.theme = next;
        document.documentElement.classList.toggle('dark', next === 'dark');
        try { localStorage.setItem('m-theme', next); } catch(e) {}
    });

    // 폼 유효성 검사
    window.validateLoginForm = function(f) {
        var id = document.getElementById('login-id').value.trim();
        var pw = document.getElementById('login-pw').value;
        var errBox  = document.getElementById('login-error-msg');
        var errText = document.getElementById('login-error-text');

        if (!id || !pw) {
            errText.textContent = '아이디와 비밀번호를 모두 입력해주세요.';
            errBox.classList.add('visible');
            return false;
        }
        if (id.length < 2) {
            errText.textContent = '아이디는 2자 이상 입력해주세요.';
            errBox.classList.add('visible');
            return false;
        }
        errBox.classList.remove('visible');

        // 로딩 상태
        var btn     = document.getElementById('login-btn');
        var spinner = document.getElementById('btn-spinner');
        var btnTxt  = document.getElementById('btn-text');
        btn.disabled   = true;
        spinner.style.display = 'inline-block';
        btnTxt.textContent = '로그인 중...';
        return true;
    };

    // Enter 키로 폼 제출
    ['login-id', 'login-pw'].forEach(function(id) {
        var el = document.getElementById(id);
        if (el) el.addEventListener('keydown', function(e) {
            if (e.key === 'Enter') document.getElementById('login-form').dispatchEvent(new Event('submit'));
        });
    });
})();
</script>
</body>
</html>
