<?php
/**
 * PayPal REST API v2 라이브러리
 * app/plugin/paypal/paypal.lib.php
 *
 * 함수 목록:
 *   paypal_base_url()
 *   paypal_get_access_token()
 *   paypal_create_order()
 *   paypal_get_order()
 *   paypal_capture_order()
 *   paypal_refund_capture()
 */
if (!defined('_GNUBOARD_')) exit;

if (!defined('PAYPAL_SANDBOX_URL')) define('PAYPAL_SANDBOX_URL', 'https://api-m.sandbox.paypal.com');
if (!defined('PAYPAL_LIVE_URL'))    define('PAYPAL_LIVE_URL',    'https://api-m.paypal.com');

function paypal_base_url(array $default): string
{
    return ($default['de_paypal_mode'] ?? 'sandbox') === 'live'
        ? PAYPAL_LIVE_URL : PAYPAL_SANDBOX_URL;
}

function _pp_curl(string $url): \CurlHandle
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

function _pp_exec(\CurlHandle $ch, string $ctx): array
{
    $res  = curl_exec($ch);
    $code = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    $err  = curl_error($ch);
    curl_close($ch);
    if ($err) throw new RuntimeException("[PayPal:{$ctx}] 네트워크 오류");
    $data = json_decode($res, true);
    if (!is_array($data)) throw new RuntimeException("[PayPal:{$ctx}] 응답 파싱 실패 HTTP {$code}");
    return ['code' => $code, 'data' => $data];
}

function paypal_get_access_token(array $default): string
{
    static $cache = [];
    $mode = $default['de_paypal_mode'] ?? 'sandbox';
    $key  = $mode . ':' . ($default['de_paypal_client_id'] ?? '');
    if (!empty($cache[$key])) return $cache[$key];

    $client_id = trim($default['de_paypal_client_id'] ?? '');
    $secret    = trim($default['de_paypal_secret']    ?? '');
    if (!$client_id || !$secret) throw new RuntimeException('[PayPal] API 키 미설정');

    $ch = _pp_curl(paypal_base_url($default) . '/v1/oauth2/token');
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => 'grant_type=client_credentials',
        CURLOPT_USERPWD    => $client_id . ':' . $secret,
        CURLOPT_HTTPHEADER => [
            'Accept: application/json',
            'Content-Type: application/x-www-form-urlencoded',
        ],
    ]);
    $r = _pp_exec($ch, 'auth');
    if ($r['code'] !== 200 || empty($r['data']['access_token'])) {
        error_log('[PayPal:auth] HTTP ' . $r['code'] . ' ' . ($r['data']['error'] ?? ''));
        throw new RuntimeException('[PayPal] 인증 실패');
    }
    return $cache[$key] = $r['data']['access_token'];
}

function paypal_create_order(
    array  $default,
    string $od_id,
    int    $amount,
    string $return_url,
    string $cancel_url,
    array  $items = []
): array {
    if ($amount <= 0 || $amount > 1_000_000_000) {
        throw new RuntimeException('[PayPal] 금액 범위 오류');
    }
    $token = paypal_get_access_token($default);

    $pu = [
        'reference_id' => substr(preg_replace('/[^a-zA-Z0-9_\-]/', '', $od_id), 0, 256),
        'amount'       => ['currency_code' => 'JPY', 'value' => (string)$amount],
    ];
    if ($items) {
        $pu['items'] = array_map(fn($it) => [
            'name'        => mb_substr(strip_tags($it['name'] ?? ''), 0, 127, 'UTF-8'),
            'unit_amount' => ['currency_code' => 'JPY', 'value' => (string)(int)($it['unit_amount'] ?? 0)],
            'quantity'    => (string)(int)($it['quantity'] ?? 1),
        ], array_slice($items, 0, 10));
    }

    $payload = json_encode([
        'intent'              => 'CAPTURE',
        'purchase_units'      => [$pu],
        'application_context' => [
            'return_url'  => $return_url,
            'cancel_url'  => $cancel_url,
            'user_action' => 'PAY_NOW',
            'brand_name'  => defined('G5_SHOP_NAME') ? G5_SHOP_NAME : '',
        ],
    ]);

    $idem = substr(md5($od_id . ($default['de_paypal_mode'] ?? '')), 0, 32);
    $ch   = _pp_curl(paypal_base_url($default) . '/v2/checkout/orders');
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'PayPal-Request-Id: ' . $idem,
            'Prefer: return=representation',
        ],
    ]);
    $r = _pp_exec($ch, 'create_order');
    if ($r['code'] !== 201 || empty($r['data']['id'])) {
        error_log('[PayPal:create_order] HTTP ' . $r['code'] . ' ' . ($r['data']['name'] ?? ''));
        throw new RuntimeException('[PayPal] 주문 생성 실패 HTTP ' . $r['code']);
    }
    $approve_url = '';
    foreach ($r['data']['links'] ?? [] as $link) {
        if (($link['rel'] ?? '') === 'approve') { $approve_url = $link['href']; break; }
    }
    if (!$approve_url) throw new RuntimeException('[PayPal] approve_url 없음');
    return ['id' => $r['data']['id'], 'approve_url' => $approve_url];
}

