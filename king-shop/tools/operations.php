<?php
//AI helped debug the code , so about 20% of the code was AI assisted.
if(PHP_SAPI!=='cli')exit(1);
require __DIR__.'/../app/config.php';
require __DIR__.'/../app/ShopExtras.php';
require __DIR__.'/../app/Payment.php';
require __DIR__.'/../app/Receipts.php';
umask(0077);
$s=new Store;
$task=$argv[1]??'health';
if($task==='backup'){
 $dir=getenv('KK_BACKUP_DIR')?:__DIR__.'/../data/backups';
 if(!is_dir($dir)&&!mkdir($dir,0700,true))throw new RuntimeException('Backup folder unavailable.');
 $path=$dir.'/'.mode().'-'.gmdate('Ymd-His').'-'.bin2hex(random_bytes(3)).'.sqlite';
 $s->db->exec('VACUUM INTO '.$s->db->quote($path));
 $copy=new PDO('sqlite:'.$path);
 if($copy->query('PRAGMA integrity_check')->fetchColumn()!=='ok')throw new RuntimeException('Backup verification failed.');
 echo "Verified backup: ".$path.PHP_EOL;exit;
}
if($task==='health'){
 foreach(['users','orders','zones','refunds','ready_alerts'] as $table)$s->db->query("SELECT 1 FROM $table LIMIT 1");
 if($s->db->query('PRAGMA quick_check')->fetchColumn()!=='ok')throw new RuntimeException('Database integrity check failed.');
 $pending=$s->one('SELECT count(*) n FROM ready_alerts WHERE sent=0')['n'];
 $receipts=$s->one('SELECT count(*) n FROM receipt_queue')['n'];
 echo "Database OK. Pending receipts: $receipts. Pending ready emails: $pending\n";exit;
}
if($task!=='work')exit(2);
$lock=fopen(__DIR__.'/../data/worker-'.mode().'.lock','c');
if(!$lock || !flock($lock,LOCK_EX|LOCK_NB))exit;

foreach (['test','live'] as $destination) {
    $prefix=__DIR__.'/../data/prepare-'.$destination;
    if (mode()!=='demo' || !checkoutPaused() || !is_file($prefix.'.request')) continue;
    require_once __DIR__.'/prepare-live.php';
    try {
        $report=['prepared'=>true,'counts'=>prepareShop($destination)];
    } catch (Throwable $e) {
        $report=['prepared'=>false];
        error_log('Shop preparation stopped on line '.$e->getLine());
    }
    file_put_contents($prefix.'.json',json_encode($report),LOCK_EX);
    unlink($prefix.'.request');
}
$s->run("INSERT OR IGNORE INTO ready_alerts(order_id) SELECT o.id FROM orders o LEFT JOIN refunds r ON r.order_id=o.id WHERE o.status='Ready' AND r.order_id IS NULL");
foreach($s->all("SELECT o.id,u.email,f.zone,d.order_id delivery_request FROM ready_alerts a JOIN orders o ON a.order_id=o.id JOIN users u ON u.id=o.user JOIN verified_users v ON v.user_id=u.id LEFT JOIN fulfilment f ON f.order_id=o.id LEFT JOIN delivery_requests d ON d.order_id=o.id WHERE a.sent=0 AND o.status='Ready' ORDER BY o.id LIMIT 100") as $row){
 $text=($row['zone']||$row['delivery_request'])?'Your meal is ready for delivery.':'Your meal is ready. Collect it at the shop or call 024 803 1185 or 059 273 0054 to request delivery.';
 if(mode()==='test') $text='Your test order was marked ready. No food will be prepared. Do not travel to the shop or pay a delivery fee.';
 if(sendShopMail($row['email'],(mode()==='test'?'[TEST] ':'').'King Kelewele order #'.$row['id'].' is ready',$text))$s->run('UPDATE ready_alerts SET sent=1 WHERE order_id=?',$row['id']);
}
if(mode()!=='demo' && getenv('KK_MAIL_ENABLED')==='1')processReceipts($s,'sendShopMail');
$s->run('DELETE FROM email_changes WHERE expires<?',time());
if(mode()!=='demo'){
 foreach($s->all("SELECT o.* FROM orders o LEFT JOIN cancelled_payments c ON c.order_id=o.id WHERE status='Pending' AND c.order_id IS NULL AND created<datetime('now','-30 minutes') ORDER BY random() LIMIT 10") as $order){
  try{reconcilePending($s,$order);}catch(DomainException $e){error_log('Payment reconciliation needs review for order '.(int)$order['id']);}
 }
}
$s->run('DELETE FROM account_tokens WHERE expires<?',time());
$policy=$s->one('SELECT days FROM privacy_policy WHERE id=1');
if($policy){
 $days='-'.(int)$policy['days'].' days';
 $s->db->beginTransaction();
 try{
  $s->run("UPDATE delivery_requests SET location='' WHERE collected_at IS NOT NULL AND order_id IN(SELECT order_id FROM completions WHERE finished<datetime('now',?))",$days);
  $s->run("UPDATE fulfilment SET address='' WHERE order_id IN(SELECT order_id FROM completions WHERE finished<datetime('now',?))",$days);
  $s->run("UPDATE orders SET phone='' WHERE id IN(SELECT order_id FROM completions WHERE finished<datetime('now',?))",$days);
  $s->db->commit();
 }catch(Throwable $e){$s->db->rollBack();throw $e;}
}
