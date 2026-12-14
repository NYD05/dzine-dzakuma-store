<?php
/*
 * AI Contribution: 100%
 * Independent Contribution: 0%
 *
 * AI-assisted sections:
 * - Wrote the Studio menu, overview, product, order, editor and activity screens.
 *
 * Student input (requirements and testing, separate from coding):
 * - I asked for a professional layout with a dedicated button for each task.
 */

// index.php has already confirmed that this visitor is an administrator.
function icon(string $name): void {
    $paths=[
        'overview'=>'<path d="M3 3h8v8H3zM13 3h8v5h-8zM13 10h8v11h-8zM3 13h8v8H3z"/>',
        'products'=>'<path d="M8 3 2 7l3 5 2-1v10h10V11l2 1 3-5-6-4a4 4 0 0 1-8 0z"/>',
        'add'=>'<path d="M12 4v16M4 12h16"/>',
        'orders'=>'<path d="M3 7l9-4 9 4v10l-9 4-9-4zM3 7l9 4 9-4M12 11v10"/>',
        'activity'=>'<path d="M8 6h13M8 12h13M8 18h13M3 6h1M3 12h1M3 18h1"/>',
        'security'=>'<path d="M5 11h14v10H5zM8 11V7a4 4 0 0 1 8 0v4"/>',
        'shop'=>'<path d="M14 4h6v6M20 4l-9 9M18 14v6H4V6h6"/>',
        'out'=>'<path d="M10 4H4v16h6M9 12h12M17 8l4 4-4 4"/>'
    ];
    echo '<svg viewBox="0 0 24 24" aria-hidden="true">'.$paths[$name].'</svg>';
}
function badge(string $text): void {
    echo '<span class="badge '.e(strtolower($text)).'">'.e($text).'</span>';
}
function sizesFor(array $p): array {
    return (int)$p['photo']===5 ? ['M'] : SIZES;
}
function sizeName(array $p,string $size): string {
    return (int)$p['photo']===5 ? 'One size' : $size;
}
function orderCard(array $o): void { ?>
<article class="card order">
<div class="top"><div><b><?= e($o['ref']) ?></b><small class="muted"><?= gmdate('j M Y, H:i',$o['created']) ?> GMT</small></div>
<div class="sum"><?php badge($o['status']) ?><strong><?= money($o['total']) ?></strong></div></div>
<div class="facts">
<div><h4>Items</h4><?php foreach(query('SELECT * FROM items WHERE ref=?',[$o['ref']]) as $line): ?>
<p><?= (int)$line['qty'] ?> × <?= e($line['name']) ?> (<?= in_array($line['name'],[PHOTOS[5],'Kweku Azure Scarf'],true)?'One size':e($line['size']) ?>)</p><?php endforeach ?></div>
<div><h4>Deliver to</h4><p><?= e($o['customer_name']) ?></p><p><?= e($o['address']) ?></p><p><?= e($o['phone']) ?></p></div>
<div><h4>Payment</h4><p><?= e(ucfirst(str_replace('_',' ',$o['channel']))) ?></p><p>Updated <?= gmdate('j M, H:i',$o['updated']) ?> GMT</p></div>
</div>
<?php if (isset(STEPS[$o['status']])): form('advance',['ref'=>$o['ref'],'status'=>$o['status']]);button('Mark as '.STEPS[$o['status']],'Update this order for the customer'); ?></form>
<?php elseif ($o['status']==='Review'): ?><p class="muted">Payment arrived after the stock hold ended. Contact the customer before sending anything.</p>
<?php elseif ($o['status']==='Pending'): ?><p class="muted">Waiting for the customer to finish paying. Do not pack this order yet.</p><?php endif ?>
</article>
<?php }

