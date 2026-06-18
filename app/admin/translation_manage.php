<?php
/**
 * /admin/translation_manage.php — 다국어 번역 관리
 * 
 * Admin, Theme, Shop의 모든 번역을 한 곳에서 관리
 * - 한국어 텍스트 직접 번역
 * - AJAX 기반 실시간 저장
 * - 언어별 일괄 번역
 */
if (!defined('_GNUBOARD_')) exit;

$sub_menu = '100700';
require_once __DIR__.'/_common.php';
require_once __DIR__.'/_layout.php';
admin_require_login();

if ($is_admin !== 'super') {
    header('Location: '.G5_ADMIN_URL, true, 302);
    exit;
}

require_once __DIR__.'/admin.lib.php';

$g5['title'] = '다국어 번역 관리';
admin_layout_start($g5['title'], 'translation');

// 번역 컨텍스트 정의
$contexts = [
    'admin'  => ['label' => '관리자 페이지', 'table' => $g5['translation_admin_table']],
    'theme'  => ['label' => '테마', 'table' => $g5['translation_theme_table']],
    'shop'   => ['label' => '쇼핑몰', 'table' => $g5['translation_shop_table']],
];

// 현재 컨텍스트
$context = $_GET['context'] ?? 'admin';
if (!array_key_exists($context, $contexts)) {
    $context = 'admin';
}

// 현재 언어
$current_lang = $_GET['lang'] ?? 'ko';
$valid_langs = ['ko' => '한국어', 'en' => 'English', 'ja' => '日本語', 'zh' => '中文', 'th' => 'ไทย'];

// 번역 목록 조회
$table = $contexts[$context]['table'];
$sql = "SELECT DISTINCT trans_key, trans_label, trans_active FROM {$table} 
        ORDER BY trans_key ASC";
$result = sql_pdo_query($sql);
$translations = [];
while ($row = sql_fetch_array($result)) {
    $translations[$row['trans_key']] = [
        'label'  => $row['trans_label'],
        'active' => $row['trans_active'],
    ];
}

// 각 키별 모든 언어 번역 로드
foreach ($translations as $key => &$trans) {
    $sql_trans = "SELECT lang_code, trans_value FROM {$table} WHERE trans_key = ? ORDER BY lang_code";
    $stmt = sql_pdo_query($sql_trans, [$key]);
    while ($row = sql_fetch_array($stmt)) {
        $trans['langs'][$row['lang_code']] = $row['trans_value'];
    }
}
unset($trans);
?>
<main class="admin-page flex-1 p-4 sm:p-6 lg:p-8 w-full">
<header class="flex items-center gap-3 mb-5">
    <h2 class="text-xl font-bold tracking-tight"><?php echo get_text($g5['title']) ?></h2>
</header>

