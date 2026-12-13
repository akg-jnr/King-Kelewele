<?php
// AI use: 3% AI-assisted, 97% independently coded. restructured the files indentations and arrangement to make it look neat.

$notice=$_SESSION['notice']??'';unset($_SESSION['notice']);
$branches=$s->all('SELECT * FROM branches WHERE active=1 ORDER BY id');
if(!in_array($_SESSION['branch']??null,array_column($branches,'id'),true))$_SESSION['branch']=$branches[0]['id']??0;
$profile=$role==='customer' ? $s->one('SELECT * FROM customer_profiles WHERE user_id=?',$uid) : null;
$preferences=$role==='customer' ? $s->one('SELECT * FROM customer_preferences WHERE user_id=?',$uid) : null;
$profilePhone=($preferences['contact']??'saved')==='saved' ? ($profile['phone']??'') : '';
$quote=$s->quote();$count=array_sum($_SESSION['cart']??[]);
$deal=$s->deal();
$menu=$s->all('SELECT * FROM menu WHERE active=1 AND id<>6 AND id NOT IN(SELECT item_id FROM branch_menu WHERE branch_id=? AND available=0) ORDER BY CASE id WHEN 7 THEN 0 WHEN 4 THEN 3 WHEN 3 THEN 4 ELSE id END',$_SESSION['branch']);
$extra=$s->one('SELECT * FROM menu WHERE id=6 AND active=1');

$deals=$s->all('SELECT * FROM deals ORDER BY start DESC');
$reviews=$s->all('SELECT rating,body FROM reviews WHERE visible=1 ORDER BY id DESC LIMIT 50');
if($page==='orders')$orders=$s->all('SELECT o.*,r.id reviewed FROM orders o LEFT JOIN reviews r ON o.id=r.order_id WHERE o.user=? ORDER BY o.id DESC',$uid);
if($page==='desk'){
 $orders=$s->all("SELECT o.*,p.full_name,c.called_at FROM orders o
    LEFT JOIN customer_profiles p ON p.user_id=o.user
    LEFT JOIN delivery_requests d ON d.order_id=o.id
    LEFT JOIN ready_calls c ON c.order_id=o.id
    WHERE (o.status IN ('Paid','Preparing','Ready') OR (d.received_at IS NOT NULL AND d.collected_at IS NULL))
      AND NOT EXISTS (SELECT 1 FROM refunds r WHERE r.order_id=o.id)
    ORDER BY o.paid,o.id");
 if($role==='owner'){
  $edit=['menu'=>$s->all('SELECT * FROM menu'),'branch'=>$s->all('SELECT * FROM branches'),'deal'=>$deals];
  $moderation=$s->all('SELECT * FROM reviews ORDER BY id DESC');
  require_once __DIR__.'/Sales.php';
  $selectedDay=reportDay($_GET['day']??'');
  $dailySales=salesRows($s,$selectedDay,$selectedDay->modify('+1 day'));
 }
}
// Group prices on one card while preserving separate stock and price records.
$cards=[];
foreach($menu as $item){
 $group=match($item['id']){11=>4,5=>2,9,10=>8,default=>$item['id']};
 $cards[$group][]=$item;
}
