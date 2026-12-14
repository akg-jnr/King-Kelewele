<?php
// AI use: 10% AI-assisted, 90% independently coded. Built in agent provided more convenient and shorter codes for some functions and also helped with debugging.

ini_set('display_errors','0');
require __DIR__.'/../app/config.php';
require __DIR__.'/../app/Payment.php';
require __DIR__.'/../app/ShopExtras.php';
require __DIR__.'/../app/SignInCodes.php';
header("Content-Security-Policy: default-src 'self'; base-uri 'none'; frame-ancestors 'none'; form-action 'self' https://checkout.paystack.com; object-src 'none'");
header('X-Content-Type-Options: nosniff');
header('Referrer-Policy: no-referrer');
header('Cache-Control: no-store');
function stop($code){
 http_response_code($code);
 $message=[403=>'You do not have access to this action.',404=>'Page not found.',409=>'This order changed. Refresh and try again.',422=>'Please check the details you entered.'][$code]??'The request could not be completed.';
 echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>King Kelewele</title>
<link rel="icon" type="image/png" sizes="180x180" href="/favicon.png">
<link rel="apple-touch-icon" href="/favicon.png">
<main><h1>King Kelewele</h1><p>'.$message.'</p><a href="index.php">Return to the shop</a></main></html>';exit;
}
function go($page,$message=''){
 if($message)$_SESSION['notice']=$message;
 header('Location: index.php?p='.$page,true,303);exit;
}
function field($key,$max=100){
 $raw=$_POST[$key]??'';
 if(!is_string($raw)||strlen($raw)>1600||preg_match('/[\x00-\x08\x0b\x0c\x0e-\x1f\x7f]/',$raw))stop(422);
 $v=trim(preg_replace('/[\p{Z}\s]+/u',' ',$raw)??'');
 if($v===''||strlen($v)>$max)throw new DomainException("Check the $key field.");
 return $v;
}
function num($key,$min=1,$max=99999999){
 $v=filter_var(field($key),FILTER_VALIDATE_INT);
 if($v===false||$v<$min||$v>$max)throw new DomainException("Check the $key value.");
 return $v;
}
function allow(...$roles){global $role;if(!in_array($role,$roles,true))stop(403);}
set_exception_handler(function($e){error_log(get_class($e).' on line '.$e->getLine());stop(500);});
$s=new Store;
$post=$_SERVER['REQUEST_METHOD']==='POST';
if($post&&($_GET['p']??'')==='hook')webhook($s);
ini_set('session.use_strict_mode','1');
session_set_cookie_params(['httponly'=>true,'secure'=>(!localDemo() && !KK_LOCAL_TEST)||!empty($_SERVER['HTTPS']),'samesite'=>'Lax']);
// Keep demo sessions, carts and sign-in state out of the live shop.
session_name(mode()==='demo'?'KingShop2':'KingShop2'.mode());session_start();
if(time()-($_SESSION['seen']??time())>1800){$_SESSION=[];session_regenerate_id(true);}
if(!isset($_GET['updates']))$_SESSION['seen']=time();
$user=$s->account('id',$_SESSION['uid']??0);
if(isset($_SESSION['uid']) && (!$user || (int)$user['generation']!==($_SESSION['generation']??0)
   || !hash_equals(hash('sha256',$user['hash']),$_SESSION['credential']??''))){
 $_SESSION=[];session_regenerate_id(true);$user=false;
}
$token=$_SESSION['token']??=bin2hex(random_bytes(32));
$role=$user['role']??'guest';$uid=$user['id']??0;
$page=$_GET['p']??'home';
if(!in_array($page,['home','bag','account','orders','desk','staff','menu','visit','gallery','reviews','help','offers'],true))stop(404);
if($page==='staff')allow('owner');
if($page==='desk')allow('owner','staff');
if($page==='desk' && !$post && isset($_GET['download'])){
 allow('owner');
 require __DIR__.'/../app/Sales.php';
 downloadSales($s);
}
if($page==='orders'&&!$user)go('account','Sign in to view your orders.');
if($page==='orders')allow('customer');
if (!$post && $page==='orders' && mode()!=='demo' && isset($_GET['reference'])) {
    $ref=$_GET['reference'];
    if (is_string($ref) && preg_match('/^KK-[a-f0-9]{24}$/D',$ref)) {
        $order=$s->one('SELECT * FROM orders WHERE ref=? AND user=?',$ref,$uid);
        if ($order && $order['status']==='Pending') {
            try {
                $s->settle($order,gateway('verify/'.rawurlencode($ref)));
                go('orders','Payment confirmed.');
            } catch (DomainException $e) {
                go('orders','Payment is not confirmed yet. Check your order status before paying again.');
            }
        }
    }
    go('orders');
}
if(!$post && $page==='orders' && isset($_GET['updates'])){
 header('Content-Type: application/json');
 echo json_encode($s->all("SELECT id,status FROM orders WHERE user=? AND status='Ready'",$uid));exit;
}
if($post){
 if(!is_string($_POST['token']??null)||!hash_equals($token,$_POST['token'])){
  if($page==='account')go('account','Your form expired. Please enter your details again.');
  stop(403);
 }
 try{require __DIR__.'/../app/Controller.php';}
 catch(DomainException $e){
  if($page==='account' && ($_POST['action']??'')==='consume_link' &&
      in_array($_POST['purpose']??'',['reset','verify'],true) && is_string($_POST['code']??null) &&
      preg_match('/^[a-f0-9]{64}$/D',$_POST['code'])){
   go('account&purpose='.$_POST['purpose'].'&code='.$_POST['code'],$e->getMessage());
  }
  go($page,$e->getMessage());
 }
 catch(PDOException $e){if($e->getCode()!='23000')throw $e;go($page,'That entry already exists. Check your details.');}
}
require __DIR__.'/../app/Read.php';
require __DIR__.'/../views/layout.php';
