<?php
function saveProduct(){
    global $db;
    $id = number('id',0);
    $name = field('name',2,75);
    $description = field('description',8,450);
    $price = field('price');
    check(preg_match('/^[0-9]{1,6}(?:\.[0-9]{1,2})?$/D',$price) && (float)$price>0,'Enter a positive price with up to two decimal places.');
    $values = [$name,$description,(int)round((float)$price*100),choice('category',['Women','Men']),number('photo',0,5),number('active',0,1)];
    atomic(function() use($id,$values,$db){
        if ($id) {
            check(row('SELECT id FROM products WHERE id=?',[$id]),'Unknown product.');
            query('UPDATE products SET name=?,description=?,price=?,category=?,photo=?,active=? WHERE id=?',[...$values,$id]);
        } else {
            query('INSERT INTO products VALUES(NULL,?,?,?,?,?,?)',$values);
            $id = $db->lastInsertId();
        }
        foreach(SIZES as $size){
            $stock = number($size,0,9999);
            if (isset($_POST['old'.$size])) {
                check(query('UPDATE sizes SET stock=? WHERE product=? AND size=? AND stock=?',
                    [$stock,$id,$size,number('old'.$size,0)])->rowCount(),'Stock changed. Reopen the product before saving.');
            } else {
                check(!row('SELECT * FROM sizes WHERE product=? AND size=?',[$id,$size]),'Reload the product.');
                query('INSERT INTO sizes VALUES(?,?,?)',[$id,$size,$stock]);
            }
        }
    });
    go('studio','Product saved.');
}
function handle($user){
    check(is_string($_POST['csrf']??null) && hash_equals($_SESSION['csrf'],$_POST['csrf']),'Session expired. Refresh the page.');
    $action = field('action');
    if (in_array($action,['login','register'],true)){
        check(!$user,'Sign out first.');
        $email = strtolower(field('email',5,180));
        check(filter_var($email,FILTER_VALIDATE_EMAIL),'Enter a valid email address.');
        $password = $_POST['password']??null;
        check(is_string($password) && $password!=='' && strlen($password)<=72 && !str_contains($password,"\0"),'Enter a password of up to 72 bytes.');
        if ($action==='register'){
            $name = field('name',2,70);
            check(preg_match("/^[\\p{L}][\\p{L} .'’-]*$/u",$name),'Enter your name using letters.');
            check(strlen($password)>=10 && preg_match('/[A-Z]/',$password) && preg_match('/[a-z]/',$password) && preg_match('/[0-9]/',$password) && preg_match('/[^a-zA-Z0-9\s]/',$password),'Use 10 or more characters including uppercase, lowercase, a number and a symbol.');
            check($password===($_POST['confirm']??null),'Passwords must match.');
            check(query('INSERT OR IGNORE INTO users(name,email,password) VALUES(?,?,?)',[$name,$email,password_hash($password,PASSWORD_DEFAULT)])->rowCount(),'Email already registered. Please sign in.');
            go('login','Account created. Sign in to continue.');
        }
        $ip = $_SERVER['REMOTE_ADDR'];
        query('DELETE FROM attempts WHERE stamp<?',[time()-300]);
        check(row('SELECT count(*) AS n FROM attempts WHERE ip=?',[$ip])['n']<10,'Too many attempts. Try again in five minutes.');
        $account = row('SELECT * FROM users WHERE email=?',[$email]);
        if (!$account || !password_verify($password,$account['password'])){
            query('INSERT INTO attempts VALUES(?,?)',[$ip,time()]);
            throw new DomainException('Incorrect email or password.');
        }
        session_regenerate_id(true);
        $_SESSION = ['collection2026'=>true,'uid'=>$account['id'],'bag'=>$_SESSION['bag']??[]];
        go($_SESSION['bag']?'bag':($account['admin']?'studio':'orders'),'Welcome, '.$account['name'].'.');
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
    if ($action==='save') saveProduct();
    if ($action==='advance'){
        $from = choice('status',array_keys(STEPS));
        check(query('UPDATE orders SET status=?,updated=? WHERE ref=? AND status=?',[STEPS[$from],time(),field('ref'),$from])->rowCount(),'Order changed or unpaid.');
        go('studio','Order updated.');
    }
    throw new DomainException('Unknown request.');
}
