<h2>Fulfilment settings</h2>
<?php //100% independent code, no AI help used here.
function ownerSelect($key,$label,$rows,$zero=false){
 echo '<label>'.e($label).'<select name="'.e($key).'">';
 if($zero)echo '<option value="0">All branches</option>';
 foreach($rows as $row)echo '<option value="'.e($row['id']).'">'.e($row['name']??$row['title']).'</option>';
 echo '</select></label>';
}
$locations=$edit['branch'];
form('hours');ownerSelect('branch','Branch',$locations);?>
<label>Day <select name="weekday"><?php foreach(['Mon','Tue','Wed','Thu','Fri','Sat','Sun'] as $i=>$day):?><option value="<?=$i+1?>"><?=$day?></option><?php endforeach?></select></label>
<label>Opens <input type="time" name="start"></label><label>Closes <input type="time" name="end"></label><label><input type="checkbox" name="closed"> Closed all day</label><button>Save day</button></form>
<?php form('local_menu');ownerSelect('branch','Branch',$locations);ownerSelect('item','Product',$edit['menu']);?>
<label><input type="checkbox" name="available" checked> Available at this branch</label><button>Save availability</button></form>
<?php if($deals):form('local_offer');ownerSelect('deal','Offer',$deals);ownerSelect('branch','Limit offer to',$locations,true);?><button>Save offer scope</button></form><?php endif;?>
<form method="post" enctype="multipart/form-data"><?php hidden('token',$token);hidden('action','photo');ownerSelect('item','Food photo',array_filter($edit['menu'],fn($row)=>!in_array($row['id'],[5,6,9,10,11])));?>
<input type="file" name="photo" accept="image/jpeg,image/png,image/webp" required><button>Replace food photo</button></form>
<?php form('policy');input('Approved privacy notice','notice','','text','maxlength="1200"');input('Keep completed order contacts for this many days','days','','number','min="1" max="36500"');?><label><input type="checkbox" name="approved" required> I approve this notice and the scheduled removal of old order contact details.</label><button>Publish shop policy</button></form>
