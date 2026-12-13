<?php
// AI use: AI did about 10% of this work by suggesting code with better time complexity and then debugging errors in syntax and semantics.
function weeklyHoursLabel($s,$branch){
 $b=$s->one('SELECT * FROM branches WHERE id=?',$branch);
 $days=shopSchedule($s,$b);
 $format=static function($hours) {
  if($hours==='Closed')return 'Closed';
  return implode(' to ',array_map(fn($time)=>date('g:i a',strtotime($time)),explode('–',$hours)));
 };
 if(count(array_unique($days))===1)return 'Daily, '.$format($days[1]).' (Ghana time)';
 $names=[1=>'Mon','Tue','Wed','Thu','Fri','Sat','Sun'];$labels=[];
 foreach($days as $d=>$hours)$labels[]=$names[$d].' '.$format($hours);
 return implode(' · ',$labels).' (Ghana time)';
}
function sendShopMail($email,$subject,$text){
 if(localDemo() || getenv('KK_MAIL_ENABLED')!=='1')return false;
 if(!filter_var($email,FILTER_VALIDATE_EMAIL) || !function_exists('mail'))return false;
 // Use the shop's domain for both the visible sender and the mail envelope.
 $headers=['From'=>'King Kelewele <orders@kingkelewele.store>',
           'MIME-Version'=>'1.0','Content-Type'=>'text/plain; charset=UTF-8'];
 return mail($email,$subject,$text,$headers,'-forders@kingkelewele.store');
}
function queueReady($s,$id){
 $s->run('INSERT OR IGNORE INTO ready_alerts(order_id) VALUES(?)',$id);
}
function sendAccountLink($s,$user,$purpose,$staff=false){
 if(!$user || $user['role']!==($staff?'staff':'customer') || ($staff && $purpose!=='reset'))return false;
 $base=accountBase();
 $raw=bin2hex(random_bytes(32));$now=time();
 $saved=$s->run('INSERT INTO account_tokens VALUES(?,?,?,?,?) ON CONFLICT(user_id,purpose) DO UPDATE SET digest=excluded.digest,expires=excluded.expires,issued=excluded.issued WHERE account_tokens.issued<=?', $user['id'],$purpose,hash('sha256',$raw),$now+1800,$now,$now-60);
 if(!$saved->rowCount())return false;
 return deliverAccountLink($base,$user['email'],$purpose,$raw,$staff);
}
function accountBase(){
 $base=rtrim(getenv('KK_URL')?:'','/');
 if(!localDemo() && !KK_LOCAL_TEST && (!str_starts_with($base,'https://') || !filter_var($base,FILTER_VALIDATE_URL)))throw new DomainException('Account email is unavailable.');
 return $base;
}
function deliverAccountLink($base,$email,$purpose,$raw,$staff=false){
 $link=($base?:'http://127.0.0.1:8000').'/index.php?p=account&purpose='.$purpose.'&code='.$raw;
 if(localDemo()){
  // Private local terminal only. Never display reset links to the requester.
  error_log('DEMO account link: '.$link);return true;
 }
 $subject=$staff?'King Kelewele kitchen access':'King Kelewele account link';
 $intro=$staff?'Your shop owner invited you to set your kitchen account password. ' : '';
 if($purpose==='change')$intro='Confirm your new sign-in email in the browser where you requested this change. ';
 $sent=sendShopMail($email,$subject,$intro."Open this link within 30 minutes:\n".$link);
 if(!$sent)error_log('Account email transport unavailable');
 return $sent;
}
function requestRefund($s,$order){
 if(!$order || $order['status']!=='Paid')throw new DomainException('Only a paid order awaiting preparation qualifies.');
 $insert=$s->run("INSERT OR IGNORE INTO refunds(order_id,state) SELECT id,'Submitting' FROM orders WHERE id=? AND status='Paid'",$order['id']);
 if(!$insert->rowCount())throw new DomainException('This order already changed. Check its status.');
 if(mode()==='demo'){
  $s->run("UPDATE refunds SET state='Processed (demo)' WHERE order_id=?",$order['id']);return;
 }
 try{
  $data=paystackRequest('refund',['transaction'=>$order['ref'],'amount'=>(int)$order['total'],'currency'=>'GHS']);
  $s->run("UPDATE refunds SET state=CASE WHEN state='Submitting' THEN ? ELSE state END,provider_id=? WHERE order_id=?",$data['status']??'pending',(string)($data['id']??''),$order['id']);
 }catch(Throwable $e){
  $s->run("UPDATE refunds SET state='Check provider dashboard' WHERE order_id=? AND state='Submitting'",$order['id']);
  throw new DomainException('Check this refund in Paystack before taking further action.');
 }
}
function reconcilePending($s,$order){
 $result=gateway('verify/'.rawurlencode($order['ref']));
 if(($result['reference']??null)!==$order['ref'])throw new DomainException('Payment reference mismatch.');
 if(($result['status']??'')==='success'){
  $s->settle($order,$result);return 'paid';
 }
 if(in_array($result['status']??'',['failed','abandoned'],true)){
  $s->run("INSERT OR IGNORE INTO cancelled_payments SELECT id,? FROM orders WHERE id=? AND status='Pending'",$result['status'],$order['id']);
  return 'cancelled';
 }
 return 'pending';
}

function accountAlert(string $email,string $event): void {
    if (localDemo()) return;
    try {
        $sent=sendShopMail($email,'King Kelewele account update',
            $event."\n\nIf you did not make this change, contact the shop immediately.");
    } catch (Throwable $e) {
        $sent=false;
    }
    if (!$sent) error_log('Account alert could not be submitted for delivery.');
}
