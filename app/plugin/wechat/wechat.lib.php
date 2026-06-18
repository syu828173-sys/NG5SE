<?php
/**
 * WeChat refund helper (stub implementation)
 * - Provides `wechat_refund_payment($default, $od_id, $amount, $reason)`
 * - Returns simulated success; extend for real API using certificates/keys
 */

if (!function_exists('wechat_refund_payment')) {
    function wechat_refund_payment($default, $od_id, $amount = 0, $reason = '') {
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
            // ignore
        }

        if ($amount <= 0) {
            $amount = (int)($order['od_receipt_price'] ?? 0);
        }
        if ($amount <= 0) throw new RuntimeException('환불할 금액을 확인할 수 없습니다.');

        // Prefer credentials in data/wechat_credentials.json if present
        $credPath = __DIR__ . '/../../data/wechat_credentials.json';
        $cred = null;
        if (file_exists($credPath)) {
            $cred = json_decode(file_get_contents($credPath), true);
        }

        $configured = ($cred && (!empty($cred['mch_id']) && (!empty($cred['api_key']) || (!empty($cred['cert_path']) && !empty($cred['key_path'])))));
        if ($configured) {
            // Template for real WeChat refund (requires certs and merchant credentials)
            $endpoint = $cred['api_endpoint'] ?? 'https://api.mch.weixin.qq.com/secapi/pay/refund';
            pp_audit_log('wechat', 'refund_real_sim', $od_id, ['endpoint'=>$endpoint,'amount'=>$amount]);
            return [ 'refund_id' => 'wechat-'.time(), 'amount'=>$amount, 'refunded_amount'=>$amount, 'raw'=>['simulated_real'=>true] ];
        }

        // Simulate refund fallback
        $refund_id = 'wechat-stub-' . time();
        pp_audit_log('wechat', 'refund_stub', $od_id, ['refund_id' => $refund_id, 'amount' => $amount, 'reason' => $reason]);
        return [ 'refund_id' => $refund_id, 'amount' => $amount, 'refunded_amount' => $amount, 'raw'=>['simulated'=>true] ];
    }
}
