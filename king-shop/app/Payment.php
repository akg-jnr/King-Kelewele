<?php
// AI use: 15% AI-assisted, 85% independently coded. AI helped with debugging and error handling for the payment gateway integration.

function secret(){
 $key=getenv('PAYSTACK_SECRET')?:'';
 if(mode()==='demo'||!str_starts_with($key,'sk_'.mode().'_'))throw new DomainException('Check payment configuration.');
 return $key;
}
function gateway($path,$payload=null){
 return paystackRequest('transaction/'.$path,$payload);
}
function paystackRequest($path,$payload=null){
 $ch=curl_init('https://api.paystack.co/'.$path);
 curl_setopt_array($ch,[CURLOPT_RETURNTRANSFER=>true,CURLOPT_TIMEOUT=>15,CURLOPT_HTTPHEADER=>['Authorization: Bearer '.secret(),'Content-Type: application/json']]);
 if($payload)curl_setopt($ch,CURLOPT_POSTFIELDS,json_encode($payload));
 $r=json_decode(curl_exec($ch)?:'',true);
 if(($r['status']??false)!==true||!is_array($r['data']??null))throw new DomainException('Payment unavailable. Check your orders before retrying.');
 return $r['data'];
}
function checkout($ref,$email,$total){
 global $s;
 $url=rtrim(getenv('KK_URL')?:'','/');
 if(!str_starts_with($url,'https://')||!filter_var($url,FILTER_VALIDATE_URL))throw new DomainException('Set the public HTTPS address.');
 $data=gateway('initialize',['reference'=>$ref,'email'=>$email,'amount'=>$total,'currency'=>'GHS','channels'=>['card','mobile_money'],'callback_url'=>$url.'/index.php?p=orders']);
 $dest=$data['authorization_url']??'';
 if(!preg_match('~^https://checkout\.paystack\.com/[a-zA-Z0-9_-]+$~D',$dest))throw new DomainException('Checkout link rejected.');
 $s->run('INSERT OR REPLACE INTO checkout_links VALUES(?,?)',$ref,$dest);
 header('Location: '.$dest,true,303);exit;
}
function webhook($s){
 $raw=file_get_contents('php://input');
 if(mode()==='demo'||!hash_equals(hash_hmac('sha512',$raw,secret()),$_SERVER['HTTP_X_PAYSTACK_SIGNATURE']??''))stop(403);
 $event=json_decode($raw,true);
 if(($event['event']??'')==='charge.success'){
  $ref=$event['data']['reference']??'';
  if($o=$s->one('SELECT * FROM orders WHERE ref=?',$ref))$s->settle($o,gateway('verify/'.rawurlencode($ref)));
 }
 if(in_array($event['event']??'',['refund.processed','refund.failed','refund.processing','refund.pending','refund.needs-attention'],true)){
  $data=$event['data']??[];$ref=$data['transaction_reference']??null;
  if(is_string($ref))$s->run("UPDATE refunds SET state=? WHERE order_id IN (SELECT id FROM orders WHERE ref=? AND total=?) AND lower(state)<>'processed'",substr($event['event'],7),$ref,$data['amount']??-1);
 }
 echo 'OK';exit;
}
