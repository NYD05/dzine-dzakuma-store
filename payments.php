<?php
declare(strict_types=1);

function liveConfiguration(string $base, string $key, string $signer): bool {
    return preg_match('~^https://[a-z0-9.-]+(?::[0-9]{1,5})?(?:/[a-zA-Z0-9_\x7e-]+)*$~D', $base) === 1
        && filter_var($base, FILTER_VALIDATE_URL)
        && preg_match('/^sk_live_[A-Za-z0-9_-]+$/D', $key)
        && preg_match('/^whsec_[A-Za-z0-9_-]+$/D', $signer);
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
