<?php
// AI use: 10% AI-assisted, 90% independently coded. Built in AI-agent just did the debugging and restructured the files indentations and arrangement to make it look neat

$action=field('action');
if (checkoutPaused() && in_array($action, ['buy','simulate','retry_checkout'], true)) {
    throw new DomainException('Online ordering is paused. No payment was taken.');
}
require __DIR__.'/CodeActions.php';
require __DIR__.'/StaffActions.php';
require __DIR__.'/SettingsActions.php';
require __DIR__.'/ShopActions.php';
require __DIR__.'/CounterActions.php';
switch($action){
 case 'logout':
  $_SESSION=[];session_destroy();go('home');
 case 'login':case 'register':
  if($user)go($role==='customer'?'orders':'desk','You are already signed in.');
  allow('guest');
  $ip=$_SERVER['REMOTE_ADDR'].'|'.hash('sha256',strtolower(field('email',254)));$s->run('DELETE FROM attempts WHERE stamp<?',time()-300);
  if($s->one('SELECT count(*) n FROM attempts WHERE ip=?',$ip)['n']>=12)throw new DomainException('Too many attempts. Wait five minutes and try again.');
  $s->run('INSERT INTO attempts VALUES(?,?)',$ip,time());
  $email=strtolower(field('email',254));$pw=$_POST['password']??'';
  if(!filter_var($email,FILTER_VALIDATE_EMAIL))throw new DomainException('Enter a valid email address, such as name@example.com.');
  if($action==='register'){
   $pw=newPassword($pw,$_POST['confirm_password']??null);
   [$name,$phone,$dob]=profileFields();
   $s->db->beginTransaction();
   try{
    $s->run("INSERT INTO users(email,hash,role) VALUES(?,?,'customer')",$email,password_hash($pw,PASSWORD_DEFAULT));
    $s->run('INSERT INTO customer_profiles(user_id,full_name,phone,birth_date) VALUES(?,?,?,?)',$s->db->lastInsertId(),$name,$phone,$dob);
    $s->db->commit();
   }catch(Throwable $e){$s->db->rollBack();throw $e;}
  }
  $u=$s->account('email',$email);
  if(!$u||!is_string($pw)||strlen($pw)>72||str_contains($pw,"\0")||!password_verify($pw,$u['hash']))throw new DomainException('The email or password is incorrect. Please try again.');
  $s->run('DELETE FROM attempts WHERE ip=?',$ip);
  $welcome='';
  if($action==='register'){
   try {
    $sent=sendAccountLink($s,$u,'verify');
    $welcome=$sent ? (localDemo()?'Account created. Find your verification link in the PHP server terminal.':'Account created. Check your email for a verification link.')
                   : 'Account created. Email verification is temporarily unavailable.';
   }
   catch(DomainException $e){ $welcome='Account created. Email verification is temporarily unavailable.'; }
  }
  if($u['role']==='customer' && ($codes=codeSettings($s,$u['id']))){
   startCodes($u,$codes,'login',$codes['sms']);
   if (!$codes['sms'] || !smsAvailable()) issueSignInCode($s,'email');
   go('account');
  }
  finishSignIn($u,$welcome);
 case 'add':case 'update':
  allow('guest','customer');
  $id=$action==='add'?variant(num('id')):field('id');
  if($action==='update'&&!isset($_SESSION['cart'][$id]))stop(422);
  $qty=$action==='add'?1+($_SESSION['cart'][$id]??0):num('quantity',0,20);
  if(!$qty){unset($_SESSION['cart'][$id]);go('bag','Item removed.');}
  if($qty>20||!$s->one('SELECT id FROM menu WHERE active=1 AND id=?',(int)$id))throw new DomainException('Item unavailable or over the limit of 20.');
  $_SESSION['cart'][$id]=$qty;go($action==='add'?'menu':'bag',$action==='add'?'Added to your bag.':'Bag updated.');
 case 'sample_receipt':
  allow('customer');
  if ($page!=='bag' || !checkoutPreviewAvailable()) stop(403);
  require_once __DIR__.'/Receipts.php';
  $method=field('method');
  if (!in_array($method,['pickup','delivery'],true)) stop(422);
  $reference=sendSampleReceipt($s,$uid,$method,field('digest',64));
  go('bag&preview='.$method,'Sample receipt submitted for delivery. Look for '.$reference.' in your inbox or spam folder. No order was placed.');
 case 'buy':
  allow('customer');
  $phone=shopPhone(field('phone',24));
  $method=field('method');
  if(!in_array($method,['pickup','delivery'],true))throw new DomainException('Choose pickup or delivery.');
  $ref=$s->createOrder($uid,num('branch'),$phone,field('digest'),$method==='delivery');
  unset($_SESSION['cart']);$_SESSION['token']=bin2hex(random_bytes(32));
  if(mode()==='demo')go('orders','Confirm the simulated payment below.');
  try{checkout($ref,$user['email'],$s->one('SELECT total FROM orders WHERE ref=?',$ref)['total']);}
  catch(DomainException $e){go('orders',$e->getMessage());}
 case 'simulate':case 'verify':
  allow('customer');
  $o=$s->one('SELECT * FROM orders WHERE user=? AND id=?',$uid,num('id'));
  if(!$o||($action==='simulate')!==(mode()==='demo'))stop(403);
  $s->settle($o,mode()==='demo'?['reference'=>$o['ref'],'amount'=>$o['total'],'currency'=>'GHS','domain'=>'demo','status'=>'success']:gateway('verify/'.$o['ref']));
  go('orders','Payment confirmed.');
 case 'review':
  allow('customer');$id=num('id');
  if(!$s->one("SELECT id FROM orders WHERE id=? AND user=? AND status='Collected'",$id,$uid))stop(403);
  $s->run('INSERT INTO reviews(order_id,rating,body) VALUES(?,?,?)',$id,num('rating',1,5),field('body',400));go('orders','Thanks. Your review awaits moderation.');
 case 'moderate':
  allow('owner');$s->run('UPDATE reviews SET visible=? WHERE id=?',num('visible',0,1),num('id'));go('desk','Review updated.');
 case 'menu':case 'branch':case 'deal':
  allow('owner');$id=num('id',0)?:null;
  if($action==='menu'){
   $s->run('INSERT INTO menu VALUES(?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET name=excluded.name,description=excluded.description,price=excluded.price,active=excluded.active',$id,field('name',60),field('description',150),num('pesewas',1,1000000),isset($_POST['active'])?1:0);
  }elseif($action==='branch'){
   $a=field('opens');$b=field('closes');
   foreach([$a,$b] as $t)if(!preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$t)||$a===$b)throw new DomainException('Check opening and closing times.');
   $s->run('INSERT INTO branches VALUES(?,?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET name=excluded.name,address=excluded.address,opens=excluded.opens,closes=excluded.closes,active=excluded.active',$id,field('name',60),field('address',180),$a,$b,isset($_POST['active'])?1:0);
  }else{
   $a=field('start');$b=field('finish');
   foreach([$a,$b] as $t)if(!($date=DateTime::createFromFormat('!Y-m-d',$t))||$date->format('Y-m-d')!==$t||$a>$b)throw new DomainException('Check promotion dates.');
   $s->run('INSERT INTO deals VALUES(?,?,?,?,?) ON CONFLICT(id) DO UPDATE SET title=excluded.title,start=excluded.start,finish=excluded.finish,percent=excluded.percent',$id,field('title',60),$a,$b,num('percent',1,80));
  }
  go('desk','Saved.');
 default:stop(404);
}
