<?php
if (PHP_SAPI!=='cli') exit;
$dir = sys_get_temp_dir().'/dzine-'.bin2hex(random_bytes(6));
mkdir($dir,0700);
foreach (['app.php','payments.php','config.php'] as $file) copy(__DIR__.'/'.$file,$dir.'/'.$file);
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
