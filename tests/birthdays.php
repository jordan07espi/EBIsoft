<?php
require '/srv/birthdays.php';
$db=new Dao();
if(!$db->one("SELECT id FROM users WHERE id=1 AND cedula='0000000001'")) throw new Exception('Solo pruebas');
$db->transaction(function()use($db){
    $db->query("UPDATE users SET birth='2000-02-29' WHERE id=3");
    foreach([2,3] as $id){
        $sub=json_encode(['endpoint'=>'https://fcm.googleapis.com/mock/'.$id]);
        $db->query('REPLACE INTO subscriptions VALUES(?,?,?)',hash('sha256',$sub),$id,$sub);
    }
});
$messages=[];
$send=function($sub,$body,$tag)use(&$messages){
    $messages[]=$body;
    return 201;
};
dispatchBirthdays($db,$send,'2031-02-28');
dispatchBirthdays($db,$send,'2031-02-28');
if(count($messages)!==2 || !str_contains(implode(' ',$messages),'Feliz') || !str_contains(implode(' ',$messages),'Hoy es')) throw new Exception('Avisos incorrectos');
if(Birthdays::today($db,'2032-02-28') || !Birthdays::today($db,'2032-02-29'))throw new Exception('Bisiesto');
echo "OK cumpleaños, destinatarios, año bisiesto y deduplicación";

$db->query("DELETE FROM shift_deliveries WHERE shift_day='2026-12-27'");
$deliveries=[];
$mock=function($sub,$body,$tag)use(&$deliveries){
    $deliveries[]=[$sub['endpoint'],$body,$tag];
    return 201;
};
foreach(['2026-12-23','2026-12-24','2026-12-24','2026-12-25','2026-12-26','2026-12-26'] as $day){
    dispatchShifts($db,$mock,$day);
}
if(count($deliveries)!==4)throw new Exception('Cantidad de avisos de turno incorrecta');
foreach($deliveries as [$endpoint,$body]){
    $room=str_ends_with($endpoint,'/2')?'Bioseguridad':'Aula 1';
    if(!str_contains($body,$room)||!str_contains($body,'11:00')||!str_contains($body,'27/12'))throw new Exception('Turno incorrecto');
}
$db->query('INSERT INTO push_tests(endpoint_id,user_id) SELECT endpoint_id,user_id FROM subscriptions WHERE user_id=2');
sendTests($db,$mock);
sendTests($db,$mock);
if(count($deliveries)!==5||!str_ends_with($deliveries[4][0],'/2'))throw new Exception('Dispositivo de prueba incorrecto');
echo "\nOK recordatorios de aula y Bioseguridad, deduplicación y aviso de prueba\n";
