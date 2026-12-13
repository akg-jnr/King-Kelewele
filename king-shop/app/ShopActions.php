<?php
// AI did about 12% of this file by assisting in debugging the code.
switch($action){
case 'retry_checkout':
 allow('customer');$order=$s->one("SELECT * FROM orders WHERE id=? AND user=? AND status='Pending'",num('id'),$uid);
 if(!$order || mode()==='demo')stop(409);
 $state=reconcilePending($s,$order);
 if($state==='paid')go('orders','Payment confirmed.');
 if($state==='cancelled')go('orders','Payment ended. Use Order again to review a fresh bag.');
 $url=$s->one('SELECT url FROM checkout_links WHERE ref=?',$order['ref'])['url']??'';
 if(!preg_match('~^https://checkout\.paystack\.com/[a-zA-Z0-9_-]+$~D',$url))throw new DomainException('No checkout link available. Ask the shop to check this reference.');
 header('Location: '.$url,true,303);exit;
case 'order_again':
 allow('customer');
 $order=$s->one("SELECT o.* FROM orders o JOIN cancelled_payments c ON c.order_id=o.id WHERE o.id=? AND o.user=? AND o.status='Pending'",num('id'),$uid);
 if(!$order)stop(409);
 if(!empty($_SESSION['cart']))throw new DomainException('Finish or empty your current bag before restoring this order.');
 foreach(json_decode($order['items'],true)['items'] as $item)$_SESSION['cart'][$item['id']]=$item['qty'];
 go('bag','Review current prices, branch and delivery details before paying.');
case 'choose_branch':
 allow('guest','customer');$id=num('branch');
 if(!$s->one('SELECT id FROM branches WHERE id=? AND active=1',$id))stop(422);
 $_SESSION['branch']=$id;go($page);
case 'hours':
 allow('owner');$hours='Closed';
 if(!isset($_POST['closed'])){
  $a=field('start',5);$b=field('end',5);
  foreach([$a,$b] as $v)if(!preg_match('/^(?:[01][0-9]|2[0-3]):[0-5][0-9]$/D',$v))stop(422);
  if($a===$b)throw new DomainException('Choose different opening and closing times.');
  $hours=$a.'–'.$b;
 }
 $s->run('INSERT OR REPLACE INTO weekly_hours VALUES(?,?,?)',num('branch'),num('weekday',1,7),$hours);go('desk','Hours saved.');
case 'local_menu':
 allow('owner');$s->run('INSERT OR REPLACE INTO branch_menu VALUES(?,?,?)',num('branch'),num('item'),isset($_POST['available'])?1:0);go('desk','Branch availability saved.');
case 'local_offer':
 allow('owner');$id=num('deal');$branch=num('branch',0);
 if($branch)$s->run('INSERT OR REPLACE INTO branch_offers VALUES(?,?)',$id,$branch);
 else $s->run('DELETE FROM branch_offers WHERE deal_id=?',$id);
 go('desk','Offer scope saved.');
case 'refund':
 allow('owner');requestRefund($s,$s->one('SELECT * FROM orders WHERE id=?',num('id')));go('desk','Refund request recorded.');
case 'account_link':
 $purpose=field('purpose');
 if($purpose==='verify'){
  allow('customer');
  if($s->one('SELECT 1 FROM verified_users WHERE user_id=?',$uid))go('account','This email is already verified.');
  if(!sendAccountLink($s,$user,'verify'))go('account','No new link sent. Wait a minute and try again.');
  go('account',localDemo()?'Find your verification link in the PHP server terminal.':'Check your email for a verification link. It expires in 30 minutes.');
 }
 elseif($purpose==='reset'){
  allow('guest');$email=strtolower(field('email',254));
  $bucket='reset|'.($_SERVER['REMOTE_ADDR']??'local');
  if($s->one('SELECT count(*) n FROM attempts WHERE ip=? AND stamp>?',$bucket,time()-900)['n']>=8)stop(429);
  $s->run('INSERT INTO attempts VALUES(?,?)',$bucket,time());
  sendAccountLink($s,$s->one('SELECT * FROM users WHERE email=?',$email),'reset');
 }else stop(422);
 go('account',localDemo()?'For a registered customer, the reset link appears in the PHP server terminal.':'If this is a customer account, check your email for a password reset link. It expires in 30 minutes.');
case 'consume_link':
 $purpose=field('purpose');$raw=field('code',64);
 if(!in_array($purpose,['reset','verify','change'],true)||!ctype_xdigit($raw)||strlen($raw)!==64)stop(422);
 if($purpose==='change'){
  if($role!=='customer')go('account','Sign in with your current email, then reopen the confirmation link.');
  $s->db->beginTransaction();
  try{
   $change=$s->one('DELETE FROM email_changes WHERE user_id=? AND digest=? AND expires>=? RETURNING email',$uid,hash('sha256',$raw),time());
   if(!$change)throw new DomainException('This email change link is invalid or expired.');
   $s->run('UPDATE users SET email=? WHERE id=?',$change['email'],$uid);
   $s->run('DELETE FROM account_tokens WHERE user_id=?',$uid);
   $s->run('INSERT OR IGNORE INTO verified_users VALUES(?)',$uid);
   $s->db->commit();
  }catch(Throwable $e){$s->db->rollBack();throw $e;}
  accountAlert($user['email'],'The sign-in email on your account was changed.');
  accountAlert($change['email'],'Your new sign-in email was confirmed.');
  go('account','Email changed and verified. Use your new address to sign in.');
 }
 $pw=$_POST['new_password']??'';
 if($purpose==='reset')$pw=newPassword($pw,$_POST['confirm_password']??null);
 $s->db->beginTransaction();
 try{
  $digest=hash('sha256',$raw);
  $row=$s->one('DELETE FROM account_tokens WHERE purpose=? AND digest=? AND expires>=? RETURNING user_id',$purpose,$digest,time());
  if(!$row || !($recipient=$s->account('id',$row['user_id'])))throw new DomainException('Link expired or already used.');
  if($purpose==='verify')$s->run('INSERT OR IGNORE INTO verified_users VALUES(?)',$row['user_id']);
  else $s->run('UPDATE users SET hash=? WHERE id=?',password_hash($pw,PASSWORD_DEFAULT),$row['user_id']);
  $s->db->commit();
 }catch(Throwable $e){if($s->db->inTransaction())$s->db->rollBack();throw $e;}
 unset($_SESSION['otp']);
 accountAlert($recipient['email'],$purpose==='verify'?'Your email address was verified.':'Your account password was set using a reset link.');
 go('account',$purpose==='verify'?'Email verified.':'Password updated. Sign in with your new password.');
case 'photo':
 allow('owner');$id=num('item');
 if(!$s->one('SELECT id FROM menu WHERE id=?',$id))stop(422);
 $file=$_FILES['photo']??[];
 if(($file['error']??1)!==UPLOAD_ERR_OK || ($file['size']??0)>4000000 || !is_uploaded_file($file['tmp_name']))throw new DomainException('Choose an image under 4 MB.');
 $meta=@getimagesize($file['tmp_name']);
 if(!$meta||!in_array($meta[2],[IMAGETYPE_JPEG,IMAGETYPE_PNG,IMAGETYPE_WEBP],true)||$meta[0]*$meta[1]>12000000)throw new DomainException('Choose a smaller JPEG, PNG or WebP.');
 if(!function_exists('imagewebp'))throw new DomainException('Enable PHP GD with WebP support.');
 $image=@imagecreatefromstring(file_get_contents($file['tmp_name']));
 if(!$image)throw new DomainException('Image unreadable.');
 $slot=[1=>'kelewele',2=>'pork',3=>'gizzard',4=>'sausage',5=>'side',7=>'combo',8=>'drinks'][$id]??('item-'.$id);
 require_once __DIR__.'/Media.php';
 $dir=shopWebDirectory().'/media/food';$tmp=tempnam($dir,'.photo-');
 try{if(!$tmp||!imagewebp($image,$tmp,88)||!filesize($tmp)||!chmod($tmp,0644)||!rename($tmp,$dir.'/'.$slot.'.webp'))throw new DomainException('Could not save photo.');}
 finally{if($tmp && file_exists($tmp))unlink($tmp);}
 go('desk','Photo saved.');
case 'policy':
 allow('owner');if(!isset($_POST['approved']))throw new DomainException('Confirm the owner has approved this policy.');
 $s->run('INSERT OR REPLACE INTO privacy_policy VALUES(1,?,?)',field('notice',1200),num('days',1,36500));go('desk','Privacy notice and retention period saved.');
}
