<?php
/**
 * /admin/translation_shop_form.php — Shop 번역 편집 폼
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

$g5['title'] = 'Shop 번역 편집';

$sections = [
    'payment' => '결제 방법',
    'shipping' => '배송 옵션',
    'coupon' => '쿠폰',
    'order_status' => '주문 상태'
];

$section = isset($_GET['section']) && isset($sections[$_GET['section']]) ? $_GET['section'] : 'payment';
$trans_key = isset($_GET['key']) ? trim($_GET['key']) : '';

$is_new = empty($trans_key);

// 기존 번역 조회
$translations = [];
if (!$is_new) {
    $result = sql_pdo_query(
        "SELECT lang_code, trans_value FROM {$g5['translation_shop_table']} 
         WHERE section = :section AND trans_key = :key",
        [':section' => $section, ':key' => $trans_key]
    );
    while ($row = sql_fetch_array($result)) {
        $translations[$row['lang_code']] = $row['trans_value'];
    }
}

$supported_langs = get_supported_languages();

admin_layout_start($g5["title"], 'translation');
?>

<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full max-w-4xl mx-auto">
    <header class="mb-6">
        <h2 class="page-title text-2xl font-bold tracking-tight mb-2"><?php echo htmlspecialchars($g5["title"]) ?></h2>
        <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>"
           class="text-blue-600 hover:text-blue-700 text-sm">
            ← 목록으로 돌아가기
        </a>
    </header>

    <form method="post" action="<?php echo G5_ADMIN_URL ?>/translation_shop_update.php" 
          class="bg-white dark:bg-gray-800 rounded-lg border border-gray-200 dark:border-gray-700 p-6 space-y-6">
        
        <?php echo get_admin_token(); ?>
        <input type="hidden" name="action" value="<?php echo $is_new ? 'create' : 'update' ?>">
        <input type="hidden" name="section" value="<?php echo htmlspecialchars($section) ?>">
        <input type="hidden" name="old_trans_key" value="<?php echo htmlspecialchars($trans_key) ?>">

        <!-- 섹션 선택 -->
        <div>
            <label class="block text-sm font-semibold text-gray-900 dark:text-white mb-2">섹션</label>
            <select name="new_section" class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
                <?php foreach ($sections as $sec => $name): ?>
                <option value="<?php echo htmlspecialchars($sec) ?>" <?php echo $sec === $section ? 'selected' : '' ?>>
                    <?php echo htmlspecialchars($name) ?>
                </option>
                <?php endforeach; ?>
            </select>
            <p class="text-gray-500 dark:text-gray-400 text-xs mt-1">예: 결제 방법, 배송 옵션, 쿠폰, 주문 상태</p>
        </div>

        <!-- 번역 키 -->
        <div>
            <label class="block text-sm font-semibold text-gray-900 dark:text-white mb-2">
                번역 키 <span class="text-red-600">*</span>
            </label>
            <input type="text" name="new_trans_key" value="<?php echo htmlspecialchars($trans_key) ?>"
                   placeholder="예: credit_card, express_shipping, pending_approval"
                   class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white">
            <p class="text-gray-500 dark:text-gray-400 text-xs mt-1">영문, 숫자, 언더스코어 사용</p>
        </div>

        <!-- 기본 예제 안내 -->
        <div class="bg-blue-50 dark:bg-blue-900/20 border border-blue-200 dark:border-blue-800 rounded-lg p-4">
            <h4 class="font-semibold text-blue-900 dark:text-blue-200 text-sm mb-2">📝 사용 예제</h4>
            <ul class="text-xs text-blue-800 dark:text-blue-300 space-y-1">
                <li><strong>결제 방법:</strong> credit_card, debit_card, bank_transfer, paypal, naver_pay</li>
                <li><strong>배송:</strong> express_shipping, standard_shipping, economy_shipping</li>
                <li><strong>쿠폰:</strong> coupon_applied, coupon_expired, invalid_coupon</li>
                <li><strong>주문:</strong> pending_payment, preparing_shipment, shipped, delivered, cancelled</li>
            </ul>
        </div>

        <!-- 언어별 번역 -->
        <div class="border-t border-gray-200 dark:border-gray-700 pt-6">
            <h3 class="text-lg font-semibold text-gray-900 dark:text-white mb-4">언어별 번역</h3>
            
            <div class="grid gap-4">
                <?php foreach ($supported_langs as $code => $name): ?>
                <div class="border border-gray-200 dark:border-gray-700 rounded-lg p-4">
                    <label class="block text-sm font-semibold text-gray-900 dark:text-white mb-2">
                        <?php echo htmlspecialchars($name) ?> (<?php echo strtoupper($code) ?>)
                    </label>
                    <textarea name="trans_value[<?php echo htmlspecialchars($code) ?>]"
                              placeholder="번역 텍스트를 입력하세요"
                              class="w-full px-3 py-2 border border-gray-300 dark:border-gray-600 rounded-lg bg-white dark:bg-gray-700 text-gray-900 dark:text-white font-mono text-sm"
                              rows="2"><?php echo htmlspecialchars($translations[$code] ?? '') ?></textarea>
                </div>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- 버튼 -->
        <div class="flex gap-3 pt-4 border-t border-gray-200 dark:border-gray-700">
            <button type="submit" class="px-6 py-2 bg-blue-600 text-white rounded-lg hover:bg-blue-700 font-medium">
                <?php echo $is_new ? '추가' : '저장' ?>
            </button>
            <a href="<?php echo G5_ADMIN_URL ?>/translation_shop_list.php?section=<?php echo urlencode($section) ?>"
               class="px-6 py-2 bg-gray-300 dark:bg-gray-600 text-gray-900 dark:text-white rounded-lg hover:bg-gray-400 font-medium">
                취소
            </a>
        </div>
    </form>
</main>

<?php
admin_layout_end();
?>
