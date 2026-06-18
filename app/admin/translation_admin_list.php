<?php
/**
 * /admin/translation_admin_list.php — Admin 페이지 다국어 번역 관리
 * 
 * Admin 메뉴, 페이지, 버튼 등의 다국어 번역을 관리합니다.
 * - 번역 키 검색/필터링
 * - 언어별 번역 표시
 * - 일괄 추가/수정
 */

require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

$sub_menu = '100250';

if ($is_admin !== 'super') {
    admin_layout_start('다국어 번역', 'translation');
    echo '<main class="flex-1 p-6"><div class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-900/30 dark:border-rose-800 p-6 text-rose-800 dark:text-rose-200">최고관리자만 접근 가능합니다.</div></main>';
    admin_layout_end();
    exit;
}

require_once G5_ADMIN_PATH.'/admin.lib.php';
require_once G5_LIB_PATH.'/translation.lib.php';

$g5['title'] = 'Admin 다국어 번역';

// 페이지네이션
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 검색
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$search_sql = '';
if ($search) {
    $search_sql = " AND (trans_key LIKE :search OR trans_label LIKE :search) ";
}

// 총 개수
$count_result = sql_pdo_fetch(
    "SELECT COUNT(*) AS cnt FROM {$g5['translation_admin_table']} WHERE 1=1 $search_sql",
    $search ? [':search' => '%'.$search.'%'] : []
);
$total_count = $count_result['cnt'] ?? 0;
$total_page = ceil($total_count / $limit);

// 번역 목록
$result = sql_pdo_query(
    "SELECT DISTINCT trans_key, trans_label FROM {$g5['translation_admin_table']} 
     WHERE 1=1 $search_sql
     ORDER BY trans_key
     LIMIT :offset, :limit",
    array_merge(
        $search ? [':search' => '%'.$search.'%'] : [],
        [':offset' => $offset, ':limit' => $limit]
    )
);

$translations = [];
while ($row = sql_fetch_array($result)) {
    $row['all_langs'] = get_all_translations($row['trans_key']);
    $translations[] = $row;
}

$supported_langs = get_supported_languages();

admin_layout_start($g5["title"], 'translation');
?>

<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
    <header class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h2 class="page-title text-xl font-bold tracking-tight"><?php echo htmlspecialchars($g5["title"]) ?></h2>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_form.php" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
            + 새 번역 추가
        </a>
    </header>

    <!-- 검색 폼 -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 mb-6">
        <form method="get" class="flex gap-2">
            <input type="text" name="search" value="<?php echo htmlspecialchars($search) ?>" 
                   placeholder="번역 키 또는 라벨 검색" 
                   class="flex-1 px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
            <button type="submit" class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
                검색
            </button>
            <?php if ($search): ?>
            <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_list.php" 
               class="px-4 py-2 bg-gray-300 dark:bg-gray-600 text-gray-900 dark:text-white rounded-lg hover:bg-gray-400 text-sm font-medium">
                초기화
            </a>
            <?php endif; ?>
        </form>
    </div>

    <!-- 번역 테이블 -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
        <table class="w-full text-sm">
            <thead class="bg-gray-100 dark:bg-gray-700">
                <tr class="border-b border-gray-200 dark:border-gray-600">
                    <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white w-1/4">키</th>
                    <th class="px-4 py-3 text-left font-semibold text-gray-900 dark:text-white w-1/4">라벨</th>
                    <?php foreach ($supported_langs as $code => $name): ?>
                    <th class="px-4 py-3 text-center font-semibold text-gray-900 dark:text-white" title="<?php echo htmlspecialchars($name) ?>">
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
                        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_form.php?key=<?php echo urlencode($trans['trans_key']) ?>"
                           class="text-blue-600 hover:text-blue-700 dark:text-blue-400">
                            <?php echo htmlspecialchars($trans['trans_key']) ?>
                        </a>
                    </td>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-sm">
                        <?php echo htmlspecialchars($trans['trans_label'] ?: '-') ?>
                    </td>
                    <?php foreach ($supported_langs as $code => $name): ?>
                    <td class="px-4 py-3 text-gray-600 dark:text-gray-300 text-xs">
                        <span class="inline-block max-w-xs truncate" title="<?php echo htmlspecialchars($trans['all_langs'][$code] ?? '-') ?>">
                            <?php echo htmlspecialchars(substr($trans['all_langs'][$code] ?? '-', 0, 30)) ?>
                        </span>
                    </td>
                    <?php endforeach; ?>
                    <td class="px-4 py-3 text-center">
                        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_form.php?key=<?php echo urlencode($trans['trans_key']) ?>"
                           class="text-blue-600 hover:text-blue-700 dark:text-blue-400 text-xs font-medium">
                            수정
                        </a>
                    </td>
                </tr>
                <?php endforeach; ?>
                
                <?php if (empty($translations)): ?>
                <tr class="border-b border-gray-200 dark:border-gray-600">
                    <td colspan="<?php echo count($supported_langs) + 3 ?>" class="px-4 py-8 text-center text-gray-500 dark:text-gray-400">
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
        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_list.php?page=1<?php echo $search ? '&search='.urlencode($search) : '' ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">첫</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_list.php?page=<?php echo $page-1 ?><?php echo $search ? '&search='.urlencode($search) : '' ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">이전</a>
        <?php endif; ?>
        
        <span class="px-3 py-2 text-gray-600 dark:text-gray-400">
            <?php echo $page ?> / <?php echo $total_page ?>
        </span>
        
        <?php if ($page < $total_page): ?>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_list.php?page=<?php echo $page+1 ?><?php echo $search ? '&search='.urlencode($search) : '' ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">다음</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_admin_list.php?page=<?php echo $total_page ?><?php echo $search ? '&search='.urlencode($search) : '' ?>"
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
