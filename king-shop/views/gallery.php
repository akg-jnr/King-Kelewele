
<?php
// AI use: 9% AI-assisted, 91% independently coded.?>

<h2>From the kitchen</h2>
<?php
$groups=['On the menu'=>[], 'Meal combos'=>[], 'At the shop'=>[], 'Enjoying the food'=>[]];
foreach($menu as $item){
    foreach(photosFor($item['id']) as $src)$groups['On the menu'][]=[$src,$item['name']];
}
foreach(['Meal combos'=>'combos','At the shop'=>'stores','Enjoying the food'=>'customers'] as $label=>$folder){
    foreach(mediaFiles($folder) as $src)$groups[$label][]=[$src,$label];
}
$clips=array_merge($banners,mediaFiles('videos',true));
echo '<a class="under" href="menu.webp">View the printed menu ↗</a>';
foreach($groups as $label=>$images):if(!$images)continue;?>
<h3><?=e($label)?></h3><div class="grid photos">
<?php foreach($images as [$src,$alt]):?><a href="<?=e($src)?>"><img loading="lazy" src="<?=e($src)?>" alt="<?=e($alt)?>"></a><?php endforeach?>
</div><?php endforeach;if($clips):?><h3>Watch King Kelewele</h3><div class="grid photos"><?php foreach($clips as $clip)reel($clip,'King Kelewele video');?></div><?php endif?>
