<?php
// AI use: 5% AI-assisted, 90% independently coded. The built in AI-agent just did the debugging.

function choices(int $id): array {
    $fields=[];
    if($id===7)$fields['protein']=['Pork','Gizzard','Sausage'];
    if(in_array($id,[7,8,9,10],true))
        $fields['flavour']=['Pineapple','Mango','Watermelon','Orange'];
    if(!in_array($id,[8,9,10],true))
        $fields['groundnuts']=['With groundnuts','No groundnuts'];
    return $fields;
}
function variant(int $id):string {
    if($id===6)throw new DomainException('Add extras with kelewele.');
    $key=(string)$id;
    foreach(choices($id) as $name=>$options){
        $choice=field($name);
        if(!in_array($choice,$options,true))throw new DomainException('Check your meal options.');
        $key.=':'.$choice;
    }
    if($id===1 && isset($_POST['extra']))$key.=':Extra kelewele';
    return $key;
}
