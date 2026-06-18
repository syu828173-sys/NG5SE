<?php
/**
 * /admin/translation_shop_list.php — Shop 결제/배송 다국어 번역 관리
 */

require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

$sub_menu = '100270';

if ($is_admin !== 'super') {
    admin_layout_start('Shop 번역', 'translation');
    echo '<main class="flex-1 p-6"><div class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-900/30 dark:border-rose-800 p-6 text-rose-800 dark:text-rose-200">최고관리자만 접근 가능합니다.</div></main>';
    admin_layout_end();
    exit;
}

require_once G5_ADMIN_PATH.'/admin.lib.php';
require_once G5_LIB_PATH.'/translation.lib.php';

$g5['title'] = 'Shop 다국어 번역 (결제/배송)';

// 섹션 목록
$sections = [
    'payment' => '결제 방법',
    'shipping' => '배송 옵션',
    'coupon' => '쿠폰',
    'order_status' => '주문 상태'
];

$section = isset($_GET['section']) && isset($sections[$_GET['section']]) ? $_GET['section'] : 'payment';

// 페이지네이션
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 총 개수
$count_result = sql_pdo_fetch(
    "SELECT COUNT(DISTINCT trans_key) AS cnt FROM {$g5['translation_shop_table']} 
     WHERE section = :section",
    [':section' => $section]
);
$total_count = $count_result['cnt'] ?? 0;
$total_page = ceil($total_count / $limit) ?: 1;

// 번역 목록
$result = sql_pdo_query(
    "SELECT DISTINCT trans_key FROM {$g5['translation_shop_table']} 
     WHERE section = :section
     ORDER BY trans_key
     LIMIT :offset, :limit",
    [':section' => $section, ':offset' => $offset, ':limit' => $limit]
);

$translations = [];
while ($row = sql_fetch_array($result)) {
    $trans_result = sql_pdo_query(
        "SELECT lang_code, trans_value FROM {$g5['translation_shop_table']} 
         WHERE section = :section AND trans_key = :key",
        [':section' => $section, ':key' => $row['trans_key']]
    );
    
    $langs = [];
    while ($trans = sql_fetch_array($trans_result)) {
        $langs[$trans['lang_code']] = $trans['trans_value'];
    }
    
    $row['langs'] = $langs;
    $translations[] = $row;
}

$supported_langs = get_supported_languages();

admin_layout_start($g5["title"], 'translation');
?>

<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
    <header class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h2 class="page-title text-xl font-bold tracking-tight"><?php echo htmlspecialchars($g5["title"]) ?></h2>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_form.php?section=<?php echo urlencode($section) ?>"
           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
            + 새 항목 추가
        </a>
    </header>

    <!-- 섹션 선택 탭 -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 mb-6">
        <div class="flex flex-wrap border-b border-gray-200 dark:border-gray-700">
            <?php foreach ($sections as $sec => $name): ?>
            <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($sec) ?>"
               class="px-4 py-3 font-medium border-b-2 transition-colors
               <?php echo $sec === $section ? 'border-blue-600 text-blue-600 dark:text-blue-400' : 'border-transparent text-gray-600 dark:text-gray-400 hover:text-gray-900 dark:hover:text-white' ?>">
                <?php echo htmlspecialchars($name) ?>
            </a>
            <?php endforeach; ?>
        </div>
    </div>

    <!-- 번역 테이블 -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 dark:bg-gray-700">
                <tr class="border-b border-gray-200 dark:border-gray-600">
                    <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white w-1/3">키</th>
                    <?php foreach ($supported_langs as $code => $name): ?>
                    <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white" title="<?php echo htmlspecialchars($name) ?>">
                        <?php echo strtoupper($code) ?>
                    </th>
                    <?php endforeach; ?>
                    <th class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white w-24">작업</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($translations as $trans): ?>
                <tr class="border-b border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                    <td class="px-4 py-3 text-gray-900 dark:text-white font-mono text-xs">
                        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_form.php?section=<?php echo urlencode($section) ?>&key=<?php echo urlencode($trans['trans_key']) ?>"
                           class="text-blue-600 hover:text-blue-700 dark:text-blue-400">
                            <?php echo htmlspecialchars($trans['trans_key']) ?>
                        </a>
                    </td>
                    <?php foreach ($supported_langs as $code => $name): ?>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-sm">
                        <span class="inline-block max-w-xs truncate" title="<?php echo htmlspecialchars($trans['langs'][$code] ?? '-') ?>">
                            <?php echo htmlspecialchars(substr($trans['langs'][$code] ?? '-', 0, 40)) ?>
                        </span>
                    </td>
                    <?php endforeach; ?>
                    <td class="px-4 py-3 text-center">
                        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_form.php?section=<?php echo urlencode($section) ?>&key=<?php echo urlencode($trans['trans_key']) ?>"
                           class="text-blue-600 hover:text-blue-700 dark:text-blue-400 text-xs font-medium">
                            수정
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($translations)): ?>
                <tr class="border-b border-gray-200 dark:border-gray-600">
                    <td colspan="<?php echo count($supported_langs) + 2 ?>" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
                        번역 항목이 없습니다.
                    </td>
                </tr>
                <?php endif; ?>
            </tbody>
        </table>
    </div>

    <!-- 페이지네이션 -->
    <?php if ($total_page > 1): ?>
    <div class="mt-6 flex justify-center gap-2">
        <?php if ($page > 1): ?>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>&page=1"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">첫</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>&page=<?php echo $page-1 ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">이전</a>
        <?php endif; ?>
        
        <span class="px-3 py-2 text-gray-600 dark:text-gray-400">
            <?php echo $page ?> / <?php echo $total_page ?>
        </span>
        
        <?php if ($page < $total_page): ?>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>&page=<?php echo $page+1 ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">다음</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>&page=<?php echo $total_page ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">끝</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <p class="text-center text-gray-500 dark:text-gray-400 text-sm mt-4">
        총 <?php echo number_format($total_count) ?>개 항목
    </p>
</main>

<?php
admin_layout_end();
?>
