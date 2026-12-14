<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Wrote checks for webhook rejection.
 *
 * Student input (requirements and testing, separate from coding):
 * - I reported checkout errors during deployment.
 * - Wrote checks for HTTPS and Paystack connectivity.
 */

declare(strict_types=1);
if (PHP_SAPI !== 'cli') exit;
require __DIR__.'/config.php';
$ok = true;
function reportCheck(bool $pass, string $label): void {
    global $ok;
    $ok = $ok && $pass;
    echo ($pass ? 'PASS ' : 'BLOCKED ').$label.PHP_EOL;
}
reportCheck(in_array('sqlite', PDO::getAvailableDrivers(), true), 'PDO SQLite');
reportCheck(is_writable(getenv('DZINE_DATA_DIR') ?: __DIR__), 'private data directory');
reportCheck(liveConfiguration($base,$key,$signer), 'HTTPS origin and live secret formats');
reportCheck(function_exists('curl_init'), 'PHP cURL');
if (!$ok) exit(1);
function probe(string $url, array $headers=[]): array {
    $ch = curl_init($url);
    curl_setopt_array($ch,[CURLOPT_HTTPHEADER=>$headers,CURLOPT_RETURNTRANSFER=>true,
        CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,CURLOPT_SSL_VERIFYHOST=>2,CURLOPT_SSL_VERIFYPEER=>true,
        CURLOPT_FOLLOWLOCATION=>false,CURLOPT_TIMEOUT=>12]);
    $raw = curl_exec($ch);
    return [curl_getinfo($ch,CURLINFO_RESPONSE_CODE),(string)$raw];
}
[$code,$html]=probe($base.'/');
reportCheck($code===200 && str_contains($html,'Dzine Dzakuma'), 'verified HTTPS storefront');
[$code]=probe($base.'/index.php?p=webhook');
reportCheck($code===403, 'unsigned webhook probe rejected');
[$code,$body]=probe('https://api.paystack.co/balance',['Authorization: Bearer '.$key]);
$result=json_decode($body,true);
reportCheck($code===200 && ($result['status']??false)===true, 'Paystack read-only authentication (requires balance read permission)');
exit($ok ? 0 : 1);
