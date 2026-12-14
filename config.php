<?php
/*
 * AI Contribution: 15%
 * Independent Contribution: 85%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Diagnosed HTTPS detection
 * Student input (requirements and testing, separate from coding):
 * - I set up the merchant account and supplied the live configuration on Railway.
 */

declare(strict_types=1);
require_once __DIR__.'/payments.php';
$base = rtrim(getenv('DZINE_URL') ?: '', '/');
// Railway terminates HTTPS at its public edge. Use only its assigned host.
$domain = getenv('RAILWAY_PUBLIC_DOMAIN') ?: '';
if (getenv('RAILWAY_SERVICE_ID') && preg_match('/^[a-z0-9-]+(?:[.][a-z0-9-]+)*[.]railway[.]app$/D', $domain)) {
    $base = 'https://'.$domain;
    if (PHP_SAPI !== 'cli' && ($_SERVER['HTTP_HOST'] ?? '') === $domain) {
        if (($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https') {
            $_SERVER['HTTPS'] = 'on';
        } elseif (in_array($_SERVER['REQUEST_METHOD'], ['GET','HEAD'], true) &&
                  ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'http') {
            header('Location: '.$base.$_SERVER['REQUEST_URI'], true, 308);
            exit;
        }
    }
}
$key = getenv('DZINE_PAYSTACK_SECRET') ?: '';
$signer = getenv('DZINE_WEBHOOK_SECRET') ?: '';
if (PHP_SAPI !== 'cli') {
    $origin = 'https://'.($_SERVER['HTTP_HOST']??'').rtrim(dirname($_SERVER['SCRIPT_NAME']),'/');
    if (!in_array($_SERVER['HTTPS']??'', ['on','1'], true) || $base!==$origin) {
        http_response_code(403);
        exit('Use the secure store address.');
    }
    header('Strict-Transport-Security: max-age=86400');
}
if (!liveConfiguration($base,$key,$signer)) $key='';
$open = $key && getenv('DZINE_CHECKOUT')==='open' && function_exists('curl_init');
