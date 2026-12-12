<?php
//100% independent code, no AI help used here.
 $purpose=$_GET['purpose']??'';$code=$_GET['code']??'';
if(in_array($purpose,['reset','verify','change'],true)&&is_string($code)&&preg_match('/^[0-9a-f]{64}$/D',$code)):
 if($purpose==='change')echo '<p>To confirm your new email address, sign in with your current email and open this link in the same browser.</p>';
 form('consume_link');hidden('purpose',$purpose);hidden('code',$code);
 if($purpose==='reset'){ input('New password','new_password','','password','autocomplete="new-password"');input('Confirm new password','confirm_password','','password','autocomplete="new-password"'); echo '<p>Use at least 12 characters. A few words together work well.</p>'; }?>
<button><?=$purpose==='reset'?'Set new password':'Confirm email address'?></button></form>
<?php elseif(!$user):?><details><summary>Forgot password?</summary><?php form('account_link');hidden('purpose','reset');input('Account email','email','','email');?><button>Request password reset</button></form></details>
<?php endif;
$policy=$s->one('SELECT * FROM privacy_policy WHERE id=1'); if($policy):?><details><summary>Shop privacy notice</summary><p><?=e($policy['notice'])?></p><p>Order contact details are kept for <?=e($policy['days'])?> days after fulfilment.</p></details><?php endif ?>
