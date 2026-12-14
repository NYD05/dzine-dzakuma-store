<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Debugged stock reservations.
 *
 * Independently developed:
 * - I adapted database and product handling from my earlier labs.
 * - Implemented catalogue updates, cart totals and Paystack order processing.
 */

declare(strict_types=1);

const SIZES = ['S','M','L','XL'];
const STEPS = ['Paid'=>'Packing','Packing'=>'Dispatched','Dispatched'=>'Delivered'];
const PHOTOS = ['Mosaic Blazer Dress', 'Orbit Shirt', 'Lagoon Trouser Suit', 'Scarlet Blazer', 'Sunset Trouser Suit', 'Azure Scarf', 7=>'Midnight Panel Tee', 8=>'Citrus Leaf Shirt'];
require __DIR__.'/config.php';
umask(0077);
$db = new PDO('sqlite:'.(getenv('DZINE_DATA_DIR') ?: __DIR__).'/merchant.sqlite', null, null, [
    PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
]);
$db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000;');
function query(string $sql, array $params=[]): PDOStatement {
    global $db;
    $stmt = $db->prepare($sql);
    $stmt->execute($params);
    return $stmt;
}
function row(string $sql, array $params=[]){
    return query($sql,$params)->fetch();
}
function atomic(callable $fn){
    global $db;
    $db->exec('BEGIN IMMEDIATE');
    try {
        $value = $fn();
        $db->exec('COMMIT');
        return $value;
    } catch(Throwable $e) {
        $db->exec('ROLLBACK');
        throw $e;
    }
}
if (!row("SELECT name FROM sqlite_master WHERE name='users'")) {
    atomic(function() use ($db){
        if (row("SELECT name FROM sqlite_master WHERE name='users'")) return;
        $db->exec("CREATE TABLE users(id INTEGER PRIMARY KEY,name TEXT,email TEXT UNIQUE,password TEXT,admin INTEGER DEFAULT 0);
        CREATE TABLE attempts(ip TEXT,stamp INTEGER);
        CREATE TABLE products(id INTEGER PRIMARY KEY,name TEXT,description TEXT,price INTEGER,category TEXT,photo INTEGER,active INTEGER);
        CREATE TABLE sizes(product INTEGER REFERENCES products,size TEXT,stock INTEGER CHECK(stock>=0),PRIMARY KEY(product,size));
        CREATE TABLE orders(ref TEXT PRIMARY KEY,customer INTEGER REFERENCES users,phone TEXT,address TEXT,total INTEGER,channel TEXT,status TEXT,created INTEGER,updated INTEGER,link TEXT);
        CREATE TABLE items(ref TEXT REFERENCES orders,product INTEGER REFERENCES products,name TEXT,size TEXT,qty INTEGER,price INTEGER);
        CREATE INDEX owner ON orders(customer,created);
        CREATE INDEX contents ON items(ref);");
        $seed = [
            ['Mosaic Blazer Dress', 'Gold, plum and green prints meet a checkerboard lapel. Wear this belted mini dress on its own or layer it over a crisp white shirt.', 'Women', 680],
            ['Orbit Shirt', 'Concentric circles and angular gold lines frame a black button placket. Short sleeves finish with a narrow black cuff.', 'Men', 360],
            ['Lagoon Trouser Suit', 'Turquoise bands run through the black and white print of this open blazer and matching wide-leg trousers. The black top is styled separately.', 'Women', 890],
            ['Scarlet Blazer', 'A single-button jacket with a shaped waist, curved hem and gold detailing on a scarlet ground. Pair it with white trousers or dark denim.', 'Women', 520],
            ['Sunset Trouser Suit', 'A longline blazer and matching wide-leg trousers in amber, rust and deep blue. The open front leaves room for a simple camisole.', 'Women', 840],
            ['Azure Scarf', 'Electric blue florals cross fine gold lines on a black ground. Drape the scarf over a plain shirt to show the full print. Scarf only.', 'Men', 145]
        ];
        foreach($seed as $i=>[$name,$desc,$category,$price]){
            query('INSERT INTO products VALUES(?,?,?,?,?,?,?)',[$i+1,$name,$desc,$price*100,$category,$i,(int)(getenv('RAILWAY_SERVICE_ID') !== false)]);
            foreach(SIZES as $size) query('INSERT INTO sizes VALUES(?,?,?)',[$i+1,$size,0]);
        }
    });
}

// Upgrade only the original demo listings. Preserve stock, visibility and order snapshots.
if (row("SELECT id FROM products WHERE (id=1 AND name='Adwoa Dress') OR (id=2 AND name='Kofi Shirt') OR (id=3 AND name='Esi Wrap Dress') OR (id=4 AND name='Kwesi Kaftan') OR (id=5 AND name='Ama Batik Set') OR (id=6 AND name='Kojo Shirt') LIMIT 1")) {
    atomic(function(){
        $oldNames = ['Adwoa Dress', 'Kofi Shirt', 'Esi Wrap Dress', 'Kwesi Kaftan', 'Ama Batik Set', 'Kojo Shirt'];
        $seed = [
            ['Mosaic Blazer Dress', 'Gold, plum and green prints meet a checkerboard lapel. Wear this belted mini dress on its own or layer it over a crisp white shirt.', 'Women', 680],
            ['Orbit Shirt', 'Concentric circles and angular gold lines frame a black button placket. Short sleeves finish with a narrow black cuff.', 'Men', 360],
            ['Lagoon Trouser Suit', 'Turquoise bands run through the black and white print of this open blazer and matching wide-leg trousers. The black top is styled separately.', 'Women', 890],
            ['Scarlet Blazer', 'A single-button jacket with a shaped waist, curved hem and gold detailing on a scarlet ground. Pair it with white trousers or dark denim.', 'Women', 520],
            ['Sunset Trouser Suit', 'A longline blazer and matching wide-leg trousers in amber, rust and deep blue. The open front leaves room for a simple camisole.', 'Women', 840],
            ['Azure Scarf', 'Electric blue florals cross fine gold lines on a black ground. Drape the scarf over a plain shirt to show the full print. Scarf only.', 'Men', 145]
        ];
        foreach ($seed as $i=>[$name,$description,$category,$price]) {
            query('UPDATE products SET name=?,description=?,price=?,category=?,photo=? WHERE id=? AND name=?',
                [$name,$description,$price*100,$category,$i,$i+1,$oldNames[$i]]);
        }
    });
}
// Rename the six original products without changing order records or staff edits.
if (!row("SELECT name FROM sqlite_master WHERE name='catalogue_names_v2'")) {
    atomic(function() use ($db) {
        if (row("SELECT name FROM sqlite_master WHERE name='catalogue_names_v2'")) return;
        foreach (['Adwoa','Kojo','Naa','Akua','Esi','Kweku'] as $i=>$prefix) {
            $name = PHOTOS[$i];
            query('UPDATE products SET name=? WHERE id=? AND name=?', [$name,$i+1,$prefix.' '.$name]);
        }
        $db->exec('CREATE TABLE catalogue_names_v2 AS SELECT CURRENT_TIMESTAMP AS applied');
    });
}
// Apply the confirmed opening count only once, on untouched Railway inventory.
if (getenv('RAILWAY_SERVICE_ID') && !row("SELECT name FROM sqlite_master WHERE type='table' AND name='opening_inventory'")) {
    atomic(function() use ($db) {
        if (row("SELECT name FROM sqlite_master WHERE type='table' AND name='opening_inventory'")) return;
        $db->exec('CREATE TABLE opening_inventory(applied INTEGER, units INTEGER)');
        $units = 0;
        if (!row('SELECT ref FROM orders LIMIT 1') && !row('SELECT product FROM sizes WHERE stock<>0 LIMIT 1')) {
            foreach (PHOTOS as $photo=>$name) {
                $id = $photo+1;
                if (!row('SELECT id FROM products WHERE id=? AND name=? AND photo=?',[$id,$name,$photo])) continue;
                foreach ($photo===5 ? ['M'] : SIZES as $size) {
                    $units += 5 * query('UPDATE sizes SET stock=5 WHERE product=? AND size=?',[$id,$size])->rowCount();
                }
            }
        }
        query('INSERT INTO opening_inventory VALUES(?,?)',[time(),$units]);
    });
}

function check($valid, string $message){
    if (!$valid) throw new DomainException($message);
}
function field($name,$min=1,$max=100){
    $raw = $_POST[$name] ?? '';
    check(is_string($raw),'Invalid field format.');
    $value = preg_replace('/\s+/u',' ',trim($raw));
    check($value!==null && strlen($value)>=$min && strlen($value)<=$max && !preg_match('/[<>\x00-\x1f]/',$value),
        "Check the $name field. Use $min to $max characters without angle brackets.");
    return $value;
}
function number($name,$min=1,$max=1000000){
    $v = filter_var(field($name),FILTER_VALIDATE_INT,['options'=>['min_range'=>$min,'max_range'=>$max]]);
    check($v!==false,"Enter a whole number from $min to $max for $name.");
    return $v;
}
function choice($name,$options){
    $v = field($name);
    check(in_array($v,$options,true),"Choose a valid $name.");
    return $v;
}
function basket(){
    if (!isset($_SESSION['collection2026'])) {
        unset($_SESSION['bag']);
        $_SESSION['collection2026']=true;
    }
    $lines = [];
    foreach($_SESSION['bag']??[] as $token=>$qty){
        [$id,$size] = explode('-',$token);
        $p = row('SELECT * FROM products JOIN sizes ON product=id WHERE id=? AND size=?',[$id,$size]);
        check($p,'Item unavailable. Clear your bag and try again.');
        $lines[$token] = $p + ['qty'=>$qty,'subtotal'=>$p['price']*$qty];
    }
    return $lines;
}
function gateway($path,$payload=null){
    global $key;
    check($key && function_exists('curl_init'),'Paystack is unavailable.');
    $curl = curl_init('https://api.paystack.co/transaction/'.$path);
    curl_setopt_array($curl,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,
        CURLOPT_CONNECTTIMEOUT=>6, CURLOPT_PROTOCOLS=>CURLPROTO_HTTPS,
        CURLOPT_SSL_VERIFYPEER=>true, CURLOPT_SSL_VERIFYHOST=>2, CURLOPT_FOLLOWLOCATION=>false,
        CURLOPT_HTTPHEADER=>['Authorization: Bearer '.$key,'Content-Type: application/json']]);
    if ($payload) curl_setopt($curl,CURLOPT_POSTFIELDS,json_encode($payload));
    $raw = curl_exec($curl);
    $status = curl_getinfo($curl, CURLINFO_RESPONSE_CODE);
    check($raw !== false && $status >= 200 && $status < 300, 'Paystack did not confirm the request. Check My orders before trying again.');
    $response = json_decode($raw,true);
    check(($response['status']??false)===true,'Payment service unavailable. Check your orders before trying again.');
    return $response['data'];
}
function settle($ref,$data){
    atomic(function() use($ref,$data){
        $order = row('SELECT * FROM orders WHERE ref=?',[$ref]);
        check($order && ($data['status']??null)==='success' && $data['reference']===$ref &&
            $data['currency']==='GHS' && $data['amount']===(int)$order['total'] && ($data['domain']??'')==='live' && ($data['channel']??null)===$order['channel'],
            'Payment is unconfirmed. Check again in My orders.');
        if ($order['status']==='Pending') {
            query("UPDATE orders SET status='Paid',updated=? WHERE ref=?",[time(),$ref]);
        } elseif ($order['status']==='Expired') {
            query("UPDATE orders SET status='Review',updated=? WHERE ref=?",[time(),$ref]);
        }
    });
}
function expireHolds(){
    atomic(function(){
        foreach(query("SELECT ref FROM orders WHERE status='Pending' AND created<?",[time()-1800]) as $order){
            foreach(query('SELECT * FROM items WHERE ref=?',[$order['ref']]) as $item){
                query('UPDATE sizes SET stock=stock+? WHERE product=? AND size=?',[$item['qty'],$item['product'],$item['size']]);
            }
            query("UPDATE orders SET status='Expired',updated=? WHERE ref=?",[time(),$order['ref']]);
        }
    });
}
function checkout($user){
    global $open,$base;
    $phone = preg_replace('/[ -]/','',field('phone',10,18));
    check(preg_match('/^(?:0|\+233)[235]\d{8}$/D',$phone),'Enter a Ghana mobile number, e.g. 0241234567.');
    $address = field('address',8,220);
    check(preg_match('/\p{L}/u',$address),'Include your street and town.');
    $channel = choice('channel',['card','mobile_money']);
    check($open,'Online payment is not configured. No order has been placed.');
    $ref = 'DZ-'.bin2hex(random_bytes(10));
    $total = atomic(function() use($ref,$user,$phone,$address,$channel){
        $lines = basket();
        check($lines,'Your bag is empty.');
        $total = array_sum(array_column($lines,'subtotal'));
        check((string)$total===field('total'),'Prices changed. Review your bag first.');
        query('INSERT INTO orders VALUES(?,?,?,?,?,?,?,?,?,NULL)',[$ref,$user['id'],$phone,$address,$total,$channel,'Pending',time(),time()]);
        foreach($lines as $p){
            check($p['active'] && $p['stock'] >= $p['qty'],'Stock changed. Please update your bag.');
            query('UPDATE sizes SET stock=stock-? WHERE product=? AND size=?',[$p['qty'],$p['id'],$p['size']]);
            query('INSERT INTO items VALUES(?,?,?,?,?,?)',[$ref,$p['id'],$p['name'],$p['size'],$p['qty'],$p['price']]);
        }
        return $total;
    });

    try {
        $data = gateway('initialize',['amount'=>$total,'currency'=>'GHS','email'=>$user['email'],
            'reference'=>$ref,'channels'=>[$channel],'callback_url'=>$base.'/index.php?p=return']);
        $link = $data['authorization_url']??'';
        check(($data['reference']??null)===$ref && is_string($link) && preg_match('~^https://checkout\.paystack\.com/[A-Za-z0-9_-]+$~D',$link),'Unexpected payment URL.');
        query('UPDATE orders SET link=? WHERE ref=?',[$link,$ref]);
        unset($_SESSION['bag']);
        header('Location: '.$link,true,303);
        exit;
    } catch(Throwable $e){
        atomic(function() use ($ref){
            if (query("UPDATE orders SET status='Expired',updated=? WHERE ref=? AND status='Pending' AND link IS NULL",[time(),$ref])->rowCount()){
                foreach (query('SELECT * FROM items WHERE ref=?',[$ref]) as $line){
                    query('UPDATE sizes SET stock=stock+? WHERE product=? AND size=?',[$line['qty'],$line['product'],$line['size']]);
                }
            }
        });
        go('checkout','Paystack could not open. Your bag is saved. Please try again.');
    }
}


// One-time migration. Never replenish sold sizes on a restart.
if (!row("SELECT name FROM sqlite_master WHERE name='menswear_v3'")) {
    atomic(function() use ($db) {
        if (row("SELECT name FROM sqlite_master WHERE name='menswear_v3'")) return;
        $db->exec('CREATE TABLE menswear_v3(product INTEGER PRIMARY KEY)');
        $pieces = [
            7 => [32000,'A navy short-sleeved tee with a split neckline and a geometric chest panel in sand, blue and bronze.'],
            8 => [39000,'A short-sleeved button-up shirt with a pointed collar and a lime and plum leaf print. Shirt only.']
        ];
        foreach ($pieces as $photo=>[$price,$description]) {
            $live = (int)(bool)getenv('RAILWAY_SERVICE_ID');
            query('INSERT INTO products VALUES(NULL,?,?,?,?,?,?)',[PHOTOS[$photo],$description,$price,'Men',$photo,$live]);
            $product = $db->lastInsertId();
            query('INSERT INTO menswear_v3 VALUES(?)',[$product]);
            foreach (SIZES as $size) query('INSERT INTO sizes VALUES(?,?,?)',[$product,$size,5*$live]);
        }
    });
}
require_once __DIR__.'/security.php';
