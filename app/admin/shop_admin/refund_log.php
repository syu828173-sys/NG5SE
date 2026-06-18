<?php
$sub_menu = '400416';
require_once __DIR__.'/_common.php';
admin_require_login();
auth_check_menu($auth, $sub_menu, 'r');

$g5['title'] = '환불 로그';
admin_layout_start($g5['title'], 'shop');

$logFile = __DIR__ . '/../../..' . '/logs/refund_log.json';
// resolve to project root logs
$logFile = realpath(__DIR__ . '/../../../logs') ? realpath(__DIR__ . '/../../../logs') . '/refund_log.json' : __DIR__ . '/../../../logs/refund_log.json';

echo '<main class="flex-1 p-4 sm:p-6 lg:p-8 w-full">';
echo '<header class="flex items-center gap-3 mb-5"><h2 class="text-xl font-bold tracking-tight">' . htmlspecialchars($g5['title']) . '</h2></header>';
echo '<div class="legacy-admin-content">';

if (!file_exists($logFile)) {
    echo '<p>로그 파일이 존재하지 않습니다: ' . htmlspecialchars($logFile) . '</p>';
} else {
    $lines = file($logFile, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
    echo '<table class="tbl_head01 tbl_wrap"><thead><tr><th>시간</th><th>주문번호</th><th>PG</th><th>환불ID</th><th>금액</th><th>관리자</th><th>사유</th><th>Raw</th></tr></thead><tbody>';
    foreach ($lines as $ln) {
        $j = json_decode($ln, true);
        if (!$j) continue;
        echo '<tr>';
        echo '<td>' . htmlspecialchars($j['time'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($j['od_id'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($j['pg'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($j['refund_id'] ?? '') . '</td>';
        echo '<td>' . number_format((int)($j['amount'] ?? 0)) . '</td>';
        echo '<td>' . htmlspecialchars($j['admin'] ?? '') . '</td>';
        echo '<td>' . htmlspecialchars($j['reason'] ?? '') . '</td>';
        echo '<td><pre style="max-width:300px;white-space:pre-wrap;">' . htmlspecialchars(json_encode($j['raw'] ?? null, JSON_UNESCAPED_UNICODE|JSON_PRETTY_PRINT)) . '</pre></td>';
        echo '</tr>';
    }
    echo '</tbody></table>';
}

echo '</div></main>';
admin_layout_end();
?>
