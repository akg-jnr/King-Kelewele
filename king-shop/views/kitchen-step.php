<?php
// 100% independent code, no AI help used here.
if ($o['status'] === 'Ready'):
$call=$s->one('SELECT called_at FROM ready_calls WHERE order_id=?',$o['id']);
if($call):?><p>Customer notified by phone · <?=e($call['called_at'])?> GMT</p>
<?php else:form('ready_call',$o['id']);?><button>Confirm I called the customer about this ready order</button></form>
<?php endif;endif ?>
<?php if ($request && !$request['dispatched_at']):
form('quote_delivery',$o['id']);
input('Agreed location or landmark','location',$request['location'],'text','maxlength="200"'); ?>
<label>Delivery fee agreed by phone<select required name="fee"><option value="">Choose fee</option>
<?php foreach([500,1000] as $fee):?><option value="<?=$fee?>" <?=$request['fee']===$fee?'selected':''?>><?=money($fee)?></option><?php endforeach?>
</select></label><label><input required type="checkbox" name="agreed"> I confirmed the location and fee with the customer.</label>
<button>Save agreed delivery</button></form>
<?php endif;
$step = match($o['status']){
    'Paid'=>['prepare','Mark Preparing'], 'Preparing'=>['ready','Mark Ready'],
    'Ready'=> !$delivery ? ['pickup','Mark Collected'] :
        ((!empty($request['dispatched_at']) || !empty($f['dispatched'])) ? ['received','Confirm customer received food'] :
        ((!$request || $request['fee']) ? ['dispatch','Mark out for delivery'] : null)),
    'Collected'=> $request && !$request['collected_at'] ? ['collect_fee','Confirm '.money($request['fee']).' fee received'] : null,
    default=>null
};
if($step):form('advance',$o['id']);hidden('step',$step[0]);?><button><?=e($step[1])?></button></form><?php endif ?>
