<?php
/**
 * Stripe Checkout 간단 API 헬퍼
 * app/plugin/stripe/stripe.lib.php
 */
if (!defined('_GNUBOARD_')) exit;

function stripe_base_url(): string
{
    return 'https://api.stripe.com';
}

function stripe_load_local_credentials(): array
{
    $credPath = __DIR__ . '/../../data/stripe_credentials.json';
    if (!is_file($credPath) || !is_readable($credPath)) {
        return [];
    }
    $cred = json_decode(file_get_contents($credPath), true);
    return is_array($cred) ? $cred : [];
}

function stripe_get_secret_key(array $default): string
{
    $key = trim($default['de_stripe_secret_key'] ?? '');
    if (!$key) {
        $local = stripe_load_local_credentials();
        $key = trim($local['secret_key'] ?? '');
    }
    if (!$key) throw new RuntimeException('[Stripe] Secret Key 미설정');
    return $key;
}

function stripe_http_request(string $method, string $path, array $data = []): array
{
    $url = stripe_base_url() . $path;
    $ch = curl_init($url);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_TIMEOUT        => 30,
        CURLOPT_CONNECTTIMEOUT => 10,
        CURLOPT_SSL_VERIFYPEER => true,
        CURLOPT_SSL_VERIFYHOST => 2,
        CURLOPT_PROTOCOLS      => CURLPROTO_HTTPS,
        CURLOPT_FOLLOWLOCATION => false,
        CURLOPT_MAXREDIRS      => 0,
    ]);
    $headers = [
        'Authorization: Bearer ' . stripe_get_secret_key($GLOBALS['default'] ?? []),
    ];
    if ($method === 'POST') {
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
        $headers[] = 'Content-Type: application/x-www-form-urlencoded';
    }
    curl_setopt($ch, CURLOPT_HTTPHEADER, $headers);
    $res = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($err) {
        throw new RuntimeException('[Stripe] 네트워크 오류: ' . $err);
    }
    $json = json_decode($res, true);
    if (!is_array($json)) {
        throw new RuntimeException('[Stripe] 응답 파싱 실패 HTTP ' . $code);
    }
    if ($code >= 400) {
        $message = $json['error']['message'] ?? $json['error'] ?? 'Stripe API error';
        throw new RuntimeException('[Stripe] ' . $message);
    }
    return $json;
}

function stripe_create_checkout_session(
    array  $default,
    string $od_id,
    int    $amount,
    string $success_url,
    string $cancel_url
): array {
    if ($amount <= 0 || $amount > 1_000_000_000) {
        throw new RuntimeException('[Stripe] 금액 범위 오류');
    }
    $name = defined('G5_SHOP_NAME') ? G5_SHOP_NAME : 'Order';
    $data = [
        'payment_method_types[]' => 'card',
        'mode' => 'payment',
        'success_url' => $success_url,
        'cancel_url'  => $cancel_url,
        'line_items[0][price_data][currency]' => 'jpy',
        'line_items[0][price_data][product_data][name]' => mb_substr($name . ' ' . $od_id, 0, 127, 'UTF-8'),
        'line_items[0][price_data][unit_amount]' => (string)$amount,
        'line_items[0][quantity]' => '1',
        'client_reference_id' => $od_id,
    ];
    if (!empty($GLOBALS['member']['mb_email'])) {
        $data['customer_email'] = $GLOBALS['member']['mb_email'];
    }
    $result = stripe_http_request('POST', '/v1/checkout/sessions', $data);
    if (empty($result['id']) || empty($result['url'])) {
        throw new RuntimeException('[Stripe] Checkout Session 생성 실패');
    }
    return $result;
}

function stripe_retrieve_session(array $default, string $session_id): array
{
    if (!preg_match('/^cs_[A-Za-z0-9_]+$/', $session_id)) {
        throw new RuntimeException('[Stripe] 잘못된 세션 ID 형식');
    }
    return stripe_http_request('GET', '/v1/checkout/sessions/' . urlencode($session_id));
}

function stripe_refund(array $default, string $payment_intent_or_charge, ?int $amount = null): array
{
    if (!$payment_intent_or_charge) {
        throw new RuntimeException('[Stripe] 환불 대상 ID 미지정');
    }
    $data = [];
    // Stripe accepts either charge or payment_intent parameter
    if (strpos($payment_intent_or_charge, 'pi_') === 0) {
        $data['payment_intent'] = $payment_intent_or_charge;
    } else {
        $data['charge'] = $payment_intent_or_charge;
    }
    if ($amount !== null) {
        $data['amount'] = (string)$amount;
    }
    return stripe_http_request('POST', '/v1/refunds', $data);
}

function stripe_verify_signature(string $payload, string $sig_header, string $secret, int $tolerance = 300): array
{
    if (!$sig_header) throw new RuntimeException('[Stripe] 서명 헤더 없음');
    $pairs = explode(',', $sig_header);
    $sig = null; $ts = null;
    foreach ($pairs as $p) {
        [$k, $v] = array_map('trim', explode('=', $p, 2) + [1 => '']);
        if ($k === 't') $ts = $v;
        if ($k === 'v1') $sig = $v;
    }
    if (!$ts || !$sig) throw new RuntimeException('[Stripe] 서명 파싱 실패');
    if (abs(time() - (int)$ts) > $tolerance) throw new RuntimeException('[Stripe] 서명 타임아웃');
    $expected = hash_hmac('sha256', $ts . '.' . $payload, $secret);
    if (!hash_equals($expected, $sig)) throw new RuntimeException('[Stripe] 서명 불일치');
    $json = json_decode($payload, true);
    if (!is_array($json)) throw new RuntimeException('[Stripe] 페이로드 파싱 실패');
    return $json;
}
