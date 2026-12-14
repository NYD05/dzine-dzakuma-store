<?php
/*
 * AI Contribution: 40%
 * Independent Contribution: 60%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Debugged PHP registration, shopping bag updates, stock edits and staff access checks.
 *
 * Independently developed:
 * - I adapted form handling and shopping bag logic from my earlier e-commerce labs.
 */

function saveProduct(){
    global $db;
    $id = number('id',0);
    $name = field('name',2,75);
    $description = field('description',8,450);
    $price = field('price');
    check(preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D',$price) && (float)$price>0,'Enter a positive price with up to two decimal places.');
    $values = [$name,$description,(int)round((float)$price*100),choice('category',['Women','Men']),(int)choice('photo',array_map('strval',array_keys(photoOptions()))),number('active',0,1)];
    atomic(function() use($id,$values,$db){
        if ($id) {
            check(row('SELECT id FROM products WHERE id=?',[$id]),'Unknown product.');
            query('UPDATE products SET name=?,description=?,price=?,category=?,photo=?,active=? WHERE id=?',[...$values,$id]);
        } else {
            query('INSERT INTO products VALUES(NULL,?,?,?,?,?,?)',$values);
            $id = $db->lastInsertId();
        }
        audit('Product saved','Product '.$id.' / '.$values[0].' / pesewas '.$values[2].' / photo '.$values[4].' / visible '.$values[5]);
        foreach(SIZES as $size){
            $stock = number($size,0,9999);
            if ((string)$stock!==($_POST['old'.$size]??null)) audit('Stock changed','Product '.$id.' / '.$size.' to '.$stock);
            if (isset($_POST['old'.$size])) {
                check(query('UPDATE sizes SET stock=? WHERE product=? AND size=? AND stock=?',
                    [$stock,$id,$size,number('old'.$size,0)])->rowCount(),'Stock changed. Reopen the product before saving.');
            } else {
                check(!row('SELECT * FROM sizes WHERE product=? AND size=?',[$id,$size]),'Reload the product.');
                query('INSERT INTO sizes VALUES(?,?,?)',[$id,$size,$stock]);
            }
        }
    });
    go('studio&tab=products','Product saved.');
}
function handle($user){
    check(is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']),'Session expired. Refresh the page.');
    $action = field('action');
    authAction($action,$user);
    if (in_array($action,['login','register'],true)){
        check(!$user,'Sign out first.');
        $email = strtolower(field('email',5,180));
        check(filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid email address.');
        $password = $_POST['password']??null;
        check(is_string($password) && $password!=='' && strlen($password)<=72 && !str_contains($password,"\0"),'Enter a password of up to 72 bytes.');
        if ($action==='register'){
            $name = field('name',2,70);
            check(preg_match("/^[\\p{L}][\\p{L} .'’-]*$/u",$name),'Enter your name using letters.');
            passwordRules($password,$email);
            check($password===($_POST['confirm']??null),'Passwords must match.');
            guardRegistration();
            check(query('INSERT OR IGNORE INTO users(name,email,password) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)])->rowCount(),'Email already registered. Please sign in.');
            query("INSERT INTO credentials_log VALUES('registration',?,?,0)",[clientAddress(),time()]);
            go('login','Account created. Sign in to continue.');
        }
        guardAttempts($email);
        $account=accountBy('email',$email);
        if (!$account || $account['disabled'] || !password_verify($password,$account['password'])){
            recordAttempt($email,false);
            throw new DomainException('Incorrect email or password.');
        }
        if ($account['admin'] || $account['secret']) challenge($account);
        completeLogin($account);
    }
    if ($action==='logout'){
        $_SESSION=[];
        session_regenerate_id(true);
        go('home','Signed out.');
    }
    if ($action==='clear'){
        unset($_SESSION['bag']);
        go('bag','Bag cleared.');
    }
    if (in_array($action,['add','update','remove'],true)){
        $id = number('id');
        $size = choice('size',SIZES);
        $token = "$id-$size";
        if ($action==='remove'){
            unset($_SESSION['bag'][$token]);
            go('bag','Item removed.');
        }
        $qty = number('quantity',1,10) + ($action==='add'?($_SESSION['bag'][$token]??0):0);
        $p = row('SELECT stock,photo FROM sizes JOIN products ON product=id WHERE id=? AND size=? AND active=1',[$id,$size]);
        check($p && ((int)$p['photo']!==5 || $size==='M'),'Choose the available size.');
        check($p && $qty<=$p['stock'] && $qty<=10,'Quantity exceeds available stock or ten per size.');
        $_SESSION['bag'][$token]=$qty;
        go('bag','Shopping bag updated.');
    }
    check($user,'Sign in first.');
    if ($action==='checkout') checkout($user);
    if ($action==='verify'){
        $ref = field('ref');
        check(row('SELECT ref FROM orders WHERE customer=? AND ref=?',[$user['id'],$ref]),'Order unavailable.');
        settle($ref,gateway('verify/'.rawurlencode($ref)));
        go('orders','Payment checked.');
    }
    check($user['admin'],'Staff access required.');
    if ($action==='upload') {
        $photo=uploadPhoto();
        go('edit&id='.number('id',0).'&photo='.$photo,'Photo uploaded. Save the piece to publish it.');
    }
    if ($action==='save') saveProduct();
    if ($action==='visibility') {
        $id=number('id');
        $active=(int)choice('active',['0','1']);
        check(query('UPDATE products SET active=? WHERE id=?',[$active,$id])->rowCount(),'Unknown product.');
        audit('Visibility changed','Product '.$id.($active?' published':' hidden'));
        go('studio&tab=products',$active?'Product published.':'Product hidden from the shop.');
    }
    if ($action==='advance'){
        $from = choice('status',array_keys(STEPS));
        check(query('UPDATE orders SET status=?,updated=? WHERE ref=? AND status=?',[STEPS[$from],time(),field('ref'),$from])->rowCount(),'Order changed or unpaid.');
        audit('Order updated',field('ref').' to '.STEPS[$from]);
        go('studio&tab=orders','Order updated.');
    }
    throw new DomainException('Unknown request.');
}
