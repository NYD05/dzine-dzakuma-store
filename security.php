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
 * - I chose Authenticator and requested restricted access to product uploads.
 * - No independent coding claimed for this file.
 * - Implemented Authenticator codes, session controls, login limits, audit logging and photo processing.
 */

declare(strict_types=1);

$db->exec("CREATE TABLE IF NOT EXISTS protection (
    uid INTEGER PRIMARY KEY REFERENCES users(id), secret TEXT, last_step INTEGER DEFAULT -1,
    revision INTEGER DEFAULT 0, disabled INTEGER DEFAULT 0);
    CREATE TABLE IF NOT EXISTS activity (
    actor INTEGER, action TEXT, detail TEXT, address TEXT, stamp INTEGER);
    CREATE TABLE IF NOT EXISTS credentials_log (
    subject TEXT, address TEXT, stamp INTEGER, failed INTEGER);
    CREATE INDEX IF NOT EXISTS failures ON credentials_log(subject,stamp);
    CREATE TABLE IF NOT EXISTS pictures (id INTEGER PRIMARY KEY AUTOINCREMENT, file TEXT UNIQUE, label TEXT);
    CREATE TABLE IF NOT EXISTS invitations (digest TEXT PRIMARY KEY);");

function vault(): string {
    return getenv('DZINE_DATA_DIR') ?: __DIR__;
}

function clientAddress(): string {
    $ip = $_SERVER['REMOTE_ADDR'] ?? 'cli';
    if (getenv('RAILWAY_SERVICE_ID')) {
        $forward = explode(',', $_SERVER['HTTP_X_FORWARDED_FOR'] ?? '');
        $edge = trim(end($forward));
        if (filter_var($edge,FILTER_VALIDATE_IP)) return $edge;
    }
    return $ip;
}

function audit(string $action, string $detail, ?int $actor=null): void {
    query('INSERT INTO activity VALUES(?,?,?,?,?)', [
        $actor ?? $_SESSION['uid'] ?? null, $action, $detail, clientAddress(), time()
    ]);
}

function passwordRules(string $password,string $email): void {
    check(strlen($password)>=10 && strlen($password)<=72 && !str_contains($password,chr(0))
        && preg_match('/[A-Z]/',$password) && preg_match('/[a-z]/',$password)
        && preg_match('/[0-9]/',$password) && preg_match('/[^a-zA-Z0-9\s]/',$password),
        'Use 10 to 72 bytes including uppercase, lowercase, a digit and a symbol.');
    $simple = preg_replace('/[^a-z]/','',strtolower($password));
    $local = explode('@',strtolower($email))[0];
    check(strtolower($password)!==strtolower($email) && strtolower($password)!==$local
        && !in_array($simple,explode(' ','password passwrd passcode welcome letmein iloveyou admin administrator qwerty abc abcdef ghana accra kumasi dzine dzakuma dzinedzakuma ash eshi ashesi changeme default secret football chelsea arsenal liverpool dragon monkey sunshine princess master superman michael shadow trustnoone test testing hello login guest computer freedom whatever charlie summer winter spring autumn january february march april may june july august september october november december monday tuesday wednesday thursday friday saturday sunday baseball soccer basketball blackstars ghanaian tema tamale takoradi africa nigeria student school university shopping shop store ecommerce mobile money paystack studio access security account internet keyboard asdfgh zxcvbn'),true)
        && !preg_match('/^(.{1,5})\\1+$/sD',$password),'Choose a less predictable password.');
}

function lockSeconds(int $count,int $unit): int {
    return match(true) {
        $count>=3*$unit=>900, $count>=2*$unit=>300, $count>=$unit=>60, default=>0
    };
}

function guardAttempts(string $email): void {
    query('DELETE FROM credentials_log WHERE stamp<?',[time()-86400]);
    foreach (['subject'=>[hash('sha256',$email),5],'address'=>[clientAddress(),20]] as $column=>[$value,$limit]) {
        $stats=row("SELECT count(*) n,max(stamp) last FROM credentials_log WHERE $column=? AND failed=1",[$value]);
        check((int)$stats['last']+lockSeconds((int)$stats['n'],$limit)<=time(),
            'Too many attempts. Wait a few minutes before trying again.');
    }
}

