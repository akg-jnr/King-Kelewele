<h3>Daily paid sales<?=mode()==='test'?' (test only)':''?></h3>
<form method="get">
<input type="hidden" name="p" value="desk">
<label>Sales date in Ghana<input required type="date" name="day" value="<?=e($selectedDay->format('Y-m-d'))?>"></label>
<button>View day</button>
<?php //// 100% independent code, no AI help used here.
foreach(['week'=>'Weekly','month'=>'Monthly','year'=>'Yearly'] as $period=>$label):?>
<button name="download" value="<?=$period?>"><?=$label?> CSV</button><?php endforeach?>
</form>
<p><?=count($dailySales)?> paid orders · Gross online <?=money(array_sum(array_column($dailySales,'total')))?> · Processed refunds on these orders <?=money(array_sum(array_column($dailySales,'refunded')))?></p>
<?php if ($dailySales):?><div class="sales-scroll"><table><thead><tr><th>Order</th><th>Payment reference</th><th>Paid at (Ghana time)</th><th>Paid online</th><th>Refund status</th></tr></thead><tbody>
<?php foreach($dailySales as $row):?><tr><td>#<?=e($row['id'])?></td><td><?=e($row['ref'])?></td><td><?=e($row['paid'])?></td><td><?=money($row['total'])?></td><td><?=e($row['refund_state']?:'None')?></td></tr><?php endforeach?>
</tbody></table></div><?php endif?>
<p>Downloads cover the week, month or year containing your selected date. Weeks start on Monday. Delivery fees paid after handover are listed separately by collection date.</p>
