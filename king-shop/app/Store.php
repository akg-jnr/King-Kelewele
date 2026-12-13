<?php
// AI use: 10% AI-assisted, 90% independently coded. AI aided in debugging code.

require_once __DIR__.'/Catalog.php';
require_once __DIR__.'/Counter.php';
class Store {
 public PDO $db;
 function __construct(){
  $this->db=new PDO('sqlite:'.__DIR__.'/../data/king2-'.KK_DATABASE_MODE.'.sqlite',null,null,[PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
  $this->db->exec('PRAGMA foreign_keys=ON; PRAGMA busy_timeout=5000');
 }
 function run($sql,...$values){
  $q=$this->db->prepare($sql); $q->execute($values);return $q;
 }
 function one($sql,...$v){return $this->run($sql,...$v)->fetch();}
 function all($sql,...$v){return $this->run($sql,...$v)->fetchAll();}
 function account($column,$value){
  $where=$column==='email'?'u.email=?':'u.id=?';
  return $this->one("SELECT u.*,COALESCE(a.generation,0) AS generation FROM users u
   LEFT JOIN staff_access a ON a.user_id=u.id WHERE $where AND COALESCE(a.enabled,1)=1",$value);
 }
 function deal(){
  $branch=(int)($_SESSION['branch']??0);
  return $this->one("SELECT * FROM deals WHERE date('now') BETWEEN start AND finish AND NOT EXISTS(SELECT 1 FROM branch_offers bo WHERE bo.deal_id=deals.id AND bo.branch_id<>?) ORDER BY percent DESC,id DESC LIMIT 1",$branch);}
 function quote(){
  $items=[];$sum=0;
  foreach($_SESSION['cart']??[] as $id=>$qty){
   $parts=explode(':',$id);
   $p=$this->one('SELECT * FROM menu WHERE id=?',array_shift($parts));
   if($p && $this->one('SELECT 1 FROM branch_menu WHERE branch_id=? AND item_id=? AND available=0',$_SESSION['branch']??0,$p['id']))$p['active']=0;
   if($p && in_array('Extra kelewele',$parts,true)){
    $extra=$this->one('SELECT * FROM menu WHERE id=6');
    $p['price']+=$extra['price'];
    if(!$extra['active'] || $this->one('SELECT 1 FROM branch_menu WHERE branch_id=? AND item_id=6 AND available=0',$_SESSION['branch']??0))$p['active']=0;
   }
   if($parts && $p)$p['name'].=' · '.implode(' · ',$parts);
   if(!$p)throw new DomainException('Menu changed. Clear your bag and try again.');
   $items[]=['id'=>$id,'name'=>$p['name'],'qty'=>$qty,'price'=>$p['price'],'active'=>$p['active']];
   $sum+=$qty*$p['price'];
  }
  $pct=$this->deal()['percent']??0;
  return ['items'=>$items,'sum'=>$sum,'pct'=>$pct,'total'=>$sum-(int)round($sum*$pct/100)];
 }
 function createOrder($user,$branch,$phone,$digest,$delivery=false){
  $this->db->exec('BEGIN IMMEDIATE');
  try{
   $q=$this->quote();
   $b=$this->one('SELECT * FROM branches WHERE active=1 AND id=?',$branch);
   if(!$b||!$q['items']||in_array(0,array_column($q['items'],'active'))||!hash_equals(hash('sha256',json_encode([$q,$b])),$digest))throw new DomainException('Your bag or pickup details changed. Review them before paying.');
   if (!empty($_SESSION['branch']) && $branch!==(int)$_SESSION['branch']) throw new DomainException('Select the branch again.');
   if (!shopOpen(shopSchedule($this,$b),new DateTimeImmutable())) throw new DomainException('The kitchen is closed. Check the branch hours before ordering.');
   $ref='KK-'.bin2hex(random_bytes(12));
   $this->run("INSERT INTO orders(ref,user,phone,branch,items,total,status) VALUES(?,?,?,?,?,?,'Pending')",$ref,$user,$phone,$b['name'].' · '.$b['address'],json_encode($q),$q['total']);
   $orderId = $this->db->lastInsertId();
   $this->run('INSERT INTO fulfilment(order_id) VALUES(?)',$orderId);
   if ($delivery) $this->run('INSERT INTO delivery_requests(order_id) VALUES(?)',$orderId);
   $this->db->exec('COMMIT');return $ref;
  }catch(Throwable $e){$this->db->exec('ROLLBACK');throw $e;}
 }
 function settle($order,$transaction){
  if(($transaction['reference']??null)!==$order['ref']||($transaction['status']??null)!=='success'||($transaction['amount']??null)!==$order['total']||($transaction['currency']??null)!=='GHS'||($transaction['domain']??null)!==mode())throw new DomainException('Payment unconfirmed. Check your order again before paying.');
  $paidAt = null;
  if (!empty($transaction['paid_at'])) {
   try { $paidAt = (new DateTimeImmutable($transaction['paid_at']))->setTimezone(new DateTimeZone('Africa/Accra'))->format('Y-m-d H:i:s'); }
   catch (Exception $ignored) { /* Fall back to the verified confirmation time. */ }
  }
  $updated=$this->run("UPDATE orders SET status='Paid',paid=COALESCE(?,CURRENT_TIMESTAMP) WHERE ref=? AND status='Pending'",$paidAt,$order['ref']);
  if ($updated->rowCount() && mode()==='test' && getenv('KK_MAIL_ENABLED')==='1') {
   // A mail outage must never turn a verified payment into a failed checkout.
   try {
    require_once __DIR__.'/Receipts.php';
    processReceipts($this,'sendShopMail',(int)$order['id']);
   } catch (Throwable $e) {
    error_log('Test receipt left for the worker for order '.(int)$order['id']);
   }
  }
 }
}
