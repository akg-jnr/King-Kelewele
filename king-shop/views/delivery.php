<?php //100% independent code, no AI help used here.
 if (!shopOpen(shopSchedule($s,$b),new DateTimeImmutable())): ?>
<p>The kitchen is closed. You can keep adding items to your bag.</p>
<?php else:
form('buy');hidden('branch',$b['id']);hidden('digest',hash('sha256',json_encode([$quote,$b])));
input('Number we can call','phone',$profilePhone,'tel','autocomplete="'.(($preferences['contact']??'saved')==='ask'?'off':'tel').'" maxlength="24"'); ?>
<label>How would you like your food?
<select name="method"><option value="pickup">I’ll collect it at the shop</option><option value="delivery" <?=($preferences['method']??'pickup')==='delivery'?'selected':''?>>Call me to arrange delivery</option></select></label>
<?php if (mode()==='test'): ?><p>The delivery call and fee are simulated. No payment is due.</p>
<?php else: ?><p>Delivery costs GH₵5 or GH₵10 depending on distance. We’ll call to agree your location and fee. Pay that fee after you receive your food. You can also request delivery after your meal is ready.</p>
<?php endif ?><button><?=mode()==='demo'?'Demo checkout':(mode()==='test'?'Test Paystack checkout':'Pay with Paystack')?> · <?=money($quote['total'])?></button></form>
<?php endif ?>