<div class="legacy-admin-content space-y-4">

    <!-- 탭: Context 선택 -->
    <div class="tabs flex gap-2 mb-4 border-b">
        <?php foreach ($contexts as $ctx => $info) { ?>
            <a href="?context=<?php echo $ctx ?>&lang=<?php echo $current_lang ?>"
               class="px-4 py-2 border-b-2 <?php echo $context === $ctx ? 'border-admin-primary-500 text-admin-primary-600' : 'border-transparent text-gray-600' ?>">
                <?php echo htmlspecialchars($info['label']) ?>
            </a>
        <?php } ?>
    </div>

    <!-- 탭: 언어 선택 -->
    <div class="tabs flex gap-2 mb-4 border-b">
        <?php foreach ($valid_langs as $lang_code => $lang_name) { ?>
            <a href="?context=<?php echo $context ?>&lang=<?php echo $lang_code ?>"
               class="px-4 py-2 border-b-2 <?php echo $current_lang === $lang_code ? 'border-admin-primary-500 text-admin-primary-600' : 'border-transparent text-gray-600' ?>">
                <?php echo htmlspecialchars($lang_name) ?>
            </a>
        <?php } ?>
    </div>

    <!-- 번역 목록 -->
    <table class="admin-table w-full">
        <thead>
            <tr>
                <th width="30%">번역 키 / 라벨</th>
                <th width="60%">
                    <?php echo htmlspecialchars($valid_langs[$current_lang] ?? 'Unknown') ?> 번역
                </th>
                <th width="10%">활성</th>
            </tr>
        </thead>
        <tbody>
            <?php if (empty($translations)) { ?>
                <tr>
                    <td colspan="3" class="text-center py-4 text-gray-500">
                        아직 번역이 없습니다. <a href="<?php echo G5_ADMIN_URL ?><?php echo $context === 'theme' ? '/translation_theme_form.php' : ($context === 'shop' ? '/translation_shop_form.php?section=payment' : '/translation_admin_form.php') ?>">+ 새 번역 추가</a>
                    </td>
                </tr>
            <?php } else {
                foreach ($translations as $key => $trans) {
            ?>
                <tr class="translation-row" data-key="<?php echo htmlspecialchars($key) ?>" data-context="<?php echo $context ?>">
                    <td>
                        <div class="font-mono text-sm text-gray-600"><?php echo htmlspecialchars($key) ?></div>
                        <div class="text-xs text-gray-500"><?php echo htmlspecialchars($trans['label'] ?? '라벨 없음') ?></div>
                    </td>
                    <td>
                        <textarea class="translation-text frm_input w-full" 
                                  data-lang="<?php echo $current_lang ?>"
                                  placeholder="번역 입력..."
                                  style="height:60px;font-size:.9rem;"><?php 
                            echo htmlspecialchars($trans['langs'][$current_lang] ?? ''); 
                        ?></textarea>
                    </td>
                    <td>
                        <input type="checkbox" class="translation-active"
                               <?php echo !empty($trans['active']) ? 'checked' : '' ?>>
                    </td>
                </tr>
            <?php
                }
            } ?>
        </tbody>
    </table>

    <!-- 액션 버튼 -->
    <div class="flex gap-2 justify-between mt-4">
        <a href="<?php echo G5_ADMIN_URL ?><?php echo $context === 'theme' ? '/translation_theme_form.php' : ($context === 'shop' ? '/translation_shop_form.php?section=payment' : '/translation_admin_form.php') ?>" class="btn btn_primary">+ 새 번역 추가</a>
        <button type="button" class="btn btn_submit" id="btn-save-all">모두 저장</button>
    </div>

</div>
</main>

<script>
document.getElementById('btn-save-all')?.addEventListener('click', function() {
    const rows = document.querySelectorAll('.translation-row');
    if (rows.length === 0) {
        alert('저장할 번역이 없습니다.');
        return;
    }

    const updates = [];
    rows.forEach(row => {
        const key = row.dataset.key;
        const context = row.dataset.context;
        const textarea = row.querySelector('.translation-text');
        const active = row.querySelector('.translation-active');
        
        updates.push({
            key: key,
            context: context,
            lang: textarea.dataset.lang,
            value: textarea.value,
            active: active.checked ? 1 : 0,
        });
    });

    // AJAX로 저장
    fetch('<?php echo G5_ADMIN_URL ?>/translation_ajax.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/json',
        },
        body: JSON.stringify({
            action: 'save_translations',
            updates: updates,
        }),
    })
    .then(r => r.json())
    .then(data => {
        if (data.success) {
            alert('저장되었습니다.');
            location.reload();
        } else {
            alert('오류: ' + (data.message || 'Unknown error'));
        }
    })
    .catch(err => {
        alert('저장 중 오류가 발생했습니다: ' + err.message);
    });
});

// 실시간 저장 (선택 사항)
document.querySelectorAll('.translation-text').forEach(textarea => {
    let saveTimeout;
    textarea.addEventListener('blur', function() {
        clearTimeout(saveTimeout);
        saveTimeout = setTimeout(() => {
            const row = this.closest('.translation-row');
            const key = row.dataset.key;
            const context = row.dataset.context;
            const lang = this.dataset.lang;
            const value = this.value;
            const active = row.querySelector('.translation-active').checked ? 1 : 0;

            fetch('<?php echo G5_ADMIN_URL ?>/translation_ajax.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    action: 'save_single',
                    key: key,
                    context: context,
                    lang: lang,
                    value: value,
                    active: active,
                }),
            })
            .then(r => r.json())
            .then(data => {
                if (data.success) {
                    // 자동 저장됨 (피드백 없음)
                }
            });
        }, 1000);
    });
});
</script>

<?php
admin_layout_end();
?>
