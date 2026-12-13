<?php
// AI did about 12% of this file by implementing the HTML in the php.
$dispatched = !empty($request['dispatched_at']) || !empty($f['dispatched']);
$stage = match ($o['status']) {
    'Paid' => 'Paid',
    'Ready' => $dispatched ? 'Out for delivery' : 'Ready',
    'Collected' => 'Delivered · fee due',
    default => $o['status']
};
$step = match ($o['status']) {
    'Paid' => ['prepare','Mark Preparing'],
    'Preparing' => ['ready','Mark Ready'],
    'Ready' => match (true) {
        !$delivery => ['pickup','Mark Collected'],
        $dispatched => ['received','Confirm customer received food'],
        !$request || !empty($request['fee']) => ['dispatch','Mark out for delivery'],
        default => null
    },
    'Collected' => $request && !$request['collected_at'] ? ['collect_fee','Confirm '.money($request['fee']).' fee received'] : null,
    default => null
};
$ticket = json_decode($o['items'], true);
?>
<article class="ticket" data-order="<?=e($o['id'])?>" data-stage="<?=e($o['status'])?>">
    <div class="ticket-head">
        <h3><?=mode()==='test'?'TEST · ':''?>#<?=e($o['id'])?> · <?=$delivery ? 'Delivery' : 'Pickup'?></h3>
        <strong><?=e($stage)?></strong>
    </div>
    <p>Ordered <?=e($o['created'])?> GMT · Paid <?=money($o['total'])?><?php if ($o['paid']): ?> at <?=e($o['paid'])?> GMT<?php endif ?>
    <?php if (!empty($ticket['pct'])): ?> · <?=e($ticket['pct'])?>% discount applied<?php endif ?></p>
    <p><strong>Branch</strong> <?=e($o['branch'])?></p>
    <p><strong><?=e($o['full_name'] ?: 'Customer')?></strong> · <a class="ticket-phone" href="tel:<?=e($o['phone'])?>"><?=e($o['phone'])?></a></p>
    <ul class="ticket-items">
        <?php foreach ($ticket['items'] as $i): ?>
        <li><strong><?=e($i['qty'])?> × <?=e($i['name'])?></strong><span><?=money($i['price'])?> each</span></li>
        <?php endforeach ?>
    </ul>
    <?php if ($request): ?>
        <?php if ($request['fee']): ?>
            <p><strong>Deliver to</strong> <?=e($request['location'])?> · <?=money($request['fee'])?> <?=$request['received_at'] ? 'due now' : 'to collect after handover'?></p>
        <?php else: ?>
            <p><strong><?=mode()==='test'?'Simulate the delivery call.':'Call the customer before dispatch.'?></strong> Agree on a landmark and a separate GH₵5 or GH₵10 fee.</p>
        <?php endif ?>
        <?php if ($dispatched): ?><p>Dispatched <?=e($request['dispatched_at'])?> GMT<?php if ($request['received_at']): ?> · Received <?=e($request['received_at'])?> GMT<?php endif ?></p>
        <?php else: ?>
            <?php if ($request['fee']): ?><details><summary>Edit agreed delivery</summary><?php endif ?>
            <?php form('quote_delivery',$o['id']);
            input('Agreed location or landmark','location',$request['location'],'text','maxlength="200"'); ?>
            <label>Delivery fee agreed by phone<select required name="fee"><option value="">Choose fee</option>
                <?php foreach ([500,1000] as $fee): ?><option value="<?=$fee?>" <?=$request['fee']===$fee?'selected':''?>><?=money($fee)?></option><?php endforeach ?>
            </select></label>
            <label><input required type="checkbox" name="agreed"> I confirmed the location and fee with the customer.</label>
            <button>Save agreed delivery</button></form>
            <?php if ($request['fee']): ?></details><?php endif ?>
        <?php endif ?>
    <?php elseif ($delivery): ?>
        <p>Prepaid delivery to <?=e($f['address'].' · '.$f['zone'])?> · <?=money($f['fee'])?> fee already paid.</p>
    <?php elseif ($o['status']==='Ready'): ?>
        <p>Check the order number at pickup before marking it collected.</p>
    <?php endif ?>
    <?php if ($o['called_at']): ?><p>Ready call recorded <?=e($o['called_at'])?> GMT</p><?php endif ?>
    <div class="ticket-actions">
        <?php if ($step): form('advance',$o['id']); hidden('step',$step[0]); ?>
            <button><?=e($step[1])?></button></form>
        <?php endif ?>
        <?php if ($o['status']==='Ready' && !$dispatched && !$o['called_at']): form('ready_call',$o['id']); ?>
            <button class="call-record">Confirm I called the customer about this ready order</button></form>
        <?php endif ?>
    </div>
    <?php if ($role==='owner' && $o['status']==='Paid'): form('refund',$o['id']); ?>
        <label><input type="checkbox" required> I approve a full refund for this order.</label><button>Issue full refund</button></form>
    <?php endif ?>
</article>
