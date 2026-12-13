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
// A private test installation may return to the local PHP server. Never infer a URL from Host.
$loopbackTest = ($settings['KK_MODE']??'')==='test'
    && ($settings['KK_URL']??'')==='http://127.0.0.1:8081'
    && (PHP_SAPI==='cli' || (PHP_SAPI==='cli-server' && ($_SERVER['REMOTE_ADDR']??'')==='127.0.0.1' && ($_SERVER['SERVER_PORT']??0)==8081));
if (!in_array($settings['KK_MODE']??null,['demo','test','live'],true)
    || (!$loopbackTest && ($settings['KK_URL']??'')!=='https://kingkelewele.store')
    || ($settings['KK_MODE']!=='demo' && (
        !extension_loaded('curl')
        || !preg_match('/^sk_'.$settings['KK_MODE'].'_[a-zA-Z0-9_-]+$/D', $settings['PAYSTACK_SECRET']??'')
        || (!empty($settings['PAYSTACK_WEBHOOK_SECRET']) && !str_starts_with($settings['PAYSTACK_WEBHOOK_SECRET'],'whsec_'))
    ))) {
    http_response_code(503);
    exit(!isset($_SERVER['REQUEST_METHOD']) ? "Check the hosting mode, HTTPS address and matching payment key.\n" : 'Shop setup in progress.');
}
$settings['PAYSTACK_WEBHOOK_SECRET'] ??= '';
foreach ($settings as $key=>$value) putenv($key.'='.$value);
define('KK_HOSTED',true);
define('KK_LOCAL_TEST',$loopbackTest);
define('KK_WEB_DIR',dirname(__DIR__).'/public_html');
// The hosted test shop can keep its existing preview accounts. Live always uses its own file.
$reusePreview = $settings['KK_MODE']==='test' && ($settings['KK_TEST_USE_PREVIEW_DB']??'0')==='1';
define('KK_DATABASE_MODE', $reusePreview ? 'demo' : $settings['KK_MODE']);
if ((isset($_SERVER['REQUEST_METHOD']) || $reusePreview) && !is_file(__DIR__.'/data/king2-'.KK_DATABASE_MODE.'.sqlite')) {
    http_response_code(503);
    exit('Shop setup in progress.');
}
unset($settings,$path,$key,$value);