function paypal_get_order(array $default, string $paypal_order_id): array
{
    if (!preg_match('/^[A-Z0-9]{4,30}$/', $paypal_order_id)) {
        throw new RuntimeException('[PayPal] 잘못된 Order ID 형식');
    }
    $token = paypal_get_access_token($default);
    $ch    = _pp_curl(paypal_base_url($default) . '/v2/checkout/orders/' . $paypal_order_id);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $token,
        'Content-Type: application/json',
    ]);
    $r = _pp_exec($ch, 'get_order');
    if ($r['code'] !== 200 || empty($r['data']['status'])) {
        error_log('[PayPal:get_order] HTTP ' . $r['code']);
        throw new RuntimeException('[PayPal] 주문 조회 실패 HTTP ' . $r['code']);
    }
    $captures = $r['data']['purchase_units'][0]['payments']['captures'] ?? [];
    return [
        'status'   => $r['data']['status'],
        'captures' => $captures,
        'raw'      => $r['data'],
    ];
}

function paypal_capture_order(array $default, string $paypal_order_id): array
{
    if (!preg_match('/^[A-Z0-9]{4,30}$/', $paypal_order_id)) {
        throw new RuntimeException('[PayPal] 잘못된 Order ID 형식');
    }

    // 캡처 전 상태 확인 (이미 COMPLETED면 재캡처 불필요)
    try {
        $order_info = paypal_get_order($default, $paypal_order_id);
        if ($order_info['status'] === 'COMPLETED') {
            $cap = $order_info['captures'][0] ?? [];
            return [
                'status'          => 'COMPLETED',
                'capture_id'      => $cap['id'] ?? '',
                'captured_amount' => (int)($cap['amount']['value'] ?? 0),
            ];
        }
    } catch (RuntimeException $e) {
        error_log('[PayPal:pre_capture_check] ' . $e->getMessage());
    }

    $token = paypal_get_access_token($default);
    $idem  = substr(md5('cap_' . $paypal_order_id), 0, 32);
    $ch    = _pp_curl(paypal_base_url($default) . '/v2/checkout/orders/' . $paypal_order_id . '/capture');
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => '{}',
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'PayPal-Request-Id: ' . $idem,
            'Prefer: return=representation',
        ],
    ]);
    $r = _pp_exec($ch, 'capture');
    if (!in_array($r['code'], [200, 201])) {
        $name = $r['data']['name'] ?? '';
        if ($name !== 'ORDER_ALREADY_CAPTURED') {
            error_log('[PayPal:capture] HTTP ' . $r['code'] . ' ' . $name);
            throw new RuntimeException('[PayPal] 캡처 실패 HTTP ' . $r['code']);
        }
        error_log('[PayPal:capture] Already captured: ' . $paypal_order_id);
    }
    $status   = $r['data']['status'] ?? '';
    $captures = $r['data']['purchase_units'][0]['payments']['captures'][0] ?? [];
    if ($status !== 'COMPLETED' && ($captures['status'] ?? '') !== 'COMPLETED') {
        throw new RuntimeException('[PayPal] 캡처 미완료 상태: ' . $status);
    }
    return [
        'status'          => $status,
        'capture_id'      => $captures['id']              ?? '',
        'captured_amount' => (int)($captures['amount']['value'] ?? 0),
    ];
}

function paypal_refund_capture(
    array  $default,
    string $capture_id,
    int    $amount = 0,
    string $note   = ''
): array {
    if (!preg_match('/^[A-Z0-9]{4,30}$/', $capture_id)) {
        throw new RuntimeException('[PayPal] 잘못된 Capture ID 형식');
    }
    $payload_data = [];
    if ($amount > 0) {
        $payload_data['amount'] = ['currency_code' => 'JPY', 'value' => (string)$amount];
    }
    if ($note) {
        $payload_data['note_to_payer'] = mb_substr($note, 0, 255, 'UTF-8');
    }
    $payload  = $payload_data ? json_encode($payload_data) : '{}';
    $token    = paypal_get_access_token($default);
    $idem_key = substr(md5('ref_' . $capture_id . '_' . $amount), 0, 32);
    $ch       = _pp_curl(paypal_base_url($default) . '/v2/payments/captures/' . $capture_id . '/refund');
    curl_setopt_array($ch, [
        CURLOPT_POST       => true,
        CURLOPT_POSTFIELDS => $payload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $token,
            'PayPal-Request-Id: ' . $idem_key,
            'Prefer: return=representation',
        ],
    ]);
    $r = _pp_exec($ch, 'refund');
    if (!in_array($r['code'], [200, 201]) || empty($r['data']['id'])) {
        error_log('[PayPal:refund] HTTP ' . $r['code'] . ' ' . ($r['data']['message'] ?? ''));
        throw new RuntimeException('[PayPal] 환불 실패 HTTP ' . $r['code']);
    }
    return [
        'refund_id'       => $r['data']['id'],
        'status'          => $r['data']['status'],
        'refunded_amount' => (int)($r['data']['amount']['value'] ?? 0),
    ];
}
