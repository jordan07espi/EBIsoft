<?php
final class Birthdays {
    static function today(Dao $db,string $day):array {
        $md=substr($day,5);
        $leap=$md==='02-28' && !date('L',strtotime($day));
        return $db->rows("SELECT id,name FROM users WHERE active=1 AND DATE_FORMAT(birth,'%m-%d') IN (?,?) ORDER BY name",$md,$leap?'02-29':$md);
    }
    static function allowed(string $url):bool {
        return (bool)preg_match('~^https://(?:fcm\.googleapis\.com|updates\.push\.services\.mozilla\.com|(?:[a-z0-9-]+\.)*push\.apple\.com|(?:[a-z0-9-]+\.)+notify\.windows\.com)/[^\s]+$~iD',$url);
    }
    static function message(array $person,int $recipient):string {
        return $person['id']===$recipient
            ? "¡Feliz cumpleaños, ".$person['name']."! Que Dios bendiga tu vida. Con cariño, el equipo EBI."
            : "Hoy es el cumpleaños de ".$person['name'].". ¡Envíale tu felicitación!";
    }
}
