<h2>Account settings</h2>
<div class="split settings">
<article>
<h3>Personal details</h3>
<p>Sign-in email<br><strong><?=e($user['email'])?></strong></p>
<?php //100% independent code, no AI help used here.
 if(!$s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid)):form('account_link');hidden('purpose','verify');?><button>Verify my email address</button></form><?php else:?><p>Email verified.</p><?php endif; ?>
<details><summary>Change email address</summary>
<p>Keep using your current email until you confirm the new one. Open the link in this browser within 30 minutes.</p>
<?php form('change_email');
input('New email address','new_email','','email','maxlength="254" autocomplete="email"');
input('Confirm your password','email_password','','password','autocomplete="current-password"'); ?>
<button>Request email change</button></form>
</details>
<?php form('save_profile');
input('Full name','full_name',$profile['full_name']??'','text','autocomplete="name" maxlength="150"');
input('Mobile number','phone',$profile['phone']??'','tel','autocomplete="tel" maxlength="24"'); ?>
<label>Date of birth (optional)<input type="date" name="birth_date" autocomplete="bday" max="<?=date('Y-m-d')?>" value="<?=e($profile['birth_date']??'')?>"></label>
<h3>Checkout preferences</h3>
<label>How would you like your food?
<select name="method">
<option value="pickup">I’ll collect it at the shop</option>
<option value="delivery" <?=($preferences['method']??'pickup')==='delivery'?'selected':''?>>Call me to arrange delivery</option>
</select></label>
<label>Order calls
<select name="contact">
<option value="saved">Use my saved number</option>
<option value="ask" <?=($preferences['contact']??'saved')==='ask'?'selected':''?>>Ask for a number each time</option>
</select></label>
<p>You can change both choices at checkout. Existing orders keep their original number and delivery arrangements.</p>
<button>Save changes</button></form>
</article>
<div>
<article>
<h3>Payment and delivery</h3>
<p><?=localDemo()?'Demo mode does not send email. Account links appear in the PHP server terminal.':'Verify your email to receive itemized receipts for food payments.'?></p>
<p><?=checkoutPaused()?'Online ordering is paused.':(mode()==='demo'?'Demo checkout simulates payment for your food. No money moves.':(mode()==='test'?'Paystack test checkout sends a test receipt to your verified email. No money moves.':'Pay for food by card or Mobile Money through Paystack.'))?> We don’t store card details here.</p>
<p>For delivery, we’ll call to confirm where you are and agree on a fee of GH₵5 or GH₵10 based on distance. Pay the fee separately when you receive your food.</p>
<a class="under" href="?p=orders">View orders and delivery requests</a>
</article>
<?php require __DIR__.'/code-settings.php'; ?>
<article>
<h3>Change password</h3>
<?php form('change_password');
input('Current password','current_password','','password','autocomplete="current-password"'); ?>
<p>Use at least 12 characters for your new password. The limit is 72 bytes.</p>
<?php input('New password','new_password','','password','autocomplete="new-password"');
input('Confirm new password','confirm_password','','password','autocomplete="new-password" aria-describedby="password-match"'); ?>
<span id="password-match" role="status"></span>
<button>Change password</button></form>
</article>
</div>
</div>
