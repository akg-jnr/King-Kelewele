<article>
<h3>Two-factor authentication (2FA)</h3>
<?php $codes=codeSettings($s,$uid);
if (!$codes && !$s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)): ?>
<p>Verify your email above to enable an extra check after your password.</p>
<?php
//AI and built in fixes debugged this file so about 5% or less was done by AI.
 else:
form('configure_codes');
if ($codes): ?>
<p>On · Email<?= $codes['sms']?' or SMS ending in '.e(substr($codes['sms'],-4)):'' ?></p>
<p>To change the available methods, turn codes off and set them up again. Changing your order number won’t change your sign-in number.</p>
<?php hidden('choice','disable'); else: ?>
<p>Off · After we check your password, enter a six-digit code to finish signing in.</p>
<label>Sign-in options
<select name="choice">
<option value="email">Email automatically</option>
<?php if(smsAvailable() && !empty($profile['phone'])): ?>
<option value="sms">Email or SMS ending in <?=e(substr($profile['phone'],-4))?></option>
<?php endif ?>
</select></label>
<p><?php if(!smsAvailable()): ?>SMS is currently unavailable.<?php elseif(empty($profile['phone'])): ?>Save a mobile number to add SMS.<?php else: ?>To add SMS, confirm your saved mobile number with a code. You can choose email or SMS each time you sign in.<?php endif ?></p>
<?php endif;
input('Confirm password to continue','codes_password','','password','autocomplete="current-password"'); ?>
<button><?=$codes?'Turn off 2FA':'Set up 2FA'?></button></form>
<?php endif ?>
</article>
