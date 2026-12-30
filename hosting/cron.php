<?php
if(PHP_SAPI!=='cli'){http_response_code(404);exit;}
require __DIR__.'/worker/birthdays.php';
$db=new Dao();
// Evitar un correo por minuto por la recomendación opcional de Web Push.
set_error_handler(static fn($level,$text)=>str_contains($text,'GMP or BCMath'),E_USER_NOTICE);
try{$send=sender();}finally{restore_error_handler();}
sendTests($db,$send);
if((int)date('G')>=8){
    dispatchShifts($db,$send,date('Y-m-d'));
    dispatchBirthdays($db,$send,date('Y-m-d'));
}
