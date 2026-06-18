<?php
/**
 * PayPay REST API 라이브러리
 * app/plugin/paypay/paypay.lib.php
 *
 * 함수 목록:
 *   paypay_base_url()
 *   paypay_build_auth_header()
 *   paypay_create_payment()
 *   paypay_get_payment_status()
 *   paypay_cancel_payment()
 *   paypay_refund_payment()
 */
if (!defined('_GNUBOARD_')) exit;

if (!defined('PAYPAY_PROD_URL'))    define('PAYPAY_PROD_URL',    'https://api.paypay.ne.jp');
if (!defined('PAYPAY_STAGING_URL')) define('PAYPAY_STAGING_URL', 'https://stg-api.paypay.ne.jp');

function paypay_base_url(array $default): string
{
    return ($default['de_paypay_mode'] ?? 'staging') === 'production'
        ? PAYPAY_PROD_URL : PAYPAY_STAGING_URL;
}

function paypay_load_local_credentials(): array
{
    $path = __DIR__ . '/../../data/paypay_credentials.json';
    if (!is_file($path) || !is_readable($path)) {
        return [];
    }
    $json = json_decode(file_get_contents($path), true);
    return is_array($json) ? $json : [];
}

function paypay_get_env_credentials(): array
{
    return [
        'api_key'      => getenv('PAYPAY_API_KEY') ?: getenv('DE_PAYPAY_API_KEY') ?: '',
        'api_secret'   => getenv('PAYPAY_API_SECRET') ?: getenv('DE_PAYPAY_API_SECRET') ?: '',
        'merchant_id'  => getenv('PAYPAY_MERCHANT_ID') ?: getenv('DE_PAYPAY_MERCHANT_ID') ?: '',
    ];
}

function _ppy_curl(string $url): \CurlHandle
{
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 20,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS      => 0,
    ]);
    return $ch;
}

function _ppy_exec(\CurlHandle $ch, string $ctx): array
{
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($err) throw new RuntimeException("[PayPay:{$ctx}] 네트워크 오류");
    $data = json_decode($res, true);
    if (!is_array($data)) throw new RuntimeException("[PayPay:{$ctx}] 응답 파싱 실패 HTTP {$code}");
    return ['code' => $code, 'data' => $data];
}

function paypay_build_auth_header(
    string $api_key,
    string $api_secret,
    string $method,
    string $path,
    string $body = ''
): string {
    $epoch     = time();
    $nonce     = bin2hex(random_bytes(16));
    $body_hash = $body !== '' ? base64_encode(hash('sha256', $body, true)) : 'empty';
    $message   = implode("\n", [$epoch, $nonce, strtoupper($method), $path, $body_hash]);
    $hmac      = base64_encode(hash_hmac('sha256', $message, $api_secret, true));
    return "hmac OPA-Auth:{$api_key}:{$epoch}:{$nonce}:{$hmac}";
}

function _ppy_headers(array $default, string $method, string $path, string $body = ''): array
{
    $api_key    = trim($default['de_paypay_api_key']    ?? '');
    $api_secret = trim($default['de_paypay_api_secret'] ?? '');
    $merchant_id = trim($default['de_paypay_merchant_id'] ?? '');

    if (!$api_key || !$api_secret) {
        $local = paypay_load_local_credentials();
        $api_key    = $api_key ?: trim($local['api_key'] ?? '');
        $api_secret = $api_secret ?: trim($local['api_secret'] ?? '');
        $merchant_id = $merchant_id ?: trim($local['merchant_id'] ?? $local['merchantId'] ?? '');
    }

    if (!$api_key || !$api_secret) {
        $env = paypay_get_env_credentials();
        $api_key    = $api_key ?: trim($env['api_key'] ?? '');
        $api_secret = $api_secret ?: trim($env['api_secret'] ?? '');
        $merchant_id = $merchant_id ?: trim($env['merchant_id'] ?? '');
    }

    if (!$api_key || !$api_secret) {
        throw new RuntimeException('[PayPay] API 키 미설정');
    }
    $headers = [
        'Content-Type: application/json',
        'Authorization: ' . paypay_build_auth_header($api_key, $api_secret, $method, $path, $body),
    ];
    if ($merchant_id) $headers[] = 'X-ASSUME-MERCHANT: ' . $merchant_id;
    return $headers;
}

