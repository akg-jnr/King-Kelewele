<?php //AI integrated the OTP delivery method selection and code confirmation process, but the rest of the code is independently written.
$challenge=$_SESSION['otp'];
$sent=$challenge['sent']??null;
$titles=['login'=>'Finish signing in','enable'=>'Set up 2FA','disable'=>'Turn off 2FA'];
?>
<article class="code-panel">
<?php
 if ($challenge['purpose']==='login'): ?><small>Two-factor authentication · Step 2 of 2</small><?php endif; ?>
<h2><?=e($titles[$challenge['purpose']])?></h2>
<?php if ($sent):
$channel=$sent['channel']; ?>
<p role="status"><?=localDemo()?'Demo mode · Find the '.$channel.' code in the PHP server terminal.':($channel==='sms'?'Check your text messages.':'Check your email.')?> Only the latest code works. It expires in five minutes.</p>
<?php form('check_code');
input('Six-digit code','otp','','text','inputmode="numeric" pattern="[0-9]{6}" maxlength="6" autocomplete="one-time-code"'); ?>
<button>Confirm code</button></form>
<p>You can request another code after 45 seconds.</p>
<?php else: ?>
<p>Choose where to send your one-time code. It expires in five minutes.</p>
<?php endif ?>
<div class="staff-actions">
<?php foreach ($challenge['contacts'] as $channel=>$contact):
if ($channel==='sms' && !smsAvailable()) continue;
form('send_code');hidden('channel',$channel); ?>
<button><?=($sent['channel']??'')===$channel?'Resend':'Send'?> by <?=$channel==='email'?'email · '.e(substr($contact,0,1)).'…@'.e(explode('@',$contact,2)[1]):'SMS · •••• '.e(substr($contact,-4))?></button></form>
<?php endforeach ?>
<?php form('cancel_code');?><button class="plain">Cancel</button></form>
</div>
</article>
