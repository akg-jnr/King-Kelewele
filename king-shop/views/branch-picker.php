
<?php if(count($branches)>1): form('choose_branch'); 
//AI use: 0% AI?>
<label>Order from <select name="branch"><?php foreach($branches as $branch):?><option value="<?=$branch['id']?>" <?=$branch['id']===$_SESSION['branch']?'selected':''?>><?=e($branch['name'])?></option><?php endforeach?></select></label><button>Choose branch</button></form>
<?php endif ?>
