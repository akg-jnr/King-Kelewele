<?php // AI did the html structure for the checkout preview page, but the rest of the code is independently written.
$branch=$s->one('SELECT * FROM branches WHERE active=1 AND id=?',$_SESSION['branch']??0);
if (!$branch || in_array(0,array_column($quote['items'],'active'))): ?>
<p>Choose an available branch and remove unavailable items to preview checkout.</p>
<?php return; endif;
$preview=$_GET['preview']??'';
$showPreview=in_array($preview,['pickup','delivery'],true);
$method=$showPreview ? $preview : ($preferences['method']??'pickup');
?>
<article id="preview">
<small>CHECKOUT PREVIEW · NO CHARGE</small>
<h3><?=e($branch['name'])?></h3>
<p>Try checkout at any time. No order goes to the kitchen.</p>
<form method="get" action="index.php#preview">
    <?php hidden('p','bag'); ?>
    <label>How would you like your food?
        <select name="preview">
            <option value="pickup" <?=$method==='pickup'?'selected':''?>>Pickup at the shop</option>
            <option value="delivery" <?=$method==='delivery'?'selected':''?>>Call me to arrange delivery</option>
        </select>
    </label>
    <button><?=$showPreview?'Update preview':'Preview checkout'?></button>
</form>
<?php if ($showPreview): ?>
<h3><?=$method==='delivery'?'Delivery by phone arrangement':'Pickup at the shop'?></h3>
<?php if ($method==='delivery'): ?>
<p>For a real delivery, we call to confirm your location and agree on a GH₵5 or GH₵10 fee. You pay it separately when your food arrives. This preview won’t trigger a call.</p>
<?php else: ?>
<p><?=e($branch['address'])?> · <?=e(weeklyHoursLabel($s,$branch['id']))?></p>
<?php endif; ?>
<h3>Food total · <?=money($quote['total'])?></h3>
<p>Live checkout takes you to Paystack for card or Mobile Money payment. Once the shop verifies payment with Paystack, it sends a receipt to your verified email.</p>
<p><strong>Amount charged · <?=money(0)?></strong></p>
<?php if (!$user): ?>
<a href="?p=account" class="btn">Sign in to email a sample receipt</a>
<?php elseif (getenv('KK_MAIL_ENABLED')!=='1'): ?>
<p>Email is disabled on this installation.</p>
<?php elseif (!$s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)): ?>
<p>Verify your email in <a class="under" href="?p=account">Settings</a> to receive a sample receipt.</p>
<?php else: ?>
<p>Send an itemized sample to your verified email. Your bag will stay as it is.</p>
<?php form('sample_receipt'); hidden('method',$method); hidden('digest',hash('sha256',json_encode([$quote,$branch,$method]))); ?>
<button>Email my sample receipt</button>
</form>
<?php endif; endif; ?>
</article>
