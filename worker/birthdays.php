<?php
use Minishlink\WebPush\{WebPush,Subscription};
require __DIR__.'/vendor/autoload.php';
require __DIR__.'/app/Dao.php';
require __DIR__.'/app/Birthdays.php';
require __DIR__.'/app/Plan.php';
require __DIR__.'/app/Reminders.php';
date_default_timezone_set('America/Guayaquil');

function dispatchBirthdays(Dao $db, callable $send, string $day):void {
    if(!$db->one("SELECT GET_LOCK('ebi_birthday',0) locked")['locked']) return;
    try {
        foreach(Birthdays::today($db,$day) as $person){
            $pending=$db->rows('SELECT s.* FROM subscriptions s JOIN users u ON u.id=s.user_id AND u.active=1
                WHERE NOT EXISTS (SELECT 1 FROM birthday_deliveries d WHERE d.endpoint_id=s.endpoint_id AND d.day=? AND d.birthday_id=?)',$day,$person['id']);
            foreach($pending as $row){
                $sub=json_decode($row['payload'],true);
                if(!Birthdays::allowed($sub['endpoint']??'')) continue;
                $tag=$day.'-'.$person['id'];
                try{
                    $code=$send($sub,Birthdays::message($person,$row['user_id']),$tag);
                    if($code>=200 && $code<300){
                        $db->query('INSERT IGNORE INTO birthday_deliveries VALUES(?,?,?)',$day,$person['id'],$row['endpoint_id']);
                    }elseif(in_array($code,[404,410])){
                        $db->query('DELETE FROM subscriptions WHERE endpoint_id=?',$row['endpoint_id']);
                    }else error_log("Web Push HTTP $code");
                }catch(Throwable $e){error_log('Web Push: '.get_class($e));}
            }
        }
        $db->query('DELETE FROM birthday_deliveries WHERE day < DATE_SUB(?,INTERVAL 7 DAY)',$day);
    }finally{$db->query("SELECT RELEASE_LOCK('ebi_birthday')");}
}
function sender():callable {
    $push=new WebPush(['VAPID'=>['subject'=>ebiSetting('VAPID_SUBJECT'),'publicKey'=>ebiSetting('VAPID_PUBLIC'),'privateKey'=>ebiSetting('VAPID_PRIVATE')]],[],15);
    return function($sub,$body,$tag)use($push){
        $payload=json_encode(compact('body','tag'),JSON_UNESCAPED_UNICODE);
        $report=$push->sendOneNotification(Subscription::create($sub),$payload,['TTL'=>max(1,strtotime('tomorrow')-time())]);
        return $report->getResponse()?->getStatusCode()??0;
    };
}
if(realpath($_SERVER['SCRIPT_FILENAME'])===__FILE__){
    $send=sender();
    echo "Servicio de cumpleaños y turnos activo\n";
    $next=0;
    while(true){
        try{
            $db=new Dao();
            sendTests($db,$send);
            if(time()>=$next && (int)date('G')>=8){
                $day=date('Y-m-d');
                dispatchShifts($db,$send,$day);
                dispatchBirthdays($db,$send,$day);
                $next=time()+300;
            }
            unset($db);
        }catch(Throwable $e){error_log('Avisos: '.get_class($e).' '.$e->getCode());}
        sleep(10);
    }
}
