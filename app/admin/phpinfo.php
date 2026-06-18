<?php
/*
 * /admin/phpinfo — PHP 정보 페이지 (Lineone 디자인 셸 포함)
 */
$sub_menu = "100500";
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();
require_once __DIR__.'/admin.lib.php';

if (function_exists('check_demo')) check_demo();
auth_check_menu($auth, $sub_menu, 'r');

admin_layout_start('PHP 정보', 'core');
?>
<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
    <header class="flex items-center gap-3 mb-5">
        <div>
            <h2 class="text-xl font-bold tracking-tight">PHP 정보</h2>
            <p class="text-xs mt-0.5" style="color:var(--ln-slate-400);">
                서버 환경 및 PHP 설정 정보
            </p>
        </div>
        <!-- PHP 버전 뱃지 -->
        <span class="ln-badge ln-badge-primary ml-2"><?php echo PHP_VERSION ?></span>
    </header>

    <div class="legacy-admin-content phpinfo-wrap" style="overflow-x:auto;">
        <?php phpinfo(); ?>
    </div>
</main>

<style>
/* phpinfo 기본 스타일 초기화 + Lineone 적용 */
.phpinfo-wrap { font-size: 0.8rem; }
.phpinfo-wrap table {
    border-collapse: collapse;
    width: 100%;
    margin-bottom: 1.5rem;
}
.phpinfo-wrap table td,
.phpinfo-wrap table th {
    padding: 0.4rem 0.75rem;
    border: 1px solid var(--ln-slate-150);
    font-size: 0.8125rem;
    color: var(--ln-slate-700);
}
.phpinfo-wrap table tr.h th {
    background: linear-gradient(135deg, var(--ln-primary) 0%, var(--ln-accent) 100%);
    color: #ffffff;
    font-weight: 700;
    font-size: 0.875rem;
    border-color: transparent;
}
.phpinfo-wrap table tr:nth-child(even) td {
    background: var(--ln-slate-50);
}
.phpinfo-wrap h1 { display: none; } /* phpinfo 기본 h1 숨김 */
.phpinfo-wrap h2 {
    font-size: 1rem;
    font-weight: 700;
    color: var(--ln-slate-800);
    margin: 1.5rem 0 0.5rem;
    padding: 0.375rem 0.75rem;
    background: rgba(79,70,229,0.06);
    border-left: 3px solid var(--ln-primary);
    border-radius: 0 var(--ln-radius-md) var(--ln-radius-md) 0;
}
.phpinfo-wrap .e { background-color: var(--ln-slate-50); font-weight:600; color:var(--ln-slate-600); }
.phpinfo-wrap .v { color: var(--ln-slate-700); }
.phpinfo-wrap .v i { color: var(--ln-success); }
[data-theme="dark"] .phpinfo-wrap table td,
[data-theme="dark"] .phpinfo-wrap table th,
.dark .phpinfo-wrap table td,
.dark .phpinfo-wrap table th {
    border-color: var(--ln-navy-600);
    color: var(--ln-navy-200);
    background: transparent;
}
[data-theme="dark"] .phpinfo-wrap table tr:nth-child(even) td,
.dark .phpinfo-wrap table tr:nth-child(even) td {
    background: rgba(49,62,89,0.3);
}
[data-theme="dark"] .phpinfo-wrap .e, .dark .phpinfo-wrap .e {
    background: rgba(49,62,89,0.5);
    color: var(--ln-navy-100);
}
[data-theme="dark"] .phpinfo-wrap h2, .dark .phpinfo-wrap h2 {
    color: var(--ln-navy-50);
    background: rgba(95,90,246,0.08);
    border-left-color: var(--ln-accent);
}
</style>
<?php admin_layout_end(); ?>