$tab=$page==='studio' ? ($_GET['tab']??'overview') : ($page==='audit'?'activity':'editor');
if (!in_array($tab,['overview','products','orders','activity','editor'],true)) $tab='overview';
$current=$tab==='editor' ? ($id?'products':'add') : $tab;
$counts=query('SELECT status,count(*) FROM orders GROUP BY status')->fetchAll(PDO::FETCH_KEY_PAIR);
$toPack=($counts['Paid']??0)+($counts['Packing']??0);
$menu=[
    'overview'=>['Overview','?p=studio','See what needs attention'],
    'products'=>['Products','?p=studio&tab=products','Edit products, prices and stock'],
    'add'=>['Add product','?p=edit','Create a new clothing listing'],
    'orders'=>['Orders','?p=studio&tab=orders','Pack and deliver customer orders'],
    'activity'=>['Activity log','?p=audit','See recent administrator changes'],
    'security'=>['Account security','?p=security','Change your password'],
    'shop'=>['View shop','?p=shop','See the store as a customer']
];
$orderQuery='SELECT orders.*,users.name AS customer_name FROM orders JOIN users ON users.id=customer ';
?>
<div class="studio">
<aside>
<p class="who"><small>Studio</small><b><?= e($user['name']) ?></b></p>
<nav aria-label="Studio">
<?php foreach($menu as $key=>[$label,$link,$tip]): ?>
<a href="<?= e($link) ?>" title="<?= e($tip) ?>"<?= $key===$current?' aria-current="page"':'' ?>><?php icon($key) ?><?= e($label) ?><?php if ($key==='orders' && $toPack): ?><i aria-label="<?= $toPack ?> to pack"><?= $toPack ?></i><?php endif ?></a>
<?php endforeach ?>
</nav>
<?php form('logout') ?><button title="End your session"><?php icon('out') ?>Sign out</button></form>
</aside>
<section class="desk">

