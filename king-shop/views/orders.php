<?php
// AI use: 10% AI-assisted, 90% independently coded. AI did some debugging and code review.
 if($page==='bag'):?><h2>Your bag</h2>
<?php if(!$count):?>Your bag is empty. <a class="under" href="?p=menu">Browse meals</a>
<?php else:foreach($quote['items'] as $i):?><article class="row"><div><h3><?=e($i['name'])?></h3><?=money($i['qty']*$i['price'])?> <?=$i['active']?'':'Unavailable — remove to continue'?></div>
<?php form('update',$i['id']);input('Quantity · 0 removes','quantity',$i['qty'],'number','min="0" max="20"')?><button>Update</button></form></article><?php endforeach?>
<h3><?=money($quote['total'])?> total</h3><p><?=$quote['pct']?>% discount applied to <?=money($quote['sum'])?>.</p>
<p class="policy-links">Before checkout, review our <a href="?p=help#terms" target="_blank" rel="noopener">terms</a>, <a href="?p=help#delivery" target="_blank" rel="noopener">delivery fees</a>, <a href="?p=help#refunds" target="_blank" rel="noopener">refund policy</a> and <a href="?p=help#privacy" target="_blank" rel="noopener">privacy policy</a>.</p>
<?php if(checkoutPreviewAvailable() && $shop): require __DIR__.'/checkout-preview.php'; ?>
<?php elseif(checkoutPaused()):?><p>You can still browse the menu and edit your bag.</p>
<?php elseif(!$user):?><a class="btn" href="?p=account">Sign in to checkout</a>
<?php elseif(!$branches):?>Pickup is currently unavailable.
<?php elseif(!in_array(0,array_column($quote['items'],'active'))):?>
<?php if (mode()==='test'): ?>
<p>Choose pickup or delivery for the test. Use a test payment method on Paystack.</p>
<?php if (!$s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)): ?>
<p>Verify your email in <a class="under" href="?p=account">Settings</a> for a test receipt.</p>
<?php endif; else: ?><p>Pay for your food online. Choose pickup or ask for a delivery call.</p><?php endif ?>
<?php foreach($branches as $b):if($b['id']!=$_SESSION['branch'])continue;?><article><h3><?=e($b['name'])?></h3><?=e($b['address'].' · '.weeklyHoursLabel($s,$b['id']))?>
<?php require __DIR__.'/delivery.php'; ?></article><?php endforeach;endif;endif;else:?>
<?php if($page==='orders'):?><p id="order-updates" role="status" aria-live="polite"></p><script defer src="order-updates.js"></script><?php endif?>
<?php if ($page === 'desk'): ?>
<div class="queue-heading">
    <h2>Kitchen queue <span>(<?=count($orders)?>)</span></h2>
    <a class="under" href="?p=desk">Refresh status ↻</a>
</div>
<?php if (!$orders): ?><p>No paid orders waiting.</p><?php endif ?>
<?php else: ?><h2>Your orders</h2><?php if (!$orders) echo 'No orders here yet.'; endif ?>
<?php foreach ($orders as $o):
    $f=$s->one('SELECT * FROM fulfilment WHERE order_id=?',$o['id']);
    $request=$s->one('SELECT * FROM delivery_requests WHERE order_id=?',$o['id']);
    $delivery=$request || !empty($f['zone']);
    if ($page === 'desk') {
        require __DIR__.'/kitchen-step.php';
        continue;
    }
    $cancelled=$o['status']==='Pending' && $s->one('SELECT 1 FROM cancelled_payments WHERE order_id=?',$o['id']);$refund=$s->one('SELECT * FROM refunds WHERE order_id=?',$o['id']);?><article data-order="<?=e($o['id'])?>" data-stage="<?=e($o['status'])?>"><small>#<?=$o['id']?> · <?=e($o['created'])?> GMT</small><h3><?=e($cancelled?'Cancelled':($refund?'Refund: '.$refund['state']:($delivery && $o['status']==='Collected'?'Delivered':($delivery && $o['status']==='Ready' && (!empty($request['dispatched_at'])||!empty($f['dispatched']))?'Out for delivery':$o['status']))))?> · <?=money($o['total'])?></h3>
