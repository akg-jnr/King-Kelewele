<?php
// AI use: 20% AI-assisted, 80% independently coded. Did a substantial amount of debugging and code review.

require_once __DIR__.'/../app/Media.php';
$banners=mediaFiles('banner',true);
$cover=mediaFiles('combos')[0]??photosFor(1)[0]??'logo.webp';
function e($v){return htmlspecialchars((string)$v,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function money($p){return 'GH₵'.number_format($p/100,2);}
function hidden($k,$v){echo '<input type="hidden" name="'.e($k).'" value="'.e($v).'">';}
function form($action,$id=null){
 global $token,$page;
 echo '<form method="post" action="index.php?p='.$page.'">';
 hidden('token',$token);hidden('action',$action);if($id!==null)hidden('id',$id);
}
function input($label,$key,$v='',$type='text',$extra=''){
 echo '<label>'.e($label).'<input required type="'.$type.'" name="'.$key.'" value="'.e($v).'" '.$extra.'></label>';
}
$shop=in_array($role,['guest','customer']);
$links=['menu'=>'Menu','offers'=>'Offers','visit'=>'Find us','gallery'=>'Gallery','reviews'=>'Reviews'];
?>
<!doctype html><html lang="en"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>King Kelewele · <?=e(ucfirst($page))?></title>
<link rel="icon" type="image/png" sizes="180x180" href="/favicon.png">
<link rel="apple-touch-icon" href="/favicon.png">
<link rel="stylesheet" href="style.css"><link rel="stylesheet" href="counter.css"><link rel="stylesheet" href="shop-info.css">
<?php if (in_array($page,['home','menu'],true)): ?><script defer src="menu-filters.js"></script><?php endif ?>
<script defer src="account-notices.js"></script><script defer src="shop.js"></script>
<?php if ($page === 'home'): ?>
    <script defer src="king-header.js"></script>
<?php endif; ?>
</head>
<body><?php require __DIR__.'/ai.php';?>
<header><div class="wrap bar"><a class="brand" href="index.php"><img class="logo" src="logo.webp" alt=""> KING<br>KELEWELE</a>
<nav><?php foreach($links as $key=>$title):?><a <?=$page===$key?'aria-current="page"':''?> href="?p=<?=$key?>"><?=$title?></a><?php endforeach?></nav>
<div class="tools"><?php if($role==='owner'):?><a href="?p=staff" <?=$page==='staff'?'aria-current="page"':''?>>Staff management</a><?php endif?><?php if($role==='customer'):?><a href="?p=account" <?=$page==='account'?'aria-current="page"':''?>>Settings</a><?php endif;if($user):?><a href="?p=<?=$shop?'orders':'desk'?>"><?=$shop?'Orders':($role==='owner'?'Owner dashboard':'Kitchen')?></a><?php form('logout')?><button class="plain">Sign out</button></form><?php else:?><a href="?p=account">Sign in</a><?php endif?>
<?php if($shop):?><a class="btn" href="?p=bag">Bag (<?=$count?>)</a><?php endif?></div></div></header>
<?php if (mode()==='test' && !checkoutPaused()): ?>
<div class="notice" role="status"><?php if ($shop): ?>
Paystack test mode · No real charges, food or deliveries. Use only <a class="under" href="https://paystack.com/docs/payments/test-payments/" target="_blank" rel="noopener">Paystack test details</a>.
<?php else: ?>Test orders only · Do not prepare food, call customers, dispatch orders or collect money.<?php endif ?></div>
<?php elseif (checkoutPreviewAvailable() && $shop && in_array($page, ['menu','bag','orders'], true)): ?>
<div class="notice" role="status">Paystack activation is pending. <a class="under" href="?p=bag#preview">Preview checkout in your bag</a> or call <a href="tel:+233248031185">024 803 1185</a> to order.</div>
<?php elseif (checkoutPaused() && $shop && in_array($page, ['menu','bag','orders'], true)): ?>
<div class="notice" role="status">Online ordering is paused. Call <a href="tel:+233248031185">024 803 1185</a> for pickup or delivery.</div>
<?php elseif (mode() !== 'live' && in_array($page, ['bag', 'orders'], true)): ?>
<div class="notice"><?=mode()==='demo'?'Demo':'Test'?> checkout · No money will be charged and no food will be delivered.</div>
<?php endif ?>
<?php if($notice):?><div class="notice" role="status" <?=$page==='account'?'data-account-notice':''?>><?=e($notice)?> <a href="?p=bag"><?=$page==='menu'?'View bag →':''?></a></div><?php endif?>
<main>
<?php if($page==='menu'||$page==='bag'): require __DIR__.'/branch-picker.php'; endif; ?>
<?php if($page==='home'):?>
<section class="hero"><div class="wrap split"><div class="copy"><b class="kicker">★ &nbsp; KING KELEWELE &nbsp; / &nbsp; GHANA</b>
<h1>Sweet.<br>Spicy.<br><em>Royal.</em></h1><p>Golden bites of spiced plantain, served with your favourite sides.</p>
<a class="btn" href="?p=menu">Explore the menu &nbsp; →</a> <a class="under" href="?p=visit">Find a shop</a></div>
<?php if($banners):?><div class="feature"><?php reel($banners[0],'King Kelewele spotlight');?></div>
<?php else:?><div class="dish"><img src="<?=e($cover)?>" alt="King Kelewele meal"><div class="stamp">♛<br>KING FOR<br>A REASON</div></div><?php endif?></div></section>
<?php if($deal):?><a class="strip" href="?p=offers">✦ &nbsp; <?=e($deal['title'])?> · <?=$deal['percent']?>% off your bag through <?=e($deal['finish'])?> &nbsp; ✦</a><?php endif;endif?>
<div class="wrap content">
<?php if(in_array($page,['home','menu'])):?>
<small>01 / PICK YOUR FAVOURITES</small><h2>On the menu</h2>
<?php if(!$menu)echo 'Menu coming soon.';?>
<p>Groundnuts (peanuts) come free with food. You can ask us to leave them out, but our kitchen handles peanuts. <a class="help-link" href="?p=help#allergens">Allergen information</a></p>
<?php
$categories=[1=>'Kelewele',2=>'Proteins',3=>'Proteins',4=>'Proteins',7=>'Combos',8=>'Drinks'];
$filters=array_unique(array_intersect_key($categories,$cards));
if ($filters): ?>
<div class="menu-filters" role="group" aria-label="Filter menu" hidden>
<?php foreach (array_merge(['All'],$filters) as $category): ?>
<button type="button" data-filter="<?=e($category)?>" aria-pressed="<?=$category==='All'?'true':'false'?>" aria-controls="meal-list"><?=e($category)?></button>
<?php endforeach ?>
<span role="status" class="filter-count"></span>
</div>
<?php endif ?>
<div class="grid" id="meal-list"><?php foreach($cards as $id=>$variants):
$m=$variants[0];
if($id===4)$m['name']='Sausage';
if($id===2){$m['name']='Pork';$m['description']='Full pack or side';}
if($id===8){$m['name']='Fruit drink';$m['description']='Pineapple, mango, watermelon or orange';}
$photo=photosFor($id)[0]??match($id){7=>mediaFiles('combos')[0]??null,5=>photosFor(2)[0]??null,3=>null,9,10=>photosFor(8)[0]??null,default=>null};?><article data-category="<?=e($categories[$id]??'Other')?>">
<?php if($photo):?><img class="product" loading="lazy" src="<?=e($photo)?>" alt="<?=e($m['name'])?>"><?php endif?><h3><?=e($m['name'])?></h3><p><?=e($m['description'])?></p><?php if(count($variants)>1 && $shop):form('add');?>
<label><?=$id===4?'Price option':($id===2?'Portion':'Size')?><select name="id">
<?php foreach($variants as $v):?><option value="<?=$v['id']?>"><?=e($id===4?'':$v['name'].' · ')?><?=money($v['price'])?></option><?php endforeach?></select></label>
<?php else:foreach($variants as $v):?><strong><?=e($id==4?'':($id==2||$id==8?$v['name'].' · ':''))?><?=money($v['price'])?></strong><?php endforeach;if($shop)form('add',$m['id']);endif;
if($shop):foreach(choices($id) as $key=>$opts):?>
<label><?=ucfirst($key)?><select name="<?=$key?>" required>
<?php if($key!=='groundnuts'):?><option value="">Choose <?=$key?></option><?php endif?>
<?php foreach($opts as $opt):?><option><?=e($opt)?></option><?php endforeach?></select></label>
<?php endforeach;if($id===1&&$extra):?><label><input type="checkbox" name="extra"> Extra kelewele +<?=money($extra['price'])?></label><?php endif?>
<button aria-label="Add <?=e($m['name'])?>">+ Add to bag</button></form><?php endif?></article><?php endforeach?></div>
<p>Choose a meal, adjust quantities in your bag, then sign in to choose pickup or delivery. Ask staff about allergens before ordering.</p>
<?php if($page==='home'):foreach(['combos'=>'Meal combinations','stores'=>'At the shop','customers'=>'Enjoying King Kelewele'] as $folder=>$heading):
$pics=mediaFiles($folder);if(!$pics)continue; ?>
<section class="moments"><h3><?=e($heading)?></h3><div class="grid photos"><?php foreach(array_slice($pics,0,3) as $pic):?><a href="?p=gallery"><img loading="lazy" src="<?=e($pic)?>" alt="<?=e($heading)?>"></a><?php endforeach?></div><a class="under" href="?p=gallery">See the gallery →</a></section>
<?php endforeach;endif?>
<?php elseif($page==='visit'):?><h2>Find a shop</h2><div class="grid">
<?php foreach($branches as $b):
$directions = (int)$b['id'] === 1
    ? 'https://maps.app.goo.gl/HsTQT4dyUSR5iSGX6'
    : 'https://www.google.com/maps/dir/?api=1&destination='.rawurlencode($b['address']);
?>
<article><small>Branch hours</small><h3><?=e($b['name'])?></h3><p><?=e($b['address'])?></p><?=e(weeklyHoursLabel($s,$b['id']))?> · <?=shopOpen(shopSchedule($s,$b),new DateTimeImmutable())?'Open now':'Closed now'?><br><a class="under" href="<?=e($directions)?>">Get directions →</a></article><?php endforeach;if(!$branches)echo 'Locations coming soon.';?></div>
<?php elseif($page==='offers'):?><h2>Offers</h2><?php $deals=$s->all("SELECT d.* FROM deals d LEFT JOIN branch_offers b ON b.deal_id=d.id WHERE b.branch_id IS NULL OR b.branch_id=? ORDER BY start DESC",$_SESSION['branch']); ?><p>The highest active discount applies automatically at checkout. Dates follow Ghana time.</p>
<?php foreach($deals as $d):?><article><small><?=$d['finish']<date('Y-m-d')?'ENDED':($d['start']>date('Y-m-d')?'UPCOMING':'ACTIVE')?></small><h3><?=e($d['title'])?> · <?=$d['percent']?>% off</h3><?=e($d['start'].' – '.$d['finish'])?></article><?php endforeach;if(!$deals)echo 'No offers yet.';?>
<?php elseif($page==='help'):require __DIR__.'/help.php';
elseif($page==='gallery'):require __DIR__.'/gallery.php';
elseif($page==='reviews'):?><h2>Customer reviews</h2><p>Customers can leave one review per collected order under Orders.</p><?php foreach($reviews as $r):?><article><strong><?=$r['rating']?> / 5 · Verified order</strong><p><?=e($r['body'])?></p></article><?php endforeach;if(!$reviews)echo 'No published reviews yet.';?>
<?php elseif($page==='staff'):require __DIR__.'/staff.php';
elseif($page==='account'):
 if(isset($_SESSION['otp']) && !isset($_GET['code'])){
  require __DIR__.'/sign-in-code.php';
 }else{
 if($role==='customer' && !isset($_GET['code']))require __DIR__.'/settings.php';
 require __DIR__.'/account-tools.php';
 if(!$user)require __DIR__.'/account-forms.php';
 echo $shop ? "" : e($user["email"]);
 }
else:require __DIR__.'/orders.php';endif?>
</div></main><footer><div class="wrap shop-footer"><div><strong>King Kelewele · King for a reason.</strong><p><?= $branches ? e(weeklyHoursLabel($s,$branches[0]['id'])) : 'Daily, 6:00 pm to 1:00 am (Ghana time)' ?></p><p>Call <a href="tel:+233248031185">024 803 1185</a> or <a href="tel:+233592730054">059 273 0054</a> for pickup or delivery.</p><?php if(checkoutPaused()):?><small>Online ordering is paused.</small><?php elseif(mode()!=='live'):?><small><?=mode()==='demo'?'Demo':'Test'?> checkout · No money moves.</small><?php endif?></div>
<div><strong>Customer service</strong>
<a href="?p=help#faq">FAQs</a><a href="?p=help#delivery">Pickup and delivery</a>
<a href="?p=help#allergens">Allergen information</a><a href="?p=visit">Find us</a></div>
<div><strong>Shop policies</strong>
<a href="?p=help#privacy">Privacy policy</a><a href="?p=help#terms">Terms and conditions</a>
<a href="?p=help#refunds">Cancellations and refunds</a></div>
</div></footer></body></html>