function paypay_create_payment(
    array  $default,
    string $merchant_pay_id,
    int    $amount,
    string $order_desc,
    string $redirect_url,
    array  $items = []
): array {
    if ($amount <= 0 || $amount > 1_000_000_000) {
        throw new RuntimeException('[PayPay] 금액 범위 오류');
    }
    if (!preg_match('/^[a-zA-Z0-9_\-]{4,64}$/', $merchant_pay_id)) {
        throw new RuntimeException('[PayPay] 잘못된 merchant_pay_id 형식');
    }
    $rd_host   = parse_url($redirect_url, PHP_URL_HOST) ?? '';
    $self_host = parse_url(G5_URL,        PHP_URL_HOST) ?? '';
    if ($rd_host && $self_host && $rd_host !== $self_host) {
        throw new RuntimeException('[PayPay] 허용되지 않는 redirect URL');
    }

    $path = '/v1/qr/codes';

    $payment_items = [];
    foreach (array_slice($items, 0, 20) as $it) {
        $payment_items[] = [
            'name'      => mb_substr(strip_tags($it['name'] ?? ''), 0, 127, 'UTF-8'),
            'category'  => $it['category'] ?? '商品',
            'quantity'  => (int)($it['quantity'] ?? 1),
            'productId' => $it['it_id'] ?? '',
            'unitPrice' => ['amount' => (int)($it['unit_price'] ?? 0), 'currency' => 'JPY'],
        ];
    }

    $body_arr = [
        'merchantPaymentId' => $merchant_pay_id,
        'codeType'          => 'ORDER_QR',
        'redirectUrl'       => $redirect_url,
        'redirectType'      => 'WEB_LINK',
        'orderDescription'  => mb_substr(strip_tags($order_desc), 0, 255, 'UTF-8'),
        'amount'            => ['amount' => $amount, 'currency' => 'JPY'],
        'requestedAt'       => time(),
        'isAuthorization'   => false,
    ];
    if ($payment_items) $body_arr['orderItems'] = $payment_items;

    $payload = json_encode($body_arr, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    $headers = _ppy_headers($default, 'POST', $path, $payload);
    $ch      = _ppy_curl(paypay_base_url($default) . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $r = _ppy_exec($ch, 'create_payment');
    if ($r['code'] !== 201 || empty($r['data']['data']['url'])) {
        $rc = $r['data']['resultInfo'] ?? [];
        error_log('[PayPay:create_payment] HTTP ' . $r['code'] . ' ' . ($rc['message'] ?? ''));
        throw new RuntimeException('[PayPay] 결제 생성 실패 HTTP ' . $r['code']);
    }
    return [
        'url'      => $r['data']['data']['url'],
        'deeplink' => $r['data']['data']['deeplink'] ?? '',
    ];
}

function paypay_get_payment_status(array $default, string $merchant_pay_id): array
{
    if (!preg_match('/^[a-zA-Z0-9_\-]{4,64}$/', $merchant_pay_id)) {
        throw new RuntimeException('[PayPay] 잘못된 merchant_pay_id 형식');
    }
    $path    = '/v1/qr/code/payments/' . rawurlencode($merchant_pay_id);
    $headers = _ppy_headers($default, 'GET', $path);
    $ch      = _ppy_curl(paypay_base_url($default) . $path);
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $r = _ppy_exec($ch, 'get_status');
    if ($r['code'] !== 200 || empty($r['data']['data'])) {
        $rc = $r['data']['resultInfo'] ?? [];
        error_log('[PayPay:get_status] HTTP ' . $r['code'] . ' ' . ($rc['message'] ?? ''));
        throw new RuntimeException('[PayPay] 상태 조회 실패 HTTP ' . $r['code']);
    }
    $d = $r['data']['data'];
    return [
        'status'             => $d['status']          ?? '',
        'amount'             => (int)($d['amount']['amount'] ?? 0),
        'pay_pay_payment_id' => $d['payPayPaymentId'] ?? '',
    ];
}

function paypay_cancel_payment(array $default, string $merchant_pay_id): bool
{
    if (!preg_match('/^[a-zA-Z0-9_\-]{4,64}$/', $merchant_pay_id)) {
        throw new RuntimeException('[PayPay] 잘못된 merchant_pay_id 형식');
    }
    $path    = '/v1/qr/code/payments/' . rawurlencode($merchant_pay_id);
    $headers = _ppy_headers($default, 'DELETE', $path);
    $ch      = _ppy_curl(paypay_base_url($default) . $path);
    curl_setopt_array($ch, [
        CURLOPT_CUSTOMREQUEST => 'DELETE',
        CURLOPT_HTTPHEADER    => $headers,
    ]);
    $r = _ppy_exec($ch, 'cancel');
    if (!in_array($r['code'], [200, 204, 404])) {
        $rc = $r['data']['resultInfo'] ?? [];
        error_log('[PayPay:cancel] HTTP ' . $r['code'] . ' ' . ($rc['message'] ?? ''));
        throw new RuntimeException('[PayPay] 취소 실패 HTTP ' . $r['code']);
    }
    return true;
}

function paypay_refund_payment(
    array  $default,
    string $merchant_pay_id,
    string $refund_merchant_id,
    int    $amount,
    string $reason = ''
): array {
    if (!preg_match('/^[a-zA-Z0-9_\-]{4,64}$/', $merchant_pay_id)) {
        throw new RuntimeException('[PayPay] 잘못된 merchant_pay_id 형식');
    }
    if ($amount <= 0) throw new RuntimeException('[PayPay] 환불 금액 오류');

    $path    = '/v1/payments/refunds';
    $payload = json_encode([
        'merchantRefundId' => substr(preg_replace('/[^a-zA-Z0-9_\-]/', '', $refund_merchant_id), 0, 64),
        'paymentId'        => $merchant_pay_id,
        'amount'           => ['amount' => $amount, 'currency' => 'JPY'],
        'requestedAt'      => time(),
        'reason'           => mb_substr($reason ?: '返金', 0, 255, 'UTF-8'),
    ], JSON_UNESCAPED_UNICODE);

    $headers = _ppy_headers($default, 'POST', $path, $payload);
    $ch      = _ppy_curl(paypay_base_url($default) . $path);
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => $headers,
    ]);
    $r = _ppy_exec($ch, 'refund');
    if (!in_array($r['code'], [200, 201]) || empty($r['data']['data']['merchantRefundId'])) {
        $rc = $r['data']['resultInfo'] ?? [];
        error_log('[PayPay:refund] HTTP ' . $r['code'] . ' ' . ($rc['message'] ?? ''));
        throw new RuntimeException('[PayPay] 환불 실패 HTTP ' . $r['code']);
    }
    $d = $r['data']['data'];
    return [
        'refund_id'       => $d['merchantRefundId']   ?? $refund_merchant_id,
        'status'          => $d['status']             ?? '',
        'refunded_amount' => (int)($d['amount']['amount'] ?? $amount),
    ];
}
