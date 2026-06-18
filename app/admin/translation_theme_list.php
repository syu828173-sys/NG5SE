<?php
/**
 * /admin/translation_theme_list.php — 테마 위젯 다국어 번역 관리
 */

require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

$sub_menu = '100260';

if ($is_admin !== 'super') {
    admin_layout_start('테마 위젯 번역', 'translation');
    echo '<main class="flex-1 p-6"><div class="rounded-xl border border-rose-200 bg-rose-50 dark:bg-rose-900/30 dark:border-rose-800 p-6 text-rose-800 dark:text-rose-200">최고관리자만 접근 가능합니다.</div></main>';
    admin_layout_end();
    exit;
}

require_once G5_ADMIN_PATH.'/admin.lib.php';
require_once G5_LIB_PATH.'/translation.lib.php';

$g5['title'] = '테마 위젯 다국어 번역';

// 설치된 테마 목록
$themes = get_theme_dir();
$theme = isset($_GET['theme']) && in_array($_GET['theme'], $themes) ? $_GET['theme'] : ($themes[0] ?? '');

// 페이지네이션
$page = isset($_GET['page']) ? max(1, (int)$_GET['page']) : 1;
$limit = 20;
$offset = ($page - 1) * $limit;

// 위젯별 번역 개수
$count_result = sql_pdo_fetch(
    "SELECT COUNT(DISTINCT widget_name) AS cnt FROM {$g5['translation_theme_table']} 
     WHERE theme_name = :theme",
    [':theme' => $theme]
);
$total_count = $count_result['cnt'] ?? 0;
$total_page = ceil($total_count / $limit) ?: 1;

// 위젯별 번역 목록
$result = sql_pdo_query(
    "SELECT DISTINCT widget_name FROM {$g5['translation_theme_table']} 
     WHERE theme_name = :theme
     ORDER BY widget_name
     LIMIT :offset, :limit",
    [':theme' => $theme, ':offset' => $offset, ':limit' => $limit]
);

$widgets = [];
while ($row = sql_fetch_array($result)) {
    // 각 위젯의 번역 항목 조회
    $trans_result = sql_pdo_query(
        "SELECT trans_key, lang_code, trans_value FROM {$g5['translation_theme_table']} 
         WHERE theme_name = :theme AND widget_name = :widget
         ORDER BY trans_key, lang_code",
        [':theme' => $theme, ':widget' => $row['widget_name']]
    );
    
    $items = [];
    while ($trans = sql_fetch_array($trans_result)) {
        $key = $trans['trans_key'];
        if (!isset($items[$key])) {
            $items[$key] = [];
        }
        $items[$key][$trans['lang_code']] = $trans['trans_value'];
    }
    
    $row['items'] = $items;
    $widgets[] = $row;
}

$supported_langs = get_supported_languages();

admin_layout_start($g5["title"], 'translation');
?>

