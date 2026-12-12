<?php
// AI use: 10% AI-assisted, 90% independently coded. AI aided in debugging code.

function shopWebDirectory(): string {
    return defined('KK_WEB_DIR') ? KK_WEB_DIR : __DIR__.'/../public';
}
function mediaFiles(string $folder, bool $video=false): array {
    $relative='media/'.$folder.'/';
    $root=shopWebDirectory().'/'.$relative;
    if(!is_dir($root))return [];
    $files=[];
    foreach(scandir($root) as $name){
        $type=strtolower(pathinfo($name,PATHINFO_EXTENSION));
        if(!in_array($type,$video?['mp4','webm']:['jpg','jpeg','png','webp','avif'],true))continue;
        if($name[0]==='.'||is_link($root.$name)||!is_file($root.$name)||!filesize($root.$name))continue;
        $files[]=$relative.rawurlencode($name);
    }
    natsort($files);
    return array_values($files);
}
function photosFor(int $id):array{
    $slot=[1=>'kelewele',2=>'pork',3=>'gizzard',4=>'sausage',5=>'side',7=>'combo',8=>'drinks'][$id]??('item-'.$id);
    if(is_file(shopWebDirectory().'/media/food/'.$slot.'.webp'))return ['media/food/'.$slot.'.webp'];
    foreach (mediaFiles('food') as $photo) {
    $name = pathinfo($photo, PATHINFO_FILENAME);
    if (strtolower($name) === $slot) {
        return [$photo];
    }
}

return [];
}
function reel(string $src,string $label):void{
    echo '<video controls playsinline preload="metadata" aria-label="'.e($label).'" src="'.e($src).'"></video>';
}
