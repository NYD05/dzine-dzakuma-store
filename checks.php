<?php
/*
 * AI Contribution: 5%
 * Independent Contribution: 95%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Wrote tests for payment verification
 *
 * Student input (requirements and testing, separate from coding):
 * - I identified checkout and login issues to check during testing.
 * - Wrote test for stock handling and Authenticator sign-in.
 */

if (PHP_SAPI!=='cli') exit;
$dir = sys_get_temp_dir().'/dzine-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
foreach (['app.php','payments.php','config.php','security.php'] as $file) copy(__DIR__.'/'.$file,$dir.'/'.$file);
register_shutdown_function(function() use($dir){
    foreach (glob($dir.'/*') as $file) unlink($file);
    rmdir($dir);
});
putenv('DZINE_DATA_DIR='.$dir);
putenv('RAILWAY_SERVICE_ID');
putenv('DZINE_CHECKOUT=closed');
require $dir.'/app.php';
function expect($condition,$name){
    if (!$condition) throw new Exception($name);
    echo "Passed $name\n";
}
expect(!$open && !row('SELECT * FROM products WHERE active=1') && !row('SELECT * FROM sizes WHERE stock>0'),'closed by default');
$url='https://merchant.example/store';
$token='sk_live_'.bin2hex(random_bytes(20));
$secret='whsec_'.bin2hex(random_bytes(20));
expect(liveConfiguration($url,$token,$secret),'configuration format');
expect(liveConfiguration('https://school.example/~student/dzine',$token,$secret),'HTTPS user directory');
expect(!liveConfiguration('http://merchant.example',$token,$secret),'reject HTTP');
expect(!liveConfiguration($url,'sk_test_example',$secret),'reject sandbox key');
$t=time();
$payload='{}';
$sig='t='.$t.',v1=whk_dummy:'.hash_hmac('sha512',$t.'.'.$payload,$secret);
expect(signedPayment($payload,$sig,$secret),'signature');
expect(!signedPayment('changed',$sig,$secret) && !signedPayment($payload,'',$secret),'unsigned and tampered body');
$headers = ['HTTP_X_PAYSTACK_SIGNATURE'=>hash_hmac('sha512',$payload,$token)];
expect(liveConfiguration($url,$token,'') && !liveConfiguration($url,$token,'invalid'),'optional signer configuration');
expect(verifyPaystackWebhook($payload,$headers,$token,''),'live key signature');
expect(!verifyPaystackWebhook('changed',$headers,$token,'') &&
    !verifyPaystackWebhook($payload,[],$token,'') &&
    !verifyPaystackWebhook($payload,$headers,'wrong',''),'reject tampering, missing signature and wrong key');
expect(!verifyPaystackWebhook($payload,$headers,$token,$secret),'no downgrade');
expect(verifyPaystackWebhook($payload,['HTTP_PAYSTACK_SIGNATURE'=>$sig],$token,$secret),'timestamped webhook');
query("INSERT INTO users VALUES(1,'Test','test@example.org','x',0)");
foreach(['mobile_money','card'] as $channel){
    $ref='DZ-'.bin2hex(random_bytes(10));
    query("INSERT INTO orders VALUES(?,1,'','','100',?,'Pending',?,?,NULL)",[$ref,$channel,$t,$t]);
    $data=['status'=>'success','reference'=>$ref,'currency'=>'GHS','amount'=>100,'domain'=>'live','channel'=>$channel];
    foreach(['domain'=>'test','currency'=>'USD','reference'=>'other','amount'=>99,'status'=>'failed','channel'=>'other'] as $k=>$v){
        try {settle($ref,[$k=>$v]+$data);throw new Exception($k);}
        catch(DomainException $e){}
    }
    expect(row("SELECT status FROM orders WHERE ref=?",[$ref])['status']==='Pending',"$channel invalid payments refused");
    settle($ref,$data);
    settle($ref,$data);
    expect(row("SELECT status FROM orders WHERE ref=?",[$ref])['status']==='Paid',"$channel duplicate handled");
    query("UPDATE orders SET status='Expired' WHERE ref=?",[$ref]);
    settle($ref,$data);
    expect(row("SELECT status FROM orders WHERE ref=?",[$ref])['status']==='Review',"$channel late payment flagged");
}
expect(otp('12345678901234567890',1)==='287082','RFC 6238 six-digit suffix');
$seed=random_bytes(20);
$a=accountBy('id',1);
$code=otp($seed,intdiv(time(),30));
expect(consumeCode($a,$code,$seed),'enrol authenticator');
$a=accountBy('id',1);
expect(unsealFactor($a)===$seed && !consumeCode($a,$code),'encrypted key and replay prevention');
expect(lockSeconds(5,5)===60 && lockSeconds(40,20)===300 && lockSeconds(15,5)===900,'progressive lockouts');
expect(count(photoOptions())===8 && !isset(photoOptions()[6]),'eight products and separate alternate look');
for ($i=0;$i<10;$i++) {
    guardRegistration();
    query("INSERT INTO credentials_log VALUES('registration','cli',?,0)",[time()]);
}
$limited=false;
try {guardRegistration();} catch(DomainException $e) {$limited=true;}
expect($limited,'registration limit');
$one=hash('sha256','first');
$two=hash('sha256','second');
putenv('DZINE_INVITE=a@example.org|'.(time()+60).'|'.$one.';b@example.org|'.(time()+60).'|'.$two.';c@example.org|1|'.$one);
expect(grantValid('a@example.org',$one) && grantValid('b@example.org',$two) && !grantValid('b@example.org',$one)
    && !grantValid('c@example.org',$one) && !grantValid('','x'),'separate administrator invitations');
putenv('DZINE_INVITE=a@example.org|'.(time()+60).'|'.$one);
expect(grantValid('a@example.org',$one),'single invitation still accepted');
