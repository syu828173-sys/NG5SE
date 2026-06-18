<?php
/**
 * Stripe Webhook endpoint
 * app/shop/stripe_webhook.php
 */
include_once('./_common.php');
include_once(G5_LIB_PATH . '/pp_security.lib.php');
include_once(G5_PLUGIN_PATH . '/stripe/stripe.lib.php');

// Stripe requires HTTPS; enforce if helper is used
pp_secure_headers();
pp_require_https();

$payload = file_get_contents('php://input');
$sig_header = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';
$secret = trim($default['de_stripe_webhook_secret'] ?? '');
if (!$secret) {
    $localPath = __DIR__ . '/../../data/stripe_webhook_secret.txt';
    if (is_file($localPath) && is_readable($localPath)) {
        $secret = trim(file_get_contents($localPath));
    }
}
if (!$secret) {
    http_response_code(400);
    echo 'webhook secret not configured';
    exit;
}

try {
    $event = stripe_verify_signature($payload, $sig_header, $secret);
} catch (Exception $e) {
    pp_audit_log('stripe', 'webhook_verify_fail', '', ['error' => pp_mask_sensitive($e->getMessage())]);
    http_response_code(400);
    echo 'invalid signature';
    exit;
}

$type = $event['type'] ?? '';
$obj = $event['data']['object'] ?? [];

// Handle checkout.session.completed and payment_intent.succeeded
if (in_array($type, ['checkout.session.completed', 'payment_intent.succeeded'], true)) {
    $od_id = $obj['client_reference_id'] ?? '';
    $payment_intent = $obj['payment_intent'] ?? ($obj['id'] ?? '');
    $session_id = $obj['id'] ?? '';
    if ($od_id) {
        try {
            $exists = sql_pdo_fetch("SELECT od_id, od_status FROM {$g5['g5_shop_order_table']} WHERE od_id = :oid", [':oid' => $od_id]);
            if ($exists && $exists['od_status'] !== '결제완료') {
                sql_pdo_query(
                    "UPDATE {$g5['g5_shop_order_table']} SET
                         od_status = '결제완료', od_tno = :tno, od_app_no = :app_no, od_pg = 'stripe', od_other_pay_type='stripe', od_receipt_time = :now
                     WHERE od_id = :oid",
                    [':tno'    => $payment_intent,
                     ':app_no' => $session_id,
                     ':now'    => G5_TIME_YMDHIS,
                     ':oid'    => $od_id]
                );
                pp_audit_log('stripe', 'webhook_mark_paid', $od_id, ['event' => $type]);
            }
        } catch (Exception $e) {
            pp_audit_log('stripe', 'webhook_db_error', $od_id, ['error' => pp_mask_sensitive($e->getMessage())]);
            http_response_code(500);
            echo 'db error';
            exit;
        }
    } else {
        pp_audit_log('stripe', 'webhook_no_order', '', ['event' => $type]);
    }
    http_response_code(200);
    echo 'ok';
    exit;
}

// Handle charge.refunded - log and mark order if full refund
if ($type === 'charge.refunded') {
    $charge_id = $obj['id'] ?? '';
    $amount_refunded = (int)($obj['amount_refunded'] ?? 0);
    // Try to find an order by od_tno matching payment_intent (best-effort skipped)
    pp_audit_log('stripe', 'charge_refunded', '', ['charge' => $charge_id, 'refunded' => $amount_refunded]);
    http_response_code(200);
    echo 'ok';
    exit;
}

// Unhandled events
pp_audit_log('stripe', 'webhook_unhandled', '', ['type' => $type]);
http_response_code(200);
echo 'ignored';
