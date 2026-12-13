
<h2>Your account</h2>
<div class="split">
<article><h3>Sign in</h3>
<?php form('login');input('Email','email','','email','autocomplete="username"');input('Password','password','','password','autocomplete="current-password"');?>
<button>Sign in</button></form></article>
<article><h3>Create an account</h3>
<?php
//100% independent code, no AI help used here.
form('register');
input('Full name','full_name','','text','autocomplete="name" maxlength="150"');
input('Mobile number','phone','','tel','autocomplete="tel" placeholder="024 123 4567"');
input('Email','email','','email','autocomplete="email"'); ?>
<label>Date of birth (optional)<input type="date" name="birth_date" autocomplete="bday" max="<?=date('Y-m-d')?>"></label>
<?php input('Password','password','','password','autocomplete="new-password" aria-describedby="password-guide"'); ?>
<p id="password-guide">Use at least 12 characters. Try a few words together. The limit is 72 plain letters, numbers or signs. Some symbols take more space.</p>
<?php input('Confirm password','confirm_password','','password','autocomplete="new-password" aria-describedby="password-match"'); ?>
<span id="password-match" role="status"></span>
<p class="policy-links">Before registering, read our <a href="?p=help#terms" target="_blank" rel="noopener">terms and conditions</a> and <a href="?p=help#privacy" target="_blank" rel="noopener">privacy policy</a>.</p>
<button>Create account</button></form></article>
</div>
