<?php
/**
 * Generic refund stubs for unsupported PGs to allow admin refund flow to operate.
 * Implement real API calls per PG in their plugin folders and replace these stubs.
 */

if (!function_exists('pp_audit_log')) {
    function pp_audit_log($pg, $action, $od_id, $data = []) {
        // best-effort: if pp_audit_log exists elsewhere this will be overridden
        error_log("[pp_audit_log] {$pg} {$action} {$od_id} " . json_encode($data));
    }
}

if (!function_exists('unionpay_refund_payment')) {
    function unionpay_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        $rid = 'unionpay-stub-' . time();
        pp_audit_log('unionpay', 'refund_stub', $od_id, ['refund_id'=>$rid,'amount'=>$amount,'reason'=>$reason]);
        return ['refund_id'=>$rid, 'amount'=>$amount, 'refunded_amount'=>$amount];
    }
}

if (!function_exists('alipay_refund_payment')) {
    function alipay_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        $rid = 'alipay-stub-' . time();
        pp_audit_log('alipay', 'refund_stub', $od_id, ['refund_id'=>$rid,'amount'=>$amount,'reason'=>$reason]);
        return ['refund_id'=>$rid, 'amount'=>$amount, 'refunded_amount'=>$amount];
    }
}

if (!function_exists('tenpay_refund_payment')) {
    function tenpay_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        $rid = 'tenpay-stub-' . time();
        pp_audit_log('tenpay', 'refund_stub', $od_id, ['refund_id'=>$rid,'amount'=>$amount,'reason'=>$reason]);
        return ['refund_id'=>$rid, 'amount'=>$amount, 'refunded_amount'=>$amount];
    }
}

if (!function_exists('wechat_refund_payment')) {
    function wechat_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        $rid = 'wechat-stub-' . time();
        pp_audit_log('wechat', 'refund_stub', $od_id, ['refund_id'=>$rid,'amount'=>$amount,'reason'=>$reason]);
        return ['refund_id'=>$rid, 'amount'=>$amount, 'refunded_amount'=>$amount];
    }
}

if (!function_exists('bankpay_refund_payment')) {
    function bankpay_refund_payment($default, $od_id, $amount = 0, $reason = '') {
        $rid = 'bankpay-stub-' . time();
        pp_audit_log('bankpay', 'refund_stub', $od_id, ['refund_id'=>$rid,'amount'=>$amount,'reason'=>$reason]);
        return ['refund_id'=>$rid, 'amount'=>$amount, 'refunded_amount'=>$amount];
    }
}
