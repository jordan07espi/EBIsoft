<?php
function deliverPush(Dao $db,callable $send,array $row,string $body,string $tag):bool {
    $sub=json_decode($row['payload'],true);
    if(!Birthdays::allowed($sub['endpoint']??''))return false;
    try{
        $code=$send($sub,$body,$tag);
        if($code>=200 && $code<300)return true;
        if(in_array($code,[404,410],true)){
            $db->query('DELETE FROM subscriptions WHERE endpoint_id=? AND user_id=?',$row['endpoint_id'],$row['user_id']);
        }else error_log("Aviso HTTP $code");
    }catch(Throwable $e){error_log('Aviso: '.get_class($e));}
    return false;
}

function sendTests(Dao $db,callable $send):void {
    $db->query('DELETE FROM push_tests WHERE requested<NOW()-INTERVAL 5 MINUTE');
    $tests=$db->rows('SELECT s.* FROM push_tests t JOIN subscriptions s USING(endpoint_id,user_id)
        JOIN users u ON u.id=s.user_id AND u.active=1');
    foreach($tests as $row){
        if(!$db->query('DELETE FROM push_tests WHERE endpoint_id=? AND user_id=?',$row['endpoint_id'],$row['user_id'])->rowCount())continue;
        deliverPush($db,$send,$row,'¡Listo! Este dispositivo recibe los avisos de EBIsoft.','ebi-test');
    }
}

function dispatchShifts(Dao $db,callable $send,string $day):void {
    if(!$db->one("SELECT GET_LOCK('ebi_shifts',0) locked")['locked'])return;
    try{
        $db->query('DELETE FROM shift_deliveries WHERE shift_day<DATE_SUB(?,INTERVAL 7 DAY)',$day);
        foreach([3,1] as $days){
            $target=(new DateTimeImmutable($day))->modify("+$days days");
            if($target->format('w')!=='0')continue;
            $date=$target->format('Y-m-d');
            $rows=$db->rows('SELECT s.*,t.service,t.room FROM shifts t
                JOIN users u ON u.id=COALESCE(t.actual,t.planned) AND u.active=1
                JOIN subscriptions s ON s.user_id=u.id
                WHERE t.day=? AND t.absent=0 AND NOT EXISTS (
                    SELECT 1 FROM shift_deliveries d WHERE d.notice_day=? AND d.shift_day=t.day
                    AND d.service=t.service AND d.room=t.room AND d.user_id=u.id AND d.endpoint_id=s.endpoint_id
                )',$date,$day);
            foreach($rows as $row){
                $start=$row['service']===1?'09:00':'11:00';
                $area=ROOMS[$row['room']];
                $body='Este domingo '.$target->format('d/m').' te toca servir en '.$area.' a las '.$start.'. Consulta tu turno en EBIsoft.';
                $tag='turno-'.$date.'-'.$row['service'];
                if(deliverPush($db,$send,$row,$body,$tag)){
                    $db->query('INSERT IGNORE INTO shift_deliveries VALUES(?,?,?,?,?,?)',
                        $day,$date,$row['service'],$row['room'],$row['user_id'],$row['endpoint_id']);
                }
            }
        }
    }finally{$db->query("SELECT RELEASE_LOCK('ebi_shifts')");}
}
