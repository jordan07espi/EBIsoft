<?php
const ROOMS=['Bioseguridad','Aula 1','Aula 2','Aula 3','Aula 4'];
const AGES=[1=>[2,4],2=>[5,6],3=>[7,8],4=>[9,11]];
function check($ok,$error='Datos inválidos'){
    if(!$ok) throw new DomainException($error);
}
function field($value,$max=100,$required=true){
    $v=trim((string)$value);
    check((!$required || $v!=='') && mb_strlen($v)<=$max,"Revisa los campos. Máximo $max caracteres.");
    return $v;
}
function validDate($day,$sunday=true){
    $dt=DateTimeImmutable::createFromFormat('!Y-m-d',$day);
    check($dt && $dt->format('Y-m-d')===$day && $day>='1900-01-01' && (!$sunday || $dt->format('w')==='0'),
        $sunday?'Selecciona un domingo válido.':'Fecha inválida.');
    return $dt;
}
function number($v,$min,$max){
    check(filter_var($v,FILTER_VALIDATE_INT)!==false && $v>=$min && $v<=$max,'Número fuera del rango permitido.');
    return (int)$v;
}
final class Plan {
    const HEADERS=[
        'lesson'=>['domingo','titulo','tematica','serie','devocional','notas'],
        'shift'=>['domingo','servicio','aula','puesto','cedula']
    ];
    function __construct(private Dao $db){}
    private array $previous=[];
    function warning($day,$user,$room){
        $last=validDate($day)->modify('-7 days')->format('Y-m-d');
        $areas=[];
        $this->previous[$last]??=$this->db->assignments($last);
        foreach($this->previous[$last] as $a){
            if($a['person']===$user['id']) $areas[]=$a['room'];
        }
        if(!$areas) return;
        $label=fn($n)=>$n===-1?'Devocional':ROOMS[$n];
        $note=in_array($room,$areas,true)?'repite '.$label($room):'ya sirvió en '.implode(' y ',array_map($label,array_unique($areas)));
        return $day.' · '.$user['name'].' '.$note.' respecto al domingo anterior.';
    }
    // Se ejecuta dentro de una sola transacción. Nunca sustituye puestos existentes.
    function addTeam(string $day,int $service,int $room,array $members):string {
        check(count($members)>=1 && count($members)<=20,'Selecciona entre 1 y 20 integrantes.');
        $ids=[];
        $slots=[];
        foreach($members as $member){
            $ids[]=number($member['id']??0,1,PHP_INT_MAX);
            $slots[]=number($member['slot']??0,1,20);
        }
        check(count(array_unique($ids))===count($ids) && count(array_unique($slots))===count($slots),
            'Revisa los integrantes y puestos repetidos.');
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $users=array_column($this->db->rows("SELECT id,name FROM users WHERE active=1 AND id IN ($marks) FOR UPDATE",...$ids),null,'id');
        check(count($users)===count($ids),'Algún integrante ya no está disponible.');
        $existing=$this->db->rows('SELECT room,slot,planned,actual FROM shifts WHERE day=? AND service=? FOR UPDATE',$day,$service);
        $free=range(1,20);
        foreach($existing as $item){
            if($item['room']==$room)unset($free[$item['slot']-1]);
            foreach(['planned','actual'] as $key){
                $id=$item[$key];
                if(isset($users[$id]))check(false,$users[$id]['name'].' ya tiene un puesto en este servicio.');
            }
        }
        check($slots===array_slice(array_values($free),0,count($ids)),'Los puestos cambiaron. Cierra el formulario y revisa el equipo.');
        $args=$warnings=[];
        foreach($ids as $i=>$id){
            array_push($args,$day,$service,$room,$slots[$i],$id);
            if($note=$this->warning($day,$users[$id],$room))$warnings[]=$note;
        }
        $this->db->query('INSERT INTO shifts(day,service,room,slot,planned) VALUES '.
            implode(',',array_fill(0,count($ids),'(?,?,?,?,?)')),...$args);
        $message=count($ids)===1?'1 integrante asignado':count($ids).' integrantes asignados';
        return implode("\n",[$message,...$warnings]);
    }
    function save($type,$row,$manual=false){
        $date=validDate($day=$row[0]);
        if($type==='lesson'){
            $ref=trim((string)$row[4]);
            $user=null;
            if($ref!==''){
                if($manual){
                    $id=number($ref,1,PHP_INT_MAX);
                    $user=$this->db->one('SELECT id,name FROM users WHERE active=1 AND id=?',$id);
                }else{
                    $key=ctype_digit($ref)?'cedula':'name';
                    $matches=$this->db->rows("SELECT id,name FROM users WHERE active=1 AND $key=? LIMIT 2",$ref);
                    if(count($matches)===1) $user=$matches[0];
                }
                check($user,'Selecciona un responsable activo. En Excel usa su cédula de 10 dígitos o su nombre completo único.');
            }
            $this->db->query('INSERT INTO lessons(day,title,topic,series,devotional,notes,devotional_id)
                VALUES(?,?,?,?,?,?,?) ON DUPLICATE KEY UPDATE title=VALUES(title),topic=VALUES(topic),
                series=VALUES(series),devotional=VALUES(devotional),notes=VALUES(notes),devotional_id=VALUES(devotional_id)',
                $day,field(mb_strtoupper($row[1]),180),field(mb_strtoupper($row[2]),240,false),
                field(mb_strtoupper($row[3]),180,false),$user['name']??'',field(mb_strtoupper($row[5]),500,false),$user['id']??null);
            return $user?$this->warning($day,$user,-1):null;
        }
        $service=number($row[1],1,2);
        $room=number($row[2],0,4);
        $slot=number($row[3],1,20);
        $user=$this->db->one('SELECT id,name FROM users WHERE cedula=? AND active=1',(string)$row[4]);
        check($user,'Cédula desconocida o usuario inactivo.');
        $id=$user['id'];
        $old=$this->db->one('SELECT * FROM shifts WHERE day=? AND service=? AND room=? AND slot=? FOR UPDATE',$day,$service,$room,$slot);
        if($old){
            check($old['planned']==$id || (!$old['actual'] && !$old['absent']),'Restablece primero el control de llegada.');
            $this->db->query('UPDATE shifts SET planned=? WHERE id=?',$id,$old['id']);
        } else {
            $this->db->query('INSERT INTO shifts(day,service,room,slot,planned) VALUES(?,?,?,?,?)',$day,$service,$room,$slot,$id);
        }
        return $this->warning($day,$user,$room);
    }
}
