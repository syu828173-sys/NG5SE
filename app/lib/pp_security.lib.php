<?php
/**
 * PayPal / PayPay 공통 보안 헬퍼
 * app/lib/pp_security.lib.php
 *
 * 이 파일은 paypal_checkout.php, paypal_return.php,
 * paypay_checkout.php, paypay_return.php 에서 include됩니다.
 */
if (!defined('_GNUBOARD_')) exit;

// ─── 보안 응답 헤더 ────────────────────────────────────
function pp_secure_headers(): void
{
    if (headers_sent()) return;
    header('X-Frame-Options: DENY');
    header('X-Content-Type-Options: nosniff');
    header('Referrer-Policy: strict-origin');
    header('Cache-Control: no-store, no-cache, must-revalidate, private');
    header('Pragma: no-cache');
}

// ─── HTTPS 강제 ────────────────────────────────────────
function pp_require_https(): void
{
    $is_https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off')
             || ($_SERVER['SERVER_PORT'] ?? 80) == 443
             || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';

    if (!$is_https && !defined('PP_SKIP_HTTPS_CHECK')) {
        $host = $_SERVER['HTTP_HOST'] ?? '';
        $uri  = $_SERVER['REQUEST_URI'] ?? '/';
        header('Location: https://' . $host . $uri, true, 301);
        exit;
    }
}

// ─── 로그인 필수 ───────────────────────────────────────
function pp_require_login(bool $is_ajax = false): void
{
    global $is_member;
    if ($is_member) return;

    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => '로그인이 필요합니다.', 'paypal_order_id' => '', 'redirect' => '']);
        exit;
    }
    global $g5;
    goto_url(G5_BBS_URL . '/login.php?url=' . urlencode(G5_SHOP_URL . '/cart'));
}

// ─── Rate Limiting (g5se 내장 check_rate_limit 활용) ───
/**
 * @param string $action  'paypal_checkout' | 'paypay_checkout' | 'capture'
 * @param int    $max     최대 허용 횟수
 * @param int    $window  윈도우(초)
 */
function pp_rate_limit(string $action, bool $is_ajax, int $max = 5, int $window = 60): void
{
    $key = $action . '_' . md5($_SERVER['REMOTE_ADDR'] ?? '');
    if (!check_rate_limit($key, $max, $window)) {
        pp_error_exit('결제 요청이 너무 많습니다. 잠시 후 다시 시도해주세요.', $is_ajax);
    }
}

// ─── 안전한 에러 출력 (내부 정보 노출 없음) ───────────
function pp_error_exit(string $user_msg, bool $is_ajax, string $log_detail = ''): void
{
    if ($log_detail) {
        // 로그: 민감 정보 마스킹 후 기록
        $safe_log = pp_mask_sensitive($log_detail);
        error_log('[PP_PAYMENT] ' . date('Y-m-d H:i:s') . ' | ' . $safe_log);
    }
    if ($is_ajax) {
        header('Content-Type: application/json; charset=utf-8');
        echo json_encode(['error' => $user_msg, 'paypal_order_id' => '', 'redirect' => '']);
        exit;
    }
    alert($user_msg, G5_SHOP_URL . '/cart');
}

// ─── 민감정보 마스킹 ───────────────────────────────────
function pp_mask_sensitive(string $msg): string
{
    // API key / secret 패턴 마스킹 (알파벳+숫자 32자 이상 → 일부만 표시)
    $msg = preg_replace_callback('/([A-Za-z0-9\-_]{8})([A-Za-z0-9\-_]{8,})([A-Za-z0-9\-_]{4})/',
        fn($m) => $m[1] . str_repeat('*', strlen($m[2])) . $m[3], $msg);
    // IP 주소는 그대로 유지 (로그 추적용)
    // od_id는 그대로 유지 (디버깅용)
    return $msg;
}

// ─── MySQL 명시적 잠금으로 이중결제(Race Condition) 방지
/**
 * GET_LOCK으로 od_id 단위 배타적 잠금 획득
 * 동일 od_id에 대한 동시 결제 처리를 DB 레벨에서 방지
 *
 * @param  string $od_id   주문 ID
 * @param  int    $timeout 대기 초
 * @return bool   잠금 성공 여부
 */
function pp_acquire_lock(string $od_id, int $timeout = 10): bool
{
    // od_id를 안전하게 lock 이름으로 변환 (MySQL 잠금명 최대 64자)
    $lock_name = 'pp_pay_' . substr(md5($od_id), 0, 24);
    $row = sql_pdo_fetch(
        "SELECT GET_LOCK(:name, :timeout) AS got",
        [':name' => $lock_name, ':timeout' => $timeout]
    );
    return !empty($row['got']);
}

/**
 * GET_LOCK 해제
 */
function pp_release_lock(string $od_id): void
{
    $lock_name = 'pp_pay_' . substr(md5($od_id), 0, 24);
    sql_pdo_query(
        "SELECT RELEASE_LOCK(:name)",
        [':name' => $lock_name],
        false
    );
}

// ─── 결제 감사 로그 기록 ───────────────────────────────
/**
 * @param string $pg      'paypal' | 'paypay'
 * @param string $event   'checkout' | 'capture' | 'error' | 'amount_mismatch'
 * @param string $od_id   주문 ID
 * @param array  $context 추가 컨텍스트 (금액, IP 등)
 */
function pp_audit_log(string $pg, string $event, string $od_id, array $context = []): void
{
    $ctx = array_merge([
        'ip'    => $_SERVER['REMOTE_ADDR'] ?? '',
        'agent' => substr($_SERVER['HTTP_USER_AGENT'] ?? '', 0, 80),
        'od_id' => $od_id,
    ], $context);

    // context에서 민감 키 제거
    unset($ctx['client_id'], $ctx['secret'], $ctx['api_key'], $ctx['api_secret']);

    $log = sprintf('[%s][%s][%s] %s',
        strtoupper($pg), strtoupper($event),
        date('Y-m-d H:i:s'),
        json_encode($ctx, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
    );
    error_log($log);
}

// ─── POST 전용 엔드포인트 강제 ─────────────────────────
function pp_require_post(bool $is_ajax): void
{
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        pp_error_exit('잘못된 요청입니다.', $is_ajax);
    }
}

// ─── Origin 검증 (AJAX 요청) ──────────────────────────
function pp_verify_origin(): void
{
    if (function_exists('check_request_origin')) {
        check_request_origin(G5_SHOP_URL);
    }
}

// ─── 결제 금액 최소값 검증 ─────────────────────────────
function pp_validate_amount(int $amount, bool $is_ajax): void
{
    if ($amount <= 0) {
        pp_error_exit('결제금액이 올바르지 않습니다.', $is_ajax,
            'Invalid amount: ' . $amount);
    }
    // 최대 결제 한도 (10억 JPY)
    if ($amount > 1_000_000_000) {
        pp_error_exit('결제금액이 허용 한도를 초과합니다.', $is_ajax,
            'Amount exceeds limit: ' . $amount);
    }
}