<?=e($o['branch'])?> · <?=e($o['phone'])?>
<?php if ($page==='orders' && mode()!=='demo' && $o['paid']!==null): ?>
<p><?=mode()==='test'?'Paystack test reference':'Paystack reference'?> <strong><?=e($o['ref'])?></strong></p>
<?php if (getenv('KK_MAIL_ENABLED')!=='1'): ?><p>Receipt email is disabled on this installation.</p>
<?php elseif ($s->one('SELECT 1 FROM receipt_queue WHERE order_id=?',$o['id'])): ?>
<?php if ($s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)): ?>
<p>Your receipt is queued for email delivery.</p>
<?php else: ?>
<p>Verify your email in <a class="under" href="?p=account">Settings</a> to receive this receipt.</p>
<?php endif; else: ?><p>Receipt submitted for email delivery.</p><?php endif; endif; ?>
<?php if($request):?><p>Delivery · <?=e($request['location']?:($request['received_at']?'Delivery completed.':'Staff will call to confirm your location.'))?></p><p><?= $request['fee'] ? money($request['fee']).($request['collected_at']?' · fee collected':' · payable after you receive the food') : 'GH₵5 or GH₵10 by distance. Staff will agree the fee by phone.' ?></p><?php elseif($delivery):?><p>Prepaid delivery to <?=e($f['address'].' · '.$f['zone'])?> · fee <?=money($f['fee'])?></p><?php else:?><p>Pickup at the shop.</p><?php endif;?>
<?php if(!$refund && $o['status']==='Ready' && mode()!=='test' && $page==='orders'):?><p role="status"><strong><?= $delivery?'Your meal is ready for delivery.':'Your meal is ready. You can collect it now.' ?></strong></p><?php endif;?>
<?php foreach(json_decode($o['items'],true)['items'] as $i):?><p><?=$i['qty']?> × <?=e($i['name'])?> · <?=money($i['price'])?> each</p><?php endforeach?>
<?php if(!$refund && !$delivery && in_array($o['status'],['Paid','Preparing','Ready'],true)):form('request_delivery',$o['id']);?><button>Request delivery by phone</button></form><?php endif?>
<?php if(!$refund && $request && !$request['dispatched_at'] && in_array($o['status'],['Paid','Preparing','Ready'],true)):form('switch_pickup',$o['id']);?><button>Switch to pickup</button></form><?php endif?>
<?php if($refund):?><p>Refund status: <?=e($refund['state'])?></p><?php elseif($cancelled):form('order_again',$o['id']);?><button>Order again</button></form>
<?php elseif($o['status']==='Pending' && checkoutPaused()):?><p>Online checkout is paused.</p>
<?php elseif($o['status']==='Pending' && mode()!=='demo'):form('retry_checkout',$o['id']);?><button>Check or resume payment</button></form>
<?php elseif($o['status']==='Pending'):form(mode()==='demo'?'simulate':'verify',$o['id'])?><button><?=mode()==='demo'?'Simulate successful payment':'Check payment status'?></button></form>
<?php elseif($o['status']==='Collected'&&!$o['reviewed']):form('review',$o['id']);input('Stars (1–5)','rating',5,'number','min="1" max="5"');input('Your public review','body','','text','maxlength="400"')?><button>Submit review</button></form><?php endif?></article><?php endforeach?>
<?php if($page==='orders'):?><a class="under" href="?p=orders">Refresh status ↻</a><?php endif ?>
<?php if($page==='desk'&&$role==='owner'):?>
<?php require __DIR__.'/sales.php'; require __DIR__.'/owner-tools.php'; ?><h2>Shop settings</h2>
<?php foreach($edit as $key=>$rows):$rows[]=['id'=>0];?><h3><?=ucfirst($key)?></h3>
<?php foreach($rows as $r):?><details><summary><?=e($r['name']??$r['title']??'+ Add '.$key)?></summary>
<?php form($key,$r['id']);if($key==='deal'):
input('Offer name','title',$r['title']??'');input('From','start',$r['start']??'','date');input('Through','finish',$r['finish']??'','date');input('Percent off','percent',$r['percent']??'','number','min="1" max="80"');
else:input('Name','name',$r['name']??'');
if($key==='menu'):input('Description','description',$r['description']??'');input('Price in pesewas (100 = GH₵1)','pesewas',$r['price']??'','number','min="1" max="1000000"');
else:input('Map address','address',$r['address']??'');foreach(['opens','closes'] as $k)input(ucfirst($k),$k,$r[$k]??($k==='opens'?'18:00':'01:00'),'time');endif;?>
<label><input type="checkbox" name="active" <?=!empty($r['active'])?'checked':''?>> Available</label><?php endif?><button>Save</button></form></details><?php endforeach;endforeach?>
<h3>Review moderation</h3><?php foreach($moderation as $r):?><article><?=e($r['rating'].' / 5 · '.$r['body'])?><?php form('moderate',$r['id']);hidden('visible',1-$r['visible'])?><button><?=$r['visible']?'Hide':'Publish'?></button></form></article><?php endforeach;endif;endif?>
