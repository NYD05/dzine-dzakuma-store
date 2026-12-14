<?php
/*
 * AI Contribution: 35%
 * Independent Contribution: 65%
 * Estimates for this file. See README.md for the basis.
 *
 * AI-assisted sections:
 * - Built responsive catalogue, cart and checkout pages
 * Independently developed:
 * - I reused page layouts and form structures from my lab assignments, and built button hints and photo selection.
 *
 */
?><!doctype html>
<html lang="en">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>Dzine Dzakuma Ltd • Made in Ghana</title>
<link rel="stylesheet" href="assets/store.css">
<script nonce="<?= e($nonce) ?>" src="assets/store.js" defer></script>
<link rel="stylesheet" href="collection/looks.css">
</head>
<body>
<header>
<a class="wordmark" href="?p=home" title="Return to the homepage"><strong>Dzine Dzakuma</strong></a>
<nav>
<a href="?p=shop" title="Browse all clothing">Shop all</a>
<a href="?p=shop&amp;category=Women" title="Browse womenswear">Women</a>
<a href="?p=shop&amp;category=Men" title="Browse menswear">Men</a>
<a href="?p=story" title="Meet Dzine Dzakuma">Our story</a>
</nav>
<div class="tools">
<?php if ($user && $user['admin']): ?><a href="?p=studio" title="Manage inventory and orders">Studio</a><?php endif ?>
<a href="?p=<?= $user?'orders':'login' ?>" aria-label="Account" title="<?= $user?'Track your orders':'Sign in or create an account' ?>">
<svg viewBox="0 0 24 24"><circle cx="12" cy="7" r="4"/><path d="M4 22v-2a8 7 0 0 1 16 0v2"/></svg>
<span><?= $user?'Orders':'Sign in' ?></span></a>
<a href="?p=bag" title="Review your shopping bag" aria-label="Shopping bag, <?= $count ?> items">
<svg viewBox="0 0 24 24"><path d="M4 7h16l1 15H3zM8 10V6a4 4 0 0 1 8 0v4"/></svg><?= $count ?></a>
</div>
</header>
<?php if ($error || $notice): ?><div role="alert" class="<?= $error?'error':'notice' ?>"><?= e($error?:$notice) ?></div><?php endif ?>
<main>
<?php if ($page==='home'): ?>
<section class="hero">
<div class="copy">
<small>Accra, Ghana &nbsp; / &nbsp; Collection 01</small>
<h1>Ghanaian by<br><em>design.</em></h1>
<p>Expressive prints and easy silhouettes, made in Ghana for everyday wear and special occasions.</p>
<a class="btn gold" href="?p=shop" title="Browse the full collection">Shop the collection &nbsp; ↗</a>
</div>
<a class="feature" href="?p=shop" title="Browse clothing"><img src="collection/0.png" alt="Mosaic Blazer Dress in gold, plum and green"></a>
</section>
<?php endif ?>
<?php if ($page==='home' || $page==='shop'):
$category = in_array($_GET['category']??'',['Women','Men'],true)?$_GET['category']:'';
$search = is_string($_GET['q']??null)?substr(trim($_GET['q']),0,60):'';
$products = query("SELECT * FROM products WHERE active=1 AND (?='' OR category=?) AND instr(lower(name||' '||description),lower(?))>0 ORDER BY CASE WHEN photo IN (7,8) THEN 0 ELSE 1 END,id",[$category,$category,$search])->fetchAll();
?>
<section class="wrap">
<div class="line"><h2><?= $page==='home'?'The collection':($category?:'Shop all') ?></h2>
<?php if ($page==='home'): ?><a class="under" href="?p=shop" title="Search and filter all pieces">View all ↗</a>
<?php else: ?>
<form class="inline" method="get">
<input type="hidden" name="p" value="shop">
<input name="q" aria-label="Search clothing" type="search" placeholder="Search pieces" value="<?= e($search) ?>" maxlength="60">
<?php selectBox('Collection','category',[''=>'All','Women'=>'Women','Men'=>'Men'],$category); button('Search','Show matching pieces'); ?>
</form>
<?php endif ?></div>
<div class="grid">
<?php foreach ($products as $p): ?>
<a href="?p=product&amp;id=<?= $p['id'] ?>" title="View <?= e($p['name']) ?> and select a size">
<img loading="lazy" src="<?= photoPath($p['photo']) ?>" alt="<?= e($p['name']) ?>">
<div class="line"><h3><?= e($p['name']) ?></h3><?= money($p['price']) ?></div>
</a>
<?php endforeach ?>
<?php if (!$products): ?><p>No pieces matched. <a class="under" href="?p=shop">Clear filters</a></p><?php endif ?>
</div>
</section>
<?php elseif ($page==='product' && ($p=row('SELECT * FROM products WHERE active=1 AND id=?',[$id]))): ?>
<section class="wrap split">
<div>
<?php $dress = (int)$p['photo']===0; $second = $dress && ($_GET['look']??'')==='2'; ?>
<img src="<?= photoPath($second?6:(int)$p['photo']) ?>" alt="<?= e($p['name']) ?><?= $second?' styled with a shirt and tie':'' ?>">
<?php if ($dress): ?><nav class="looks" aria-label="Product photos">
<?php foreach ([1=>'View dress on its own',2=>'View dress with shirt and tie'] as $look=>$title): ?>
<a href="?p=product&amp;id=<?= (int)$id ?>&amp;look=<?= $look ?>" title="<?= $title ?>" aria-label="<?= $title ?>" aria-current="<?= ($look===2)===$second?'true':'false' ?>"><img src="collection/<?= $look===2?6:0 ?>.png" alt=""></a>
<?php endforeach ?></nav><?php endif ?>
</div>
<div>
<a class="under" href="?p=shop">← Collection</a>
<h2><?= e($p['name']) ?></h2><h3><?= money($p['price']) ?></h3>
<p><?= e($p['description']) ?></p>
<?php form('add',['id'=>$id]); $available=false; ?>
<fieldset><legend>Select size</legend>
<?php foreach(((int)$p["photo"]===5?["M"]:SIZES) as $size):
$stock=row('SELECT stock FROM sizes WHERE product=? AND size=?',[$id,$size])['stock'];
$available=$available||$stock; ?>
<label class="size" title="<?= $stock ?> available"><input type="radio" name="size" required value="<?= $size ?>" <?= $stock?'':'disabled' ?> <?= (int)$p['photo']===5?'checked':'' ?>><span><?= (int)$p["photo"]===5?"One size":$size ?></span></label>
<?php endforeach ?></fieldset>
<?php if ($available): input('Quantity','quantity','number',1,'min="1" max="10"'); button('Add to bag','Add this size and review your bag'); else: ?>Sold out<?php endif ?>
</form><p class="fine">Check the size and quantity before adding to your bag.</p>
</div></section>
<?php elseif (in_array($page,['security','claim','audit','factor','recover'],true)): require __DIR__.'/account.php'; ?>
<?php elseif ($page==='login'||$page==='register'): $new=$page==='register'; ?>
<section class="narrow">
<small><strong>Dzine Dzakuma Ltd</strong></small><h2><?= $new?'Create account':'Sign in' ?></h2>
<?php form($page);
if ($new) input('Full name','name','text','','minlength="2" maxlength="70" autocomplete="name"');
input('Email','email','email','','autocomplete="email" maxlength="180"');
input('Password','password','password','',$new?'minlength="10" maxlength="72" autocomplete="new-password"':'autocomplete="current-password"');
if ($new): ?>
<p class="fine">At least 10 characters, with uppercase and lowercase letters, a number and a symbol.</p>
<?php input('Confirm password','confirm','password','','autocomplete="new-password"'); endif;
button($new?'Create account':'Sign in',$new?'Save your details and return to sign in':'Open your bag or account'); ?>
</form>
<p><a class="under" href="?p=<?= $new?'login':'register' ?>"><?= $new?'Already registered? Sign in':'New here? Create an account' ?></a></p>
<?php if (!$new): ?><p><a class="under" href="?p=recover">Reset with Authenticator</a></p><?php endif ?>
<p class="fine">Use a unique password. <a class="under" href="?p=story">Privacy</a></p>
</section>
<?php elseif ($page==='bag'||$page==='checkout'): ?>
<section class="wrap"><h2><?= $page==='bag'?'Shopping bag':'Checkout' ?></h2>
<?php if (!$bag): ?><p>Your bag is empty.</p><a class="btn" href="?p=shop" title="Find pieces to add">Browse collection</a>
<?php else: ?><div class="split"><div>
<?php foreach($bag as $item): $args=['id'=>$item['id'],'size'=>$item['size']]; ?>
<article class="item"><img src="<?= photoPath($item['photo']) ?>" alt="">
<div><h3><?= e($item['name']) ?></h3><?= (int)$item['photo']===5?'One size':$item['size'] ?> &nbsp; × <?= $item['qty'] ?> &nbsp; · &nbsp; <?= money($item['subtotal']) ?>
<?php if ($page==='bag'): ?>
<div class="inline"><?php form('update',$args); input('Qty','quantity','number',$item['qty'],'min="1" max="10"'); button('Update','Recalculate your bag with this quantity','link'); ?></form>
<?php form('remove',$args); button('Remove','Remove this size from your bag','link'); ?></form></div>
<?php endif ?></div></article>
<?php endforeach ?></div>
<div class="panel"><h3>Order summary</h3><p>Delivery within Accra included</p><div class="line"><b>Total</b><b><?= money($total) ?></b></div>
<?php if ($page==='bag'): ?>
<a class="btn" href="?p=<?= $user?'checkout':'login' ?>" title="Enter delivery details after signing in"><?= $user?'Checkout':'Sign in to checkout' ?> →</a>
<?php form('clear'); button('Clear bag','Remove every item from your shopping bag','link'); ?></form>
<?php else:
form('checkout',['total'=>$total]);
input('Delivery phone number','phone','tel','','placeholder="0241234567" pattern="(0|\+233)[235][0-9]{8}"');
input('Street, area and town in Accra','address','text','','minlength="8" maxlength="220"');
selectBox('Payment method','channel',['mobile_money'=>'Mobile money','card'=>'Debit or credit card']); ?>
<?php if ($open): ?>
<p class="fine">Enter your MoMo number or card details on Paystack. Paystack will charge <?= money($total) ?> if you approve payment. Stock is held for 30 minutes.</p>
<?php button('Continue to Paystack','Open Paystack to complete your selected payment'); ?>
<?php else: ?><p role="alert" class="fine">Paystack is unavailable. No order has been placed.</p><?php endif ?>
</form>
<?php endif ?></div></div><?php endif ?></section>
<?php elseif ($page==='studio'||$page==='orders'): $staff=$page==='studio'; ?>
<section class="wrap"><div class="line"><h2><?= $staff?'Store studio':'My orders' ?></h2>
<?php form('logout');button('Sign out','End your session and empty the bag','link'); ?></form></div>
<p><a class="under" href="?p=security">Account security</a><?php if ($staff): ?> · <a class="under" href="?p=audit">Activity log</a><?php endif ?></p>
<?php if ($staff): ?>
<a href="?p=edit" class="btn" title="Create a new clothing listing">Add product</a>
<?php foreach(query('SELECT * FROM products') as $p): ?>
<article class="line"><b><?= e($p['name']) ?> <?= $p['active']?'':'(hidden)' ?></b>
<span><?php foreach(query('SELECT * FROM sizes WHERE product=?',[$p['id']]) as $s) echo e($s['size']).' · '.$s['stock'].' &nbsp; '; ?></span>
<a class="under" title="Update details, visibility or stock" href="?p=edit&amp;id=<?= $p['id'] ?>">Edit</a></article>
<?php endforeach ?><h2>All orders</h2>
<?php endif;
$orders=query('SELECT * FROM orders '.($staff?'':'WHERE customer=?').' ORDER BY created DESC',$staff?[]:[$user['id']])->fetchAll();
if (!$orders): ?><p>No orders yet. <a href="?p=shop" class="under">Explore the collection</a></p><?php endif ?>
<?php foreach($orders as $o): ?>
<article><div class="line"><b><?= e($o['ref']) ?></b><strong><?= e($o['status']) ?> · <?= money($o['total']) ?></strong></div>
<p>Updated <?= gmdate('j M Y, H:i',$o['updated']) ?> GMT · <?= e(str_replace('_',' ',$o['channel'])) ?></p>
<?php foreach(query('SELECT * FROM items WHERE ref=?',[$o['ref']]) as $line): ?>
<p><?= e($line['name']) ?> · <?= in_array($line['name'],[PHOTOS[5],'Kweku Azure Scarf'],true)?'One size':$line['size'] ?> × <?= $line['qty'] ?></p>
<?php endforeach ?>
<p><?= e($o['address']) ?> · <?= e($o['phone']) ?></p>
<?php if ($staff && isset(STEPS[$o['status']])): form('advance',['ref'=>$o['ref'],'status'=>$o['status']]);button('Mark as '.STEPS[$o['status']],'Update this order for the customer'); ?></form>
<?php elseif ($o['status']==='Pending' && $o['channel']!=='practice'): ?>
<?php if ($o['link']): ?><a href="<?= e($o['link']) ?>" class="under">Resume payment</a><?php endif ?>
<?php if (!$staff): form('verify',['ref'=>$o['ref']]);button('Check payment','Verify payment with Paystack'); ?></form><?php endif ?>
<?php elseif ($o['status']==='Review'): ?><p>Late payment received. Please contact the store before placing another order.</p>
<?php endif ?></article>
<?php endforeach ?></section>
<?php elseif ($page==='edit'):
$p=row('SELECT * FROM products WHERE id=?',[$id])?:[];
?>
<section class="narrow"><a class="under" href="?p=studio">← Studio</a><h2><?= $id?'Edit piece':'New piece' ?></h2>
<details><summary title="Add a photo before filling out product details">Upload a product photo</summary>
<p class="fine">Upload first. This reloads the editor and selects your new photo.</p>
<?php form('upload',['id'=>$id]);input('Photo label','label','text','','maxlength="65"');
input('JPG, PNG or WebP · up to 5 MB','picture','file','','accept="image/jpeg,image/png,image/webp"');
button('Upload photo','Check and convert your photo, then reload the editor'); ?></form></details>
<?php $selected=filter_var($_GET['photo']??($p['photo']??0),FILTER_VALIDATE_INT);
if (!isset(photoOptions()[$selected])) $selected=0; ?>
<img class="preview" src="<?= photoPath($selected) ?>" alt="Selected product photo">
<?php form('save',['id'=>$id]);
input('Product name','name','text',$p['name']??'','maxlength="75"');
input('Description','description','text',$p['description']??'','maxlength="450" minlength="8"');
input('Price (GHS)','price','number',isset($p['price'])?$p['price']/100:'','min="0.01" step="0.01"');
selectBox('Category','category',['Women'=>'Women','Men'=>'Men'],$p['category']??'');
selectBox('Photo','photo',photoOptions(),$selected);
selectBox('Visibility','active',[1=>'Published',0=>'Hidden'],$p['active']??1);
foreach(SIZES as $size){
    $stock=row('SELECT stock FROM sizes WHERE product=? AND size=?',[$id,$size])['stock']??0;
    if ($id) hidden('old'.$size,$stock);
    input('Available units · '.(($p['photo']??null)==5 && $size==='M'?'One size (M)':$size),$size,'number',$stock,'min="0" max="9999"');
}
button('Save piece','Save the listing and stock for each size'); ?></form></section>
<?php elseif ($page==='story'): ?>
<section class="narrow"><small>Adjringanor, East Legon</small><h2>Our story</h2>
<p><strong>Dzine Dzakuma Ltd</strong> sells clothing made in Ghana. Our online collection brings the colours, prints and silhouettes of the business together in one place.</p>
<h3>Delivery</h3><p>Prices include delivery within Accra. Track your order in My orders.</p>
<h3>Privacy</h3><p>A session cookie keeps your bag and login active. We store account and order details for fulfilment and support. The payment provider handles payment credentials. Contact the store to request a correction or deletion.</p>
</section>
<?php else: ?><section class="wrap"><h2><?= $page==='denied'?'Staff access required':($page==='return'?'Payment check':'Piece unavailable') ?></h2><a href="?p=shop" class="under">Return to shop</a></section>
<?php endif ?>
</main>
<footer><a class="wordmark" href="?p=home"><strong>Dzine Dzakuma</strong></a><a href="?p=story">Adjringanor, East Legon · Ghana</a><span>Mobile money · Card</span></footer>
</body></html>
