<?php
/*
 * AI Contribution: 0%
 * Independent Contribution: 100%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - 
 *
 * Student input (requirements and testing, separate from coding):
 * - I requested product photo uploads in Studio.
 * - Wrote an isolated test for photo conversion and product publishing.
 */

// Runs against temporary data only. It never opens the live database.
if (PHP_SAPI!=='cli' || getenv('RAILWAY_VOLUME_MOUNT_PATH')) exit("Run this test outside the live service.\n");
if (!function_exists('imagewebp')) exit("Skipped: this PHP build has no WebP support.\n");
$dir=sys_get_temp_dir().'/dzine-upload-'.bin2hex(random_bytes(5));
mkdir($dir,0700);
$root=is_dir(__DIR__.'/html')?__DIR__.'/html':__DIR__.'/public';
$host='localhost:8097';
file_put_contents($dir.'/router.php','<?php $_SERVER["HTTPS"]="on";$_SERVER["SCRIPT_NAME"]="/index.php";require '.var_export($root.'/index.php',true).';');
$env=['DZINE_DATA_DIR'=>$dir,'DZINE_URL'=>'https://'.$host,'RAILWAY_SERVICE_ID'=>'test','PATH'=>getenv('PATH')];
$server=proc_open([PHP_BINARY,'-d','session.save_path='.$dir,'-S',$host,'-t',$root,$dir.'/router.php'],
    [1=>['file',$dir.'/server.log','w'],2=>['file',$dir.'/server.log','a']],$pipes,null,$env);
register_shutdown_function(function() use($dir,$server){
    proc_terminate($server);
    foreach (glob($dir.'/*') as $file) unlink($file);
    rmdir($dir);
});
$token=bin2hex(random_bytes(16));
$session=bin2hex(random_bytes(16));
function call(string $page,?array $fields=null): array {
    global $host,$session;
    $curl=curl_init('http://'.$host.'/?p='.$page);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_HEADER=>true,CURLOPT_COOKIE=>'dzinemerchant='.$session]);
    if ($fields) curl_setopt($curl,CURLOPT_POSTFIELDS,$fields);
    $raw=(string)curl_exec($curl);
    return [curl_getinfo($curl,CURLINFO_RESPONSE_CODE),$raw];
}
function confirm(bool $pass,string $label): void {
    if (!$pass) {fwrite(STDERR,"FAILED $label\n");exit(1);}
    echo "Passed $label\n";
}
for ($i=0;$i<40 && call('home')[0]!==200;$i++) usleep(150000);
$db=new PDO('sqlite:'.$dir.'/merchant.sqlite');
$db->exec("INSERT INTO users VALUES(1,'Test','test@example.org','x',1)");
$state=['uid'=>1,'revision'=>0,'role'=>1,'factor'=>true,'seen'=>time(),'csrf'=>$token,'collection2026'=>true,'bag'=>[]];
$data='';
foreach ($state as $name=>$value) $data.=$name.'|'.serialize($value);
file_put_contents($dir.'/sess_'.$session,$data);
confirm(call('studio')[0]===200,'administrator test session');
$image=imagecreatetruecolor(60,90);
imagefill($image,0,0,imagecolorallocate($image,20,90,70));
$base=['action'=>'upload','csrf'=>$token,'id'=>'0'];
$number=1000;
foreach (['jpeg','png','webp'] as $type) {
    ('image'.$type)($image,$dir.'/sample.'.$type);
    [$code,$raw]=call('edit',$base+['label'=>'Sample '.$type,'picture'=>new CURLFile($dir.'/sample.'.$type,'image/'.$type,'sample.'.$type)]);
    $number++;
    confirm($code===303 && str_contains($raw,'photo='.$number),$type.' photo upload');
    [$code,$raw]=call('image&id='.($number-1000));
    confirm($code===200 && str_contains($raw,'image/webp') && substr(explode("\r\n\r\n",$raw,2)[1],8,4)==='WEBP',$type.' converted to WebP');
}
file_put_contents($dir.'/fake.jpg','<?php echo 1;');
[$code]=call('edit',$base+['label'=>'Fake','picture'=>new CURLFile($dir.'/fake.jpg','image/jpeg','fake.jpg')]);
confirm($code===422,'disguised file refused');
$fields=['action'=>'save','csrf'=>$token,'id'=>'0','name'=>'Build Test Piece','description'=>'Temporary listing for the upload test.',
    'price'=>'99.50','category'=>'Women','photo'=>'1001','active'=>'1','S'=>'1','M'=>'2','L'=>'3','XL'=>'4'];
confirm(call('edit',$fields)[0]===303 && str_contains(call('shop')[1],'Build Test Piece'),'new product published with uploaded photo');