<?php if ($tab==='overview'):
$live=row('SELECT count(*) n FROM products WHERE active=1')['n'];
$hidden=row('SELECT count(*) n FROM products WHERE active=0')['n'];
$sales=row("SELECT coalesce(sum(total),0) n FROM orders WHERE status IN ('Paid','Packing','Dispatched','Delivered')")['n'];
$low=query("SELECT products.id,name,photo,size,stock FROM products JOIN sizes ON product=products.id
    WHERE active=1 AND stock<=2 AND (photo<>5 OR size='M') ORDER BY stock,name,size")->fetchAll();
$recent=query($orderQuery.'ORDER BY created DESC LIMIT 3')->fetchAll(); ?>
<div class="head"><div><h2>Overview</h2><p class="muted">What needs your attention today.</p></div></div>
<div class="tiles">
<a class="card" href="?p=studio&amp;tab=orders&amp;show=pack" title="Open orders to pack"><span>Orders to pack</span><strong><?= $toPack ?></strong></a>
<a class="card" href="?p=studio&amp;tab=orders&amp;show=Dispatched" title="Open dispatched orders"><span>Out for delivery</span><strong><?= $counts['Dispatched']??0 ?></strong></a>
<a class="card" href="?p=studio&amp;tab=products" title="Open all products"><span>Published products</span><strong><?= $live ?></strong><?php if ($hidden): ?><em><?= $hidden ?> hidden</em><?php endif ?></a>
<div class="card"><span>Paid sales</span><strong><?= money($sales) ?></strong></div>
</div>
<h3>Quick actions</h3>
<div class="actions">
<a class="btn" href="?p=edit" title="Create a new clothing listing">Add product</a>
<a class="btn plain" href="?p=edit#photo" title="Upload a product photo">Upload photo</a>
<a class="btn plain" href="?p=studio&amp;tab=products" title="Change prices and available units">Update stock</a>
<a class="btn plain" href="?p=studio&amp;tab=orders&amp;show=pack" title="Pack paid orders">Process orders</a>
</div>
<h3>Low stock</h3>
<?php if (!$low): ?><p class="card muted">Every published size has more than two units.</p><?php else: ?>
<div class="card scroll"><table><thead><tr><th>Product</th><th>Size</th><th>Units</th><th><span class="sr">Action</span></th></tr></thead><tbody>
<?php foreach($low as $s): ?><tr><td><b><?= e($s['name']) ?></b></td><td><?= e(sizeName($s,$s['size'])) ?></td><td class="<?= $s['stock']?'few':'none' ?>"><?= $s['stock']?:'Sold out' ?></td>
<td class="do"><a class="btn plain small" href="?p=edit&amp;id=<?= (int)$s['id'] ?>#stock" title="Update units for this product">Restock</a></td></tr><?php endforeach ?>
</tbody></table></div><?php endif ?>
<h3>Latest orders</h3>
<?php if (!$recent): ?><p class="card muted">No orders yet.</p><?php endif ?>
<?php foreach($recent as $o) orderCard($o); ?>

<?php elseif ($tab==='products'):
$products=query('SELECT * FROM products ORDER BY active DESC,id DESC')->fetchAll(); ?>
<div class="head"><div><h2>Products</h2><p class="muted"><?= count($products) ?> in your catalogue.</p></div><a class="btn" href="?p=edit" title="Create a new clothing listing">Add product</a></div>
<div class="list">
<?php foreach($products as $p): $stock=query('SELECT size,stock FROM sizes WHERE product=?',[$p['id']])->fetchAll(PDO::FETCH_KEY_PAIR); ?>
<article class="card piece">
<img src="<?= photoPath((int)$p['photo']) ?>" alt="" loading="lazy">
<div class="info"><b><?= e($p['name']) ?></b><p class="muted"><?= e($p['category']) ?> · <?= money($p['price']) ?></p><?php badge($p['active']?'Published':'Hidden') ?></div>
<dl><?php foreach(sizesFor($p) as $size): $n=(int)($stock[$size]??0); ?><div class="<?= $n?($n<=2?'few':''):'none' ?>"><dt><?= sizeName($p,$size) ?></dt><dd><?= $n ?></dd></div><?php endforeach ?></dl>
<div class="row">
<a class="btn small" href="?p=edit&amp;id=<?= (int)$p['id'] ?>" title="Change details, price or photo">Edit</a>
<a class="btn plain small" href="?p=edit&amp;id=<?= (int)$p['id'] ?>#stock" title="Change available units">Stock</a>
<?php form('visibility',['id'=>$p['id'],'active'=>$p['active']?0:1]);button($p['active']?'Hide':'Publish',$p['active']?'Remove this product from the shop':'Show this product in the shop','plain small'); ?></form>
</div></article>
<?php endforeach ?></div>

<?php elseif ($tab==='orders'):
$filters=['all'=>['All',array_sum($counts)],'pack'=>['To pack',$toPack]];
foreach(['Dispatched','Delivered','Pending','Review','Expired'] as $status) $filters[$status]=[$status,$counts[$status]??0];
$show=$_GET['show']??'all';
if (!is_string($show) || !isset($filters[$show])) $show='all';
$where=match($show){'all'=>'','pack'=>"WHERE status IN ('Paid','Packing') ",default=>'WHERE status=? '};
$orders=query($orderQuery.$where.'ORDER BY created DESC',in_array($show,['all','pack'],true)?[]:[$show])->fetchAll(); ?>
<div class="head"><div><h2>Orders</h2><p class="muted">Pack paid orders, then send them out.</p></div></div>
<div class="pills" role="group" aria-label="Filter orders">
<?php foreach($filters as $key=>[$label,$n]): ?><a href="?p=studio&amp;tab=orders&amp;show=<?= e($key) ?>"<?= $key===$show?' aria-current="true"':'' ?>><?= e($label) ?> <span><?= $n ?></span></a><?php endforeach ?>
</div>
<?php if (!$orders): ?><p class="card muted">No orders here.</p><?php endif ?>
<?php foreach($orders as $o) orderCard($o); ?>

<?php elseif ($tab==='activity'): ?>
<div class="head"><div><h2>Activity log</h2><p class="muted">The latest 100 security and store changes.</p></div></div>
<div class="card scroll"><table><thead><tr><th>Time (GMT)</th><th>Change</th><th>Details</th><th>Account</th><th>Address</th></tr></thead><tbody>
<?php foreach(query('SELECT activity.*,users.name FROM activity LEFT JOIN users ON users.id=actor ORDER BY activity.rowid DESC LIMIT 100') as $entry): ?>
<tr><td class="when"><?= gmdate('j M Y, H:i',$entry['stamp']) ?></td><td><b><?= e($entry['action']) ?></b></td><td><?= e($entry['detail']) ?></td><td><?= e($entry['name']??'System') ?></td><td><?= e($entry['address']) ?></td></tr>
<?php endforeach ?></tbody></table></div>

<?php else:
$p=row('SELECT * FROM products WHERE id=?',[$id])?:[];
if ($id && !$p): ?>
<div class="head"><h2>Product not found</h2></div><a class="btn" href="?p=studio&amp;tab=products">Back to products</a>
<?php else:
$selected=filter_var($_GET['photo']??($p['photo']??0),FILTER_VALIDATE_INT);
// Keep typed details when the server asks for a correction. Stock always reloads from the database.
$typed=$error && ($_POST['action']??'')==='save';
$keep=fn($name,$saved)=>$typed && is_string($_POST[$name]??null) ? $_POST[$name] : $saved;
if ($typed) $selected=filter_var($keep('photo',$selected),FILTER_VALIDATE_INT);
if (!isset(photoOptions()[$selected])) $selected=0; ?>
<div class="head"><div><h2><?= $id?'Edit product':'Add product' ?></h2><p class="muted"><?= $id?e($p['name']):'Upload the photo first, then fill in the details.' ?></p></div><a class="btn plain" href="?p=studio&amp;tab=products" title="Return without saving">Back to products</a></div>
<div class="editor">
<div class="card" id="photo"><h3>Photo</h3>
<img class="preview" src="<?= photoPath($selected) ?>" alt="Selected product photo">
<?php form('upload',['id'=>$id]);input('Photo label','label','text','','maxlength="65"');
input('JPG, PNG or WebP, up to 5 MB','picture','file','','accept="image/jpeg,image/png,image/webp"'); ?>
<p class="fine">Uploading reloads this page, so upload before you change other details.</p>
<?php button('Upload photo','Check and convert your photo, then reload the editor','plain'); ?></form></div>
<?php form('save',['id'=>$id]); ?>
<div class="card"><h3>Details</h3>
<?php input('Product name','name','text',$keep('name',$p['name']??''),'maxlength="75"');
input('Description','description','text',$keep('description',$p['description']??''),'maxlength="450" minlength="8"'); ?>
<div class="pairs"><?php selectBox('Category','category',['Women'=>'Women','Men'=>'Men'],$keep('category',$p['category']??''));
input('Price (GHS)','price','number',$keep('price',isset($p['price'])?$p['price']/100:''),'min="0.01" step="0.01"');
selectBox('Photo','photo',photoOptions(),$selected);
selectBox('Visibility','active',[1=>'Published',0=>'Hidden'],$keep('active',$p['active']??1)); ?></div></div>
<div class="card" id="stock"><h3>Stock</h3><p class="muted">Units available to buy in each size.</p><div class="units">
<?php foreach(SIZES as $size){
    $stock=row('SELECT stock FROM sizes WHERE product=? AND size=?',[$id,$size])['stock']??0;
    if ($id) hidden('old'.$size,$stock);
    input(($p['photo']??null)==5 && $size==='M'?'One size (M)':$size,$size,'number',$stock,'min="0" max="9999"');
} ?></div></div>
<?php button($id?'Save changes':'Save product','Save the listing and stock for each size'); ?></form>
</div>
<?php endif; endif ?>
</section>
</div>
