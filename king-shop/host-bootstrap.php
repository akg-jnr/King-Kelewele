<?php
// AI did a chunck of this file for hosting validation and environment setup a about 80% of tis code is AI aided 
ini_set('display_errors','0');
umask(0077);
$path=__DIR__.'/hosting.php';
if (!is_file($path)) {
    http_response_code(503);
    exit(!isset($_SERVER['REQUEST_METHOD']) ? "Create king-shop/hosting.php from hosting.example.php first.\n" : 'Shop setup in progress.');
}
$settings=require $path;
if (!in_array($settings['KK_MODE']??null,['demo','test','live'],true)
    || ($settings['KK_URL']??'')!=='https://kingkelewele.store'
    || ($settings['KK_MODE']!=='demo' && !str_starts_with($settings['PAYSTACK_SECRET']??'','sk_'.$settings['KK_MODE'].'_'))) {
    http_response_code(503);
    exit(!isset($_SERVER['REQUEST_METHOD']) ? "Check the hosting mode, HTTPS address and matching payment key.\n" : 'Shop setup in progress.');
}
foreach ($settings as $key=>$value) putenv($key.'='.$value);
define('KK_HOSTED',true);
define('KK_WEB_DIR',dirname(__DIR__).'/public_html');
if (isset($_SERVER['REQUEST_METHOD']) && !is_file(__DIR__.'/data/king2-'.$settings['KK_MODE'].'.sqlite')) {
    http_response_code(503);
    exit('Shop setup in progress.');
}
unset($settings,$path,$key,$value);
