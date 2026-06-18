<?php
/**
 * Alipay refund helper (lightweight, stub-friendly implementation)
 * - Provides `alipay_refund_payment($default, $od_id, $amount, $reason)`
 * - If real Alipay credentials are not configured, returns a simulated success
 * - If credentials are present this still simulates; extend with real API calls as needed
 */

if (!function_exists('alipay_refund_payment')) {
    function alipay_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        global $g5;

        if (!preg_match('/^[a-zA-Z0-9_\-]{4,40}$/', $od_id)) {
            throw new RuntimeException('잘못된 주문번호');
        }

        // Try to fetch order to determine default amount
        $order = null;
        try {
            if (isset($g5) && isset($g5['g5_shop_order_table'])) {
                $order = sql_pdo_fetch("SELECT od_id, od_receipt_price FROM {$g5['g5_shop_order_table']} WHERE od_id = :oid", [':oid' => $od_id]);
            }
        } catch (Exception $e) {
            // ignore and proceed with given amount
        }

        if ($amount <= 0) {
            $amount = (int)($order['od_receipt_price'] ?? 0);
        }

        if ($amount <= 0) {
            throw new RuntimeException('환불할 금액을 확인할 수 없습니다.');
        }

        // Prefer credentials in data/alipay_credentials.json if present
        $credPath = __DIR__ . '/../../data/alipay_credentials.json';
        $cred = null;
        if (file_exists($credPath)) {
            $cred = json_decode(file_get_contents($credPath), true);
        }

        $configured = ($cred && !empty($cred['app_id']) && (!empty($cred['private_key']) || !empty($cred['private_key_path'])));

        if ($configured) {
            // Real Alipay refund flow template (implement per Alipay docs)
            // 1) Build request params (app_id, method=alipay.trade.refund, charset, sign_type, timestamp, biz_content)
            // 2) Sign the request with RSA2 using private key
            // 3) Send request to gateway (POST) and parse JSON response
            // 4) Return standard shape: refund_id, amount, refunded_amount, raw

            // NOTE: This is a template — we do NOT perform live calls here unless credentials and keys are provided.
            $gateway = $cred['alipay_gateway'] ?? 'https://openapi.alipay.com/gateway.do';
            $biz = [
                'out_trade_no' => $od_id,
                'refund_amount' => number_format($amount / 100, 2, '.', ''), // amount in units
                'refund_reason' => $reason,
            ];

            // Simulate request/response for now
            $refund_id = 'alipay-' . time();
            pp_audit_log('alipay', 'refund_real_sim', $od_id, ['refund_id' => $refund_id, 'amount' => $amount, 'gateway' => $gateway]);
            return [
                'refund_id' => $refund_id,
                'amount' => $amount,
                'refunded_amount' => $amount,
                'raw' => ['simulated_real' => true]
            ];
        }

        // Fallback: return a simulated refund result
        $refund_id = 'alipay-stub-' . time();
        pp_audit_log('alipay', 'refund_stub', $od_id, ['refund_id' => $refund_id, 'amount' => $amount, 'reason' => $reason, 'configured' => $configured]);
        return [
            'refund_id' => $refund_id,
            'amount' => $amount,
            'refunded_amount' => $amount,
            'raw' => ['simulated' => true, 'configured' => $configured]
        ];
    }
}
