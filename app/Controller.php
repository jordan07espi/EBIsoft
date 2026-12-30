<?php
final class Controller {
    function __construct(private Dao $db){}
    private function readPhoto(){
        $photo=null;
        if(($_FILES['photo']['error']??UPLOAD_ERR_NO_FILE)!==UPLOAD_ERR_NO_FILE){
            $file=$_FILES['photo'];
            check(!$file['error'] && $file['size']<=1000000,'Foto demasiado grande.');
            $size=@getimagesize($file['tmp_name']);
            check($size && $size[2]===IMAGETYPE_PNG && max($size[0],$size[1])<=512,'Foto no válida.');
            $image=@imagecreatefrompng($file['tmp_name']);
            check($image,'No se pudo leer la foto.');
            ob_start();
            imagepng($image);
            $photo=ob_get_clean();
        }
        return $photo;
    }
    private function saveChild($p,$id=0){
        $birth=$p['birth']??'';
        validDate($birth,false);
        check($birth<=churchToday(),'La fecha de nacimiento no puede ser futura.');
        $photo=$this->readPhoto();
        if($id){
            $old=$this->db->one('SELECT photo IS NOT NULL picture FROM children WHERE id=? FOR UPDATE',$id);
            check($old,'No se encontró la ficha.');
        }
        check($photo!==null || !empty($old['picture']),'Selecciona una foto del niño.');
        return $this->db->saveChild(field(mb_strtoupper($p['name']??'')),$birth,$photo,$id);
    }
    private function manageUser($action,$p,$admin,$uid){
        $id=(int)($p['id']??0);
        if($id){
            $target=$this->db->one('SELECT role,cedula FROM users WHERE id=? FOR UPDATE',$id);
            check($target && ($admin || $target['role']==='Miembro'),'No puedes modificar esta cuenta.');
        }
        if($action==='reset'){
            check($id && $id!==$uid,'Usa Cambiar clave en Perfil.');
            $this->db->query('UPDATE users SET pass=?,version=version+1 WHERE id=?',password_hash($target['cedula'],PASSWORD_DEFAULT),$id);
            $this->db->query('DELETE FROM subscriptions WHERE user_id=?',$id);
            return ['message'=>'Clave restablecida a la cédula. Las sesiones anteriores se cerraron.'];
        }
        check($admin || ($p['role']??'')==='Miembro','Solo puedes gestionar miembros.');
        unset($p['own']);
        $this->account($p);
    }
    function account($p,$setup=false){
        $id=(int)($p['id']??0);
        $role=$setup?'Administrador':($p['role']??'');
        check(in_array($role,['Miembro','Líder','Administrador'],true));
        check(!$this->db->cedulaTaken($p['cedula']??'',$id),'Esta cédula ya está registrada.');
        $first=field(mb_strtoupper($p['first_name']??''));
        $last=field(mb_strtoupper($p['last_name']??''));
        $birth=($p['birth']??'')?:null;
        if($birth) check(validDate($birth,false) && $birth<=churchToday(),'Fecha de nacimiento futura.');
        $phone=field($p['phone']??'',24,false);
        check(!$phone || preg_match('/^\+?[0-9 ()-]{7,23}$/D',$phone),'Revisa el teléfono.');
        $photo=$this->readPhoto();
        $args=["$first $last",$first,$last,$birth,$phone,$photo,$p['cedula'],$role];
        if(!$id){
            $this->db->query('INSERT INTO users(id,name,first_name,last_name,birth,phone,photo,cedula,role,pass) VALUES(?,?,?,?,?,?,?,?,?,?)',
                ...[$setup?1:null,...$args,password_hash($p['cedula'],PASSWORD_DEFAULT)]);
        }else{
            check(!$setup);
            $self=$id===$_SESSION['uid'];
            $active=number($p['active'],0,1);
            check(!$self || ($active && ($role==='Administrador'||isset($p['own']))),'No puedes desactivar tu cuenta ni cambiar tu rol.');
            $this->db->query('UPDATE users SET name=?,first_name=?,last_name=?,birth=?,phone=?,photo=coalesce(?,photo),cedula=?,role=?,active=?,version=version+1 WHERE id=?',...[...$args,$active,$id]);
            if($self) $_SESSION['version']++;
            elseif(!$active) $this->db->query('DELETE FROM subscriptions WHERE user_id=?',$id);
        }
    }
    function run($action,$p){
        $db=$this->db;
        $me=$db->one('SELECT id,name,first_name,last_name,role,cedula,phone,birth,photo IS NOT NULL picture FROM users WHERE id=? AND active=1 AND version=?',$_SESSION['uid']??0,$_SESSION['version']??0);
        $setup=in_array($action,['init','login'],true) && !$db->one('SELECT id FROM users LIMIT 1');
        if($action==='init') return ['me'=>$me,'setup'=>$setup,'today'=>churchToday(),'rooms'=>ROOMS,'ages'=>AGES,'vapid'=>ebiSetting('VAPID_PUBLIC')];
        if($action==='login'){
            $ip=$_SERVER['REMOTE_ADDR'];
            $db->query('DELETE FROM failures WHERE at_time < now()-INTERVAL 10 MINUTE');
            check($db->one('SELECT count(*) n FROM failures WHERE ip=?',$ip)['n']<12,'Espera 10 minutos antes de volver a intentar.');
            $db->query('INSERT INTO failures(ip) VALUES(?)',$ip);
            if($setup){
                check(ebiSetting('SETUP_CODE') && hash_equals(ebiSetting('SETUP_CODE'),$p['code']??''),'Código de instalación incorrecto.');
                $this->account($p,true);
                $p['password']=$p['cedula'];
            }
            $user=$db->one('SELECT id,pass,version FROM users WHERE cedula=? AND active=1',$p['cedula']);
            check($user && password_verify($p['password'],$user['pass']),'Cédula o contraseña incorrecta.');
            $db->query('DELETE FROM failures WHERE ip=?',$ip);
            session_regenerate_id(true);
            $_SESSION=['uid'=>$user['id'],'version'=>$user['version'],'token'=>bin2hex(random_bytes(24))];
            return;
        }
        check($me,'Sesión caducada. Actualiza la página.');
        $uid=$me['id'];
        $admin=$me['role']==='Administrador';
        $lead=$me['role']!=='Miembro';
        if($action==='checkCedula'){
            check($lead,'Sin acceso al directorio de usuarios.');
            return ['taken'=>$db->cedulaTaken($p['cedula']??'',(int)($p['id']??0))];
        }
        if($action==='thumbnails'){
            $ids=array_unique(array_map('intval',explode(',',$p['ids']??'')));
            return ['images'=>$db->thumbnails($ids,$admin)];
        }
        if($action==='photo'){
            $pic=$db->one('SELECT photo FROM users WHERE id=? AND (active=1 OR ?=1)',(int)$p['id'],(int)$admin);
            check(!empty($pic['photo']));
            return ['image'=>base64_encode($pic['photo'])];
        }
        if($action==='password'){
            check(password_verify($p['current'],$db->one('SELECT pass FROM users WHERE id=?',$uid)['pass']),'Contraseña actual incorrecta.');
            check(strlen($p['password'])>=8 && strlen($p['password'])<=72,'Usa entre 8 y 72 bytes.');
            $db->query('UPDATE users SET pass=?,version=version+1 WHERE id=?',password_hash($p['password'],PASSWORD_DEFAULT),$uid);
            $_SESSION['version']++;
            return;
        }
        if($action==='logout'){
            $db->query('DELETE FROM subscriptions WHERE user_id=? AND endpoint_id=?',$uid,$_SESSION['endpoint']??'');
            session_destroy();
            return;
        }
        if(in_array($action,['pushStatus','unsubscribe','testPush'],true)){
            $id=hash('sha256',$p['endpoint']??'');
            $enabled=(bool)$db->one('SELECT user_id FROM subscriptions WHERE endpoint_id=? AND user_id=?',$id,$uid);
            if($enabled) $_SESSION['endpoint']=$id;
            if($action==='pushStatus') return ['enabled'=>$enabled];
            check($enabled,'Primero activa los avisos en este dispositivo.');
            if($action==='unsubscribe'){
                $db->query('DELETE FROM subscriptions WHERE endpoint_id=? AND user_id=?',$id,$uid);
                unset($_SESSION['endpoint']);
                return;
            }
            $db->query('INSERT IGNORE INTO push_tests(endpoint_id,user_id) VALUES(?,?)',$id,$uid);
            return ['message'=>'Prueba en cola. Revisa las notificaciones de este dispositivo.'];
        }
        if($action==='subscribe'){
            $sub=json_decode($p['sub'],true);
            check(Birthdays::allowed($sub['endpoint']??'') && isset($sub['keys']['auth'],$sub['keys']['p256dh']));
            $_SESSION['endpoint']=hash('sha256',$sub['endpoint']);
            $db->query('REPLACE INTO subscriptions VALUES(?,?,?)',$_SESSION['endpoint'],$uid,$p['sub']);
            return;
        }
        if($action==='profile'){
            $this->account(array_merge($p,['id'=>$uid,'role'=>$me['role'],'cedula'=>$me['cedula'],'active'=>1,'own'=>true]));
            return;
        }
        if(in_array($action,['user','reset'],true)){
            check($lead,'Sin permiso para administrar usuarios.');
            return $db->transaction(fn()=>$this->manageUser($action,$p,$admin,$uid));
        }
        if($action==='filterUsers'){
            check($lead,'Sin acceso al directorio de usuarios.');
            return ['users'=>$db->userDirectory($p)];
        }
        if($action==='childPhoto'){
            $pic=$db->one('SELECT photo FROM children WHERE id=?',(int)$p['id']);
            check(!empty($pic['photo']));
            return ['image'=>base64_encode($pic['photo'])];
        }
        if($action==='child'){
            check($lead || !(int)($p['id']??0),'Solo el líder o administrador puede editar fichas.');
            $db->transaction(fn()=>$this->saveChild($p,(int)($p['id']??0)));
            return ['message'=>'Ficha guardada'];
        }
        if(in_array($action,['template','import'])){
            check($lead);
            return excel($db,$p['type'],$action==='template');
        }
        $date=validDate($day=$p['day']);
        $s=number($p['service'],1,2);
        $room=number($p['room'],1,4);
        if($action==='search'){
            check($lead || ($day===churchToday() && in_array($s,$db->bioServices($uid,$day),true)),'Sin acceso al equipo.');
            $q=field($p['q']??'',201,false);
            $prior=$lead && !empty($p['knownPrior'])?[]:$db->assignments($date->modify('-7 days')->format('Y-m-d'));
            if($q==='') return ['matches'=>$db->suggestions($day,$lead),'prior'=>$prior];
            check(mb_strlen($q)>=2,'Escribe dos caracteres.');
            $like='%'.strtr($q,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
            $cols=$lead?',cedula':'';
            return ['prior'=>$prior,'matches'=>$db->rows("SELECT id,name,photo IS NOT NULL picture $cols FROM users
                WHERE active=1 AND (name LIKE ? ESCAPE '!' OR (?=1 AND cedula LIKE ? ESCAPE '!')) ORDER BY name,id LIMIT 10",$like,(int)$lead,$like)];
        }
        $team=$db->roster($day,$s);
        $mine=[];
        foreach($team as $t) if(!$t['absent'] && ($t['actual']??$t['planned'])===$uid) $mine[]=$t['room'];
        $today=churchToday();
        // El calendario de consulta no concede permisos para otros domingos.
        $bioServices=$lead?[1,2]:$db->bioServices($uid,$today);
        $bio=$lead || ($day===$today && in_array($s,$bioServices,true));
        if($action==='bioAccess') return compact('bio');
        $teacher=$lead || in_array($room,$mine,true);
        if(in_array($action,['export','totals'],true)){
            require_once __DIR__.'/Reports.php';
            $module=$action==='totals'?'Resumen':($p['page']??'');
            check($lead || $module==='Niños' || ($module==='Bioseguridad' && $bio)
                || ($module==='Asistencia' && $teacher),'Sin acceso al informe solicitado.');
            $report=new Reports($db,$module,$p,$lead,$uid);
            $sheets=$db->transaction(fn()=>$report->build($action==='totals'));
            if($action==='totals')return ['totals'=>$sheets['Totales']];
            $report->download($sheets);
        }
        if($action==='state'){
            $start=$lead?$date->format('Y-01-01'):$day;
            $end=$lead?$date->format('Y-12-31'):$day;
            $lessons=$db->rows('SELECT l.day,l.title,l.topic,l.series,l.notes,l.devotional_id,COALESCE(u.name,l.devotional) devotional FROM lessons l LEFT JOIN users u ON u.id=l.devotional_id WHERE l.day BETWEEN ? AND ? ORDER BY l.day',$start,$end);
            $calendar=$lead?$db->rows('SELECT day,service,count(*) n,sum(planned=?) mine FROM shifts WHERE day BETWEEN ? AND ? GROUP BY day,service',$uid,$start,$end):[];
            $previous=$lead?$db->assignments($date->modify('-7 days')->format('Y-m-d')):[];
            $directory=($p['page']??'')==='Niños'?$db->directory():[];
            $users=$lead && ($p['page']??'')==='Usuarios'?
                $db->userDirectory($p):[];
            if($lead) foreach($team as $i=>$item) $team[$i]['cedula']=$item['identifier'];
            foreach($team as $i=>$item) unset($team[$i]['identifier']);
            if(!$bio) $team=[];
            $kids=($bio||$teacher)?$db->children($day,$s,$room):[];
            $summary=$db->summary($day);
            $unique=$db->one('SELECT count(distinct child) n FROM visits WHERE day=? AND present=1',$day)['n'];
            $money=$bio?$db->rows('SELECT service,room,amount FROM offerings WHERE day=? AND (service=? OR ?=1)',$day,$s,(int)$lead):[];
            $birthdays=Birthdays::today($db,churchToday());
            return compact('bioServices','directory','birthdays','team','mine','bio','teacher','lessons','calendar','previous','users','kids','summary','unique','money');
        }
        if(isset(Plan::HEADERS[$action])){
            check($lead);
            if($action==='shift' && isset($p['members'])){
                $members=json_decode($p['members'],true);
                check(is_array($members));
                $area=number($p['aula']??-1,0,4);
                $message=$db->transaction(fn()=>(new Plan($db))->addTeam($day,$s,$area,$members));
                return compact('message');
            }
            $row=array_map(fn($key)=>$p[$key]??'',Plan::HEADERS[$action]);
            $row[0]=$day;
            $msg=$db->transaction(fn()=>(new Plan($db))->save($action,$row,true));
            return ['message'=>$msg?:'Planificación guardada'];
        }
        if($action==='remove'){
            check($lead && $db->query('DELETE FROM shifts WHERE id=? AND day=? AND service=? AND actual IS NULL AND absent=0',$p['id'],$day,$s)->rowCount(),'Restablece primero el control de llegada.');
            return;
        }
        check($day<=churchToday(),'El registro se habilita el domingo correspondiente.');
        if($action==='arrival'){
            check($bio);
            $t=array_column($team,null,'id')[$p['id']]??null;
            check($t && in_array($p['status'],['pending','normal','absent','cover']));
            $actual=match($p['status']){
                'normal'=>$t['planned'],'cover'=>number($p['actual'],1,PHP_INT_MAX),default=>null
            };
            if($actual) check(preg_match('/^([01]\d|2[0-3]):[0-5]\d$/D',$p['arrival']) && $db->one('SELECT id FROM users WHERE id=? AND active=1',$actual),'Revisa la persona y la hora.');
            $db->query('UPDATE shifts SET actual=?,arrival=?,absent=? WHERE id=? AND planned=?',$actual,$actual?$p['arrival']:null,(int)($p['status']==='absent'),$t['id'],$t['planned']);
            return;
        }
        if($action==='money'){
            check($bio);
            $amount=str_replace(',','.',$p['amount']);
            check(preg_match('/^\d{1,7}(\.\d{1,2})?$/D',$amount),'Ingresa un valor positivo con hasta dos decimales.');
            $db->query('REPLACE INTO offerings VALUES(?,?,?,?,?)',$day,$s,$room,$amount,$uid);
            return;
        }
        check(($action==='entry' && $bio) || ($action==='present' && $teacher),'Sin acceso a esta aula.');
        $db->transaction(function()use($db,$p,$action,$day,$s,$room,$date){
            $id=(int)($p['id']??0);
            if(!$id){
                $id=$this->saveChild($p);
            }
            $kid=$db->one('SELECT timestampdiff(YEAR,birth,?) age FROM children WHERE id=? FOR UPDATE',$day,$id);
            check($kid && in_array($kid['age'],range(...AGES[$room])),'La edad no corresponde al aula seleccionada.');
            $on=number($p['on'],0,1);
            if($action==='entry' && !$on){
                check($db->query('DELETE FROM visits WHERE child=? AND day=? AND service=? AND present=0',$id,$day,$s)->rowCount(),'Desmarca la asistencia primero.');
            }elseif($action==='entry'){
                $db->query('INSERT INTO visits VALUES(?,?,?,?,0) ON DUPLICATE KEY UPDATE room=?',$id,$day,$s,$room,$room);
            }else{
                $db->query('INSERT INTO visits VALUES(?,?,?,?,?) ON DUPLICATE KEY UPDATE present=?',$id,$day,$s,$room,$on,$on);
            }
        });
    }
}
