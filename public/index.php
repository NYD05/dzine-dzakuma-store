<?php
/*
 * AI Contribution: 80%
 * Independent Contribution: 20%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Implemented request routing, session checks, webhook handling and form helpers.
 *
 * Student input (requirements and testing, separate from coding):
 * - I specified the registration redirect, account flow and button feedback.
 */

declare(strict_types=1);
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
ini_set('session.use_only_cookies','1');
ini_set('session.use_trans_sid','0');
ini_set('session.gc_maxlifetime','1800');
header('X-Frame-Options: DENY');
header('Permissions-Policy: camera=(), microphone=(), geolocation=(), payment=()');
header('Cross-Origin-Opener-Policy: same-origin');
$nonce=base64_encode(random_bytes(18));
header("Content-Security-Policy: script-src 'nonce-$nonce'; object-src 'none'; default-src 'self'; form-action 'self' https://checkout.paystack.com; frame-ancestors 'none'; base-uri 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
require dirname(__DIR__).'/app.php';
require dirname(__DIR__).'/actions.php';
if (($_GET['p']??'')==='webhook'){
    $body = file_get_contents('php://input', false, null, 0, 1048577);
    if (!$key || $_SERVER['REQUEST_METHOD']!=='POST' || strlen($body)>1048576 ||
        !verifyPaystackWebhook($body, $_SERVER, $key, $signer)) {
        http_response_code(403);
        exit;
    }
    $event = json_decode($body,true);
    $ref = $event['data']['reference']??null;
    if (($event['event']??'')==='charge.success' && is_string($ref) &&
        preg_match('/^DZ-[a-f0-9]{20}$/D',$ref) && row('SELECT ref FROM orders WHERE ref=?',[$ref])) {
        try {
            expireHolds();
            settle($ref,gateway('verify/'.$ref));
        } catch (Throwable $e) {
            http_response_code(503);
        }
    }
    exit;
}
if (($_GET['p']??'')==='image') {
    $photo=row('SELECT file FROM pictures WHERE id=?',[filter_var($_GET['id']??0,FILTER_VALIDATE_INT)]);
    if (!$photo || !preg_match('/^[a-f0-9]{40}\.webp$/D',$photo['file']) || !is_file(vault().'/'.$photo['file'])) {
        http_response_code(404);
        exit;
    }
    header('Content-Type: image/webp');
    readfile(vault().'/'.$photo['file']);
    exit;
}
session_name('dzinemerchant');
session_set_cookie_params(['httponly'=>true,'secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS']!=='off','samesite'=>'Lax','path'=>dirname($_SERVER['SCRIPT_NAME'])]);
session_start();
$_SESSION['csrf'] ??= bin2hex(random_bytes(32));
function go($page,$message=''){
    $_SESSION['notice']=$message;
    header('Location: ?p='.$page,true,303);
    exit;
}
function e($value){
    return htmlspecialchars((string)$value,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');
}
function money($v){
    return 'GH₵ '.number_format($v/100,$v%100?2:0);
}
function hidden($name,$value){
    echo '<input type="hidden" name="'.e($name).'" value="'.e($value).'">';
}
function form($action,$values=[]){
    echo '<form method="post"'.($action==='upload'?' enctype="multipart/form-data"':'').'>';
    foreach(['action'=>$action,'csrf'=>$_SESSION['csrf']]+$values as $name=>$value) hidden($name,$value);
}
function button($text,$tip,$class=''){
    echo '<button class="'.e($class).'" title="'.e($tip).'" data-tip="'.e($tip).'">'.e($text).'</button>';
}
function input($label,$name,$type='text',$value='',$attributes=''){
    echo '<label>'.e($label).'<input required name="'.e($name).'" type="'.$type.'" value="'.e($value).'" '.$attributes.'></label>';
}
function selectBox($label,$name,$options,$current=''){
    echo '<label>'.e($label).'<select required name="'.$name.'">';
    foreach($options as $k=>$v) echo '<option value="'.e($k).'" '.((string)$current===(string)$k?'selected':'').'>'.e($v).'</option>';
    echo '</select></label>';
}
expireHolds();
$user = currentUser();
$page = is_string($_GET['p']??null)?$_GET['p']:'home';
$id = filter_var($_GET['id']??0,FILTER_VALIDATE_INT)?:0;
$notice = $_SESSION['notice']??'';
unset($_SESSION['notice']);
$error='';
try {
    if ($_SERVER['REQUEST_METHOD']==='POST') handle($user);
    if ($page==='return'){
        $ref = $_GET['reference']??'';
        check(is_string($ref) && preg_match('/^DZ-[a-f0-9]{20}$/D',$ref) && row('SELECT ref FROM orders WHERE ref=?',[$ref]),'Invalid reference.');
        settle($ref,gateway('verify/'.$ref));
        go($user?'orders':'login','Payment checked. See My orders for status.');
    }
} catch (DomainException $ex){
    $error=$ex->getMessage();
    http_response_code(422);
} catch (Throwable $ex){
    error_log($ex->getMessage());
    $error='Request unsuccessful. Check your orders before trying again.';
    http_response_code(500);
}
if ($page==='factor' && !pendingAccount()) go('login','Please sign in again.');
if ($page==='claim' && !$user) $_SESSION['claim_requested']=true;
if (in_array($page,['orders','checkout','studio','edit','security','claim','audit']) && !$user) go('login','Please sign in first.');
if (in_array($page,['studio','edit','audit']) && !$user['admin']){
    http_response_code(403);
    $page='denied';
}
if ($user && in_array($page,['register','login'])) go('orders');
$bag = basket();
$total = array_sum(array_column($bag,'subtotal'));
$count = array_sum(array_column($bag,'qty'));
require dirname(__DIR__).'/views.php';