<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">
    <header class="flex flex-wrap items-center justify-between gap-3 mb-5">
        <h2 class="page-title text-xl font-bold tracking-tight"><?php echo htmlspecialchars($g5["title"]) ?></h2>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_form.php<?php echo $theme ? '?theme='.urlencode($theme) : '' ?>" 
           class="px-4 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 text-sm font-medium">
            + 새 항목 추가
        </a>
    </header>

    <!-- 테마 선택 -->
    <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-4 mb-6">
        <label class="block text-sm font-semibold text-gray-900 dark:text-white mb-2">테마 선택</label>
        <form method="get" class="flex gap-2">
            <select name="theme" onchange="this.form.submit()" 
                    class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                <?php foreach ($themes as $t): ?>
                <option value="<?php echo htmlspecialchars($t) ?>" <?php echo $t === $theme ? 'selected' : '' ?>>
                    <?php echo htmlspecialchars($t) ?>
                </option>
                <?php endforeach; ?>
            </select>
        </form>
    </div>

    <!-- 위젯 번역 테이블 -->
    <?php if (empty($widgets)): ?>
    <div class="bg-blue-50 dark:bg-blue-900/30 border border-blue-200 dark:border-blue-800 rounded-lg p-6 text-blue-800 dark:text-blue-200 text-center">
        이 테마에 등록된 위젯 번역이 없습니다.
    </div>
    <?php else: ?>
    <div class="space-y-6">
        <?php foreach ($widgets as $widget): ?>
        <div class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 overflow-hidden">
            <div class="bg-gray-100 dark:bg-gray-700 px-4 py-3 flex items-center justify-between">
                <h3 class="font-semibold text-gray-900 dark:text-white">
                    📦 <?php echo htmlspecialchars($widget['widget_name']) ?>
                </h3>
                <span class="text-xs bg-gray-200 dark:bg-gray-600 text-gray-700 dark:text-gray-200 px-2 py-1 rounded">
                    <?php echo count($widget['items']) ?> 항목
                </span>
            </div>
            
            <table class="w-full text-sm">
                <thead class="bg-gray-50 dark:bg-gray-700/50">
                    <tr class="border-b border-gray-200 dark:border-gray-700">
                        <th class="px-4 py-2 text-left font-semibold text-gray-900 dark:text-white w-1/4">키</th>
                        <?php foreach ($supported_langs as $code => $name): ?>
                        <th class="px-4 py-2 text-left font-semibold text-gray-900 dark:text-white text-xs" title="<?php echo htmlspecialchars($name) ?>">
                            <?php echo strtoupper($code) ?>
                        </th>
                        <?php endforeach; ?>
                        <th class="px-4 py-2 text-center font-semibold text-gray-900 dark:text-white w-16">작업</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($widget['items'] as $key => $langs): ?>
                    <tr class="border-b border-gray-200 dark:border-gray-600 hover:bg-gray-50 dark:hover:bg-gray-700">
                        <td class="px-4 py-2 text-gray-900 dark:text-white font-mono text-xs">
                            <?php echo htmlspecialchars($key) ?>
                        </td>
                        <?php foreach ($supported_langs as $code => $name): ?>
                        <td class="px-4 py-2 text-gray-600 dark:text-gray-300 text-xs max-w-xs truncate">
                            <?php echo htmlspecialchars(substr($langs[$code] ?? '-', 0, 40)) ?>
                        </td>
                        <?php endforeach; ?>
                        <td class="px-4 py-2 text-center">
                            <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_form.php?theme=<?php echo urlencode($theme) ?>&widget=<?php echo urlencode($widget['widget_name']) ?>&key=<?php echo urlencode($key) ?>"
                               class="text-blue-600 hover:text-blue-700 dark:text-blue-400 text-xs font-medium">
                                수정
                            </a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- 페이지네이션 -->
    <?php if ($total_page > 1): ?>
    <div class="mt-6 flex justify-center gap-2">
        <?php if ($page > 1): ?>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_list.php?page=1&theme=<?php echo urlencode($theme) ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">첫</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_list.php?page=<?php echo $page-1 ?>&theme=<?php echo urlencode($theme) ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">이전</a>
        <?php endif; ?>
        
        <span class="px-3 py-2 text-gray-600 dark:text-gray-400">
            <?php echo $page ?> / <?php echo $total_page ?>
        </span>
        
        <?php if ($page < $total_page): ?>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_list.php?page=<?php echo $page+1 ?>&theme=<?php echo urlencode($theme) ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">다음</a>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_theme_list.php?page=<?php echo $total_page ?>&theme=<?php echo urlencode($theme) ?>"
           class="px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg hover:bg-gray-100 dark:hover:bg-gray-700">끝</a>
        <?php endif; ?>
    </div>
    <?php endif; ?>

    <p class="text-center text-gray-500 dark:text-gray-400 text-sm mt-4">
        총 <?php echo number_format($total_count) ?>개 위젯
    </p>
    <?php endif; ?>
</main>

<?php
admin_layout_end();
?>
