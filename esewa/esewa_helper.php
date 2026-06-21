<?php
/**
 * eSewa ePay v2 helper functions
 * Docs: https://developer.esewa.com.np/
 *
 * Sandbox test credentials (already pre-filled in Settings):
 *   Merchant/Product code: EPAYTEST
 *   Secret key: 8gBm/:&EnhH.1/q
 *   Test eSewa ID: 9806800001 / 9806800002 ... | Password: Nepal@123 | MPIN: 1122 | OTP: 123456
 */

function esewa_base_url(string $mode): string {
    return $mode === 'live'
        ? 'https://epay.esewa.com.np/api/epay/main/v2/form'
        : 'https://rc-epay.esewa.com.np/api/epay/main/v2/form';
}

function esewa_status_url(string $mode): string {
    return $mode === 'live'
        ? 'https://epay.esewa.com.np/api/epay/transaction/status/'
        : 'https://rc.esewa.com.np/api/epay/transaction/status/';
}

/**
 * Builds the signature eSewa requires (HMAC-SHA256, base64 encoded)
 * over "total_amount,transaction_uuid,product_code"
 */
function esewa_make_signature(string $secretKey, float $totalAmount, string $uuid, string $productCode): string {
    $message = "total_amount={$totalAmount},transaction_uuid={$uuid},product_code={$productCode}";
    $hash = hash_hmac('sha256', $message, $secretKey, true);
    return base64_encode($hash);
}

/**
 * Returns an array of all hidden form fields needed to POST to eSewa.
 */
function esewa_build_payment_fields(PDO $pdo, float $amount, string $transactionUuid, string $successUrl, string $failureUrl): array {
    $merchantCode = get_setting($pdo, 'esewa_merchant_code', 'EPAYTEST');
    $secretKey    = get_setting($pdo, 'esewa_secret_key', '');

    $amount = round($amount, 2);
    $signature = esewa_make_signature($secretKey, $amount, $transactionUuid, $merchantCode);

    return [
        'amount'                => $amount,
        'tax_amount'            => 0,
        'total_amount'          => $amount,
        'transaction_uuid'      => $transactionUuid,
        'product_code'          => $merchantCode,
        'product_service_charge'=> 0,
        'product_delivery_charge'=> 0,
        'success_url'           => $successUrl,
        'failure_url'           => $failureUrl,
        'signed_field_names'    => 'total_amount,transaction_uuid,product_code',
        'signature'             => $signature,
    ];
}

/**
 * Calls eSewa's status-check API to confirm a transaction really completed.
 * Returns the decoded JSON response (array) or null on failure.
 */
function esewa_verify_status(PDO $pdo, float $totalAmount, string $transactionUuid): ?array {
    $mode = get_setting($pdo, 'esewa_mode', 'sandbox');
    $merchantCode = get_setting($pdo, 'esewa_merchant_code', 'EPAYTEST');

    $url = esewa_status_url($mode) . '?' . http_build_query([
        'product_code'     => $merchantCode,
        'total_amount'     => round($totalAmount, 2),
        'transaction_uuid' => $transactionUuid,
    ]);

    $ctx = stream_context_create(['http' => ['timeout' => 15]]);
    $resp = @file_get_contents($url, false, $ctx);
    if ($resp === false) {
        return null;
    }
    $data = json_decode($resp, true);
    return is_array($data) ? $data : null;
}
