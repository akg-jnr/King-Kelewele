<?php
require __DIR__.'/../host-bootstrap.php';
// AI use: 100% independently coded.

date_default_timezone_set('Africa/Accra');
function localDemo(): bool {return mode()==='demo' && !defined('KK_HOSTED');}
function mode(){return getenv('KK_MODE')?:'demo';}
if(!in_array(mode(),['demo','test','live'],true))exit('Check KK_MODE');
require __DIR__.'/Store.php';
