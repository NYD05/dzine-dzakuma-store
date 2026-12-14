<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Implemented and debugged Paystack webhook signatures and live key checks.
 *
 * Student input (requirements and testing, separate from coding):
 * - I tested live Mobile Money checkout and reported the messages I received.
 * - Implemented and debugged Paystack webhook signatures and live key checks.
 */

declare(strict_types=1);

function liveConfiguration(string $base, string $key, string $signer): bool {
    return preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?(?:/[a-zA-Z0-9_\x7e-]+)*$~D', $base) === 1
        && filter_var($base, FILTER_VALIDATE_URL)
        && preg_match('/^sk_live_[A-Za-z0-9_-]+$/D', $key)
        && ($signer === '' || preg_match('/^whsec_[A-Za-z0-9_-]+$/D', $signer));
}

function signedPayment(string $body, string $header, string $secret): bool {
    if (!$secret || strlen($header)>4096) return false;
    $signatures = [];
    $time = null;
    foreach (explode(',', $header) as $part) {
        $part = trim($part);
        if (preg_match('/^t=(\d{10})$/D', $part, $match)) $time = $match[1];
        if (preg_match('/^v1=whk_[^:]+:([0-9a-f]{128})$/D', $part, $match)) $signatures[] = $match[1];
    }
    if (!$time || abs(time()-(int)$time)>300) return false;
    $expected = hash_hmac('sha512', $time.'.'.$body, $secret);
    foreach ($signatures as $signature) {
        if (hash_equals($expected, $signature)) return true;
    }
    return false;
}

function verifyPaystackWebhook(string $body, array $headers, string $key, string $signer): bool {
    // When a dedicated signer is configured, require the timestamped signature.
    if ($signer !== '') {
        return signedPayment($body, $headers['HTTP_PAYSTACK_SIGNATURE'] ?? '', $signer);
    }
    $signature = $headers['HTTP_X_PAYSTACK_SIGNATURE'] ?? '';
    return $key !== '' && strlen($signature) === 128
        && hash_equals(hash_hmac('sha512', $body, $key), $signature);
}