function recordAttempt(string $email,bool $ok): void {
    $id=hash('sha256',$email);
    if ($ok) query("UPDATE credentials_log SET subject=NULL WHERE subject=? AND failed=1",[$id]);
    query('INSERT INTO credentials_log VALUES(?,?,?,?)',[$id,clientAddress(),time(),(int)!$ok]);
}

// Limit automated account creation from one connection.
function guardRegistration(): void {
    $recent=row("SELECT count(*) n FROM credentials_log WHERE subject='registration' AND address=? AND stamp>?",
        [clientAddress(),time()-3600]);
    check((int)$recent['n']<10,'Too many new accounts from this connection. Try again in an hour.');
}

function accountBy(string $field,$value) {
    $where=$field==='email'?'u.email':'u.id';
    return row("SELECT u.*,p.secret,coalesce(p.disabled,0) disabled,coalesce(p.revision,0) revision
        FROM users u LEFT JOIN protection p ON u.id=p.uid WHERE $where=?",[$value]);
}

function factorKey(): string {
    $path=vault().'/auth.key';
    if (!is_file($path)) {
        check(!row('SELECT uid FROM protection WHERE secret IS NOT NULL LIMIT 1'),'Contact the store to restore authentication.');
        $out=@fopen($path,'xb');
        if ($out) {
            fwrite($out,random_bytes(32));
            fclose($out);
        }
    }
    $key=file_get_contents($path);
    check(strlen($key)===32,'Authentication key unavailable.');
    return $key;
}

function sealFactor(string $seed,int $uid): string {
    $iv=random_bytes(12);
    $cipher=openssl_encrypt($seed,'aes-256-gcm',factorKey(),OPENSSL_RAW_DATA,$iv,$tag,(string)$uid);
    check($cipher!==false,'Could not save authenticator.');
    return base64_encode($iv.$tag.$cipher);
}

function unsealFactor(array $account): string {
    $raw=base64_decode($account['secret'],true);
    $seed=openssl_decrypt(substr($raw,28),'aes-256-gcm',factorKey(),OPENSSL_RAW_DATA,
        substr($raw,0,12),substr($raw,12,16),(string)$account['id']);
    check(is_string($seed) && strlen($seed)===20,'Authentication unavailable. Contact the store.');
    return $seed;
}

function setupText(string $seed): string {
    $bits='';
    foreach(str_split($seed) as $c) $bits.=sprintf('%08b',ord($c));
    $text='';
    foreach(str_split($bits,5) as $chunk) $text.='ABCDEFGHIJKLMNOPQRSTUVWXYZ234567'[bindec($chunk)];
    return $text;
}

function otp(string $seed,int $step): string {
    $digest=hash_hmac('sha1',pack('N2',0,$step),$seed,true);
    $index=ord($digest[19]) & 15;
    $number=unpack('N',substr($digest,$index,4))[1] & 0x7fffffff;
    return sprintf('%06d',$number%1000000);
}

// Consume a time step atomically, including across concurrent sessions.
function consumeCode(array $a,string $code,?string $enrol=null): bool {
    if (!$enrol && !$a['secret']) return false;
    $seed=$enrol ?? unsealFactor($a);
    $now=intdiv(time(),30);
    foreach ([$now,$now-1,$now+1] as $step) {
        if (!hash_equals(otp($seed,$step),$code)) continue;
        if ($enrol) {
            query('INSERT OR IGNORE INTO protection(uid) VALUES(?)',[$a['id']]);
            return query('UPDATE protection SET secret=?,last_step=?,revision=revision+1
                WHERE uid=? AND secret IS NULL AND revision=? AND disabled=0',
                [sealFactor($seed,$a['id']),$step,$a['id'],$a['revision']])->rowCount()===1;
        }
        return query('UPDATE protection SET last_step=? WHERE uid=? AND last_step<? AND revision=? AND disabled=0',
            [$step,$a['id'],$step,$a['revision']])->rowCount()===1;
    }
    return false;
}

function completeLogin(array $a): void {
    $claim=!empty($_SESSION['claim_requested']);
    recordAttempt($a['email'],true);
    session_regenerate_id(true);
    $_SESSION=['uid'=>$a['id'],'revision'=>$a['revision'],'role'=>(int)$a['admin'],
        'factor'=>(bool)$a['secret'],'seen'=>time(),'collection2026'=>true,'bag'=>$_SESSION['bag']??[]];
    go($a['admin']?'studio':($claim?'claim':($_SESSION['bag']?'bag':'orders')),'Welcome, '.$a['name'].'.');
}

function challenge(array $a,?string $grant=null): void {
    session_regenerate_id(true);
    $_SESSION=['bag'=>$_SESSION['bag']??[],'collection2026'=>true,
        'claim_requested'=>!empty($_SESSION['claim_requested']),'pending'=>$a['id'],'until'=>time()+300,'revision'=>$a['revision'],'role'=>(int)$a['admin']];
    if ($grant) $_SESSION['grant']=$grant;
    if (!$a['secret']) $_SESSION['setup']=random_bytes(20);
    go('factor');
}

function pendingAccount(){
    if (($_SESSION['until']??0)<time()) return false;
    $a=accountBy('id',$_SESSION['pending']??0);
    return $a && !$a['disabled'] && $a['revision']===$_SESSION['revision']
        && (int)$a['admin']===$_SESSION['role'] ? $a : false;
}

function currentUser(){
    if (!isset($_SESSION['uid'])) return false;
    $a=accountBy('id',$_SESSION['uid']);
    if (!$a || $a['disabled'] || ($_SESSION['seen']??0)<time()-1800 ||
        $a['revision']!==($_SESSION['revision']??null) || (int)$a['admin']!==($_SESSION['role']??null)
        || (($a['admin'] || $a['secret']) && empty($_SESSION['factor']))) {
        session_regenerate_id(true);
        $_SESSION=['csrf'=>bin2hex(random_bytes(32)),'notice'=>'Please sign in again.'];
        return false;
    }
    $_SESSION['seen']=time();
    return $a;
}

function authAction(string $action,$user): void {
    if ($action==='factor') {
        $a=pendingAccount();
        check(!$user && $a,'Challenge expired. Sign in again.');
        guardAttempts($a['email']);
        if (!consumeCode($a,field('code',1,12),$_SESSION['setup']??null)) {
            recordAttempt($a['email'],false);
            throw new DomainException('Incorrect or already used code. Wait for a fresh code.');
        }
        if (isset($_SESSION['setup'])) audit('Authenticator linked','Account '.$a['id'],$a['id']);
        if (isset($_SESSION['grant'])) promoteInvited($a);
        completeLogin(accountBy('id',$a['id']));
    }
    if ($action==='recover') {
        check(!$user,'Sign out first.');
        $email=strtolower(field('email',5,180));
        guardAttempts($email);
        $a=accountBy('email',$email);
        $new=$_POST['password']??null;
        check(is_string($new) && $new===($_POST['confirm']??null),'Passwords must match.');
        passwordRules($new,$email);
        if (!$a || $a['disabled'] || $a['admin'] || !consumeCode($a,field('code',1,12))) {
            recordAttempt($email,false);
            throw new DomainException('Unable to reset. Use a fresh code for an enrolled customer account.');
        }
        replacePassword($a,$new);
    }
    if (!in_array($action,['enrol','change','claim'],true)) return;
    check($user,'Sign in first.');
    guardAttempts($user['email']);
    $old=$_POST['current']??null;
    if (!is_string($old) || !password_verify($old,$user['password'])) {
        recordAttempt($user['email'],false);
        throw new DomainException('Check your password.');
    }
    if ($action==='claim') claimAccess($user);
    if ($action==='enrol') {
        check(!$user['secret'],'Already enrolled.');
        challenge($user);
    }
    $new=$_POST['password']??null;
    check(is_string($new) && $new===($_POST['confirm']??null),'Passwords must match.');
    passwordRules($new,$user['email']);
    if ($user['secret'] && !consumeCode($user,field('code',1,12))) {
        recordAttempt($user['email'],false);
        throw new DomainException('Use a fresh authenticator code.');
    }
    replacePassword($user,$new);
}

function replacePassword(array $a,string $password): void {
    $hash=password_hash($password,PASSWORD_DEFAULT);
    atomic(function() use($a,$hash){
        query('INSERT OR IGNORE INTO protection(uid) VALUES(?)',[$a['id']]);
        check(query('UPDATE protection SET revision=revision+1 WHERE uid=? AND revision=? AND disabled=0',
            [$a['id'],$a['revision']])->rowCount(),'Account changed. Sign in again.');
        query('UPDATE users SET password=? WHERE id=?',[$hash,$a['id']]);
        audit('Password updated','Account '.$a['id'],$a['id']);
    });
    $_SESSION=[];
    session_regenerate_id(true);
    go('login','Password changed. Please sign in again.');
}

function photoOptions(): array {
    $list=PHOTOS;
    foreach(query('SELECT id,label FROM pictures ORDER BY id') as $pic) $list[1000+$pic['id']]=$pic['label'];
    return $list;
}
function photoPath(int $id): string {
    return $id<1000 ? "collection/$id.png" : '?p=image&amp;id='.($id-1000);
}
function uploadPhoto(): int {
    global $db;
    $file=$_FILES['picture']??[];
    check(($file['error']??1)===UPLOAD_ERR_OK && is_uploaded_file($file['tmp_name'])
        && $file['size']<=5000000,'Choose a JPG, PNG or WebP photo under 5 MB.');
    $path=$file['tmp_name'];
    $info=@getimagesize($path);
    check($info && in_array($info[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)
        && $info[0]*$info[1]<=12000000 && max($info[0],$info[1])<=6000,'Use a valid photo up to 12 megapixels.');
    $image=@imagecreatefromstring(file_get_contents($path));
    check($image,'Image could not be decoded.');
    $name=bin2hex(random_bytes(20)).'.webp';
    $target=vault().'/'.$name;
    check(imagewebp($image,$target,88) && is_file($target) && filesize($target)>0,'Unable to store the photo.');
    try {
        query('INSERT INTO pictures(file,label) VALUES(?,?)',[$name,field('label',2,65)]);
        $id=1000+(int)$db->lastInsertId();
        audit('Photo uploaded','Photo '.$id);
        return $id;
    } catch (Throwable $e) {
        @unlink($target);
        throw $e;
    }
}

// Only the digest, intended email and expiry are deployed. Bind the grant to a confirmed factor.
// Separate several invitations with semicolons. Each works for one email only.
function grantValid(string $email,string $digest): bool {
    foreach (explode(';',getenv('DZINE_INVITE') ?: '') as $entry) {
        $grant=explode('|',trim($entry));
        if (count($grant)===3 && $email===$grant[0] && time()<(int)$grant[1]
            && hash_equals($grant[2],$digest)) return true;
    }
    return false;
}

function claimAccess(array $user): void {
    $digest=hash('sha256',field('invite',1,128));
    check(grantValid($user['email'],$digest) && !row('SELECT digest FROM invitations WHERE digest=?',[$digest]),
        'This invitation is invalid, expired or already used.');
    challenge($user,$digest);
}

function promoteInvited(array $a): void {
    $digest=$_SESSION['grant'];
    check(grantValid($a['email'],$digest),'Invitation expired.');
    atomic(function() use($digest,$a){
        check(query('INSERT OR IGNORE INTO invitations VALUES(?)',[$digest])->rowCount(),'Invitation already used.');
        query('UPDATE users SET admin=1 WHERE id=?',[$a['id']]);
        query('UPDATE protection SET revision=revision+1 WHERE uid=?',[$a['id']]);
        audit('Studio activated','Invitation redeemed',$a['id']);
    });
}
