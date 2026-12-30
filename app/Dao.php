<?php
require_once __DIR__.'/Config.php';
final class Dao {
    private PDO $db;

    function __construct(){
        $this->db=ebiConnection();
    }
    function query($sql,...$params){
        $stmt=$this->db->prepare($sql);
        $stmt->execute($params);
        return $stmt;
    }
    function rows($sql,...$params){ return $this->query($sql,...$params)->fetchAll(); }
    function one($sql,...$params){ return $this->query($sql,...$params)->fetch() ?: null; }
    function transaction(callable $work){
        $this->db->beginTransaction();
        try {
            $result=$work();
            $this->db->commit();
            return $result;
        } catch(Throwable $e){
            $this->db->rollBack();
            throw $e;
        }
    }
    function cedulaTaken(string $cedula,int $except):bool {
        check(preg_match('/^[0-9]{10}$/D',$cedula),'La cédula debe tener 10 dígitos.');
        return (bool)$this->one('SELECT id FROM users WHERE cedula=? AND id<>?',$cedula,$except);
    }
    function thumbnails(array $ids,bool $admin):array {
        check(count($ids)>0 && count($ids)<=12);
        $marks=implode(',',array_fill(0,count($ids),'?'));
        $rows=$this->rows("SELECT id,photo FROM users WHERE id IN ($marks) AND photo IS NOT NULL".
            ($admin?'':' AND active=1'),...$ids);
        $images=[];
        foreach($rows as $row){
            $image=@imagecreatefromstring($row['photo']);
            if(!$image)continue;
            $thumb=imagescale($image,128,128);
            if(!$thumb)continue;
            ob_start();
            if(function_exists('imagejpeg')){
                $type='jpeg';
                imagejpeg($thumb,null,80);
            }else{
                $type='png';
                imagetruecolortopalette($thumb,true,192);
                imagepng($thumb);
            }
            $images[$row['id']]="data:image/$type;base64,".base64_encode(ob_get_clean());
        }
        return $images;
    }
    function userDirectory($p){
        $q=field($p['filter']??'',201,false);
        $role=$p['filterRole']??'';
        check(in_array($role,['','Administrador','Líder','Miembro'],true),'Rol inválido.');
        $sql='SELECT id,name,first_name,last_name,birth,phone,photo IS NOT NULL picture,role,cedula,active FROM users WHERE 1=1';
        $args=[];
        if($role!==''){
            $sql.=' AND role=?';
            $args[]=$role;
        }
        foreach(preg_split('/\s+/u',$q,-1,PREG_SPLIT_NO_EMPTY) as $word){
            $sql.=" AND CONCAT_WS(' ',name,cedula,role) COLLATE utf8mb4_unicode_ci LIKE ? ESCAPE '!'";
            $args[]='%'.strtr($word,['!'=>'!!','%'=>'!%','_'=>'!_']).'%';
        }
        return $this->rows($sql.' ORDER BY name,id',...$args);
    }
    function directory(){
        return $this->rows('SELECT id,name,birth,photo IS NOT NULL picture,
            TIMESTAMPDIFF(YEAR,birth,?) age FROM children ORDER BY name,birth',churchToday());
    }
    function saveChild($name,$birth,$photo,$id=0){
        if($id){
            $this->query('UPDATE children SET name=?,birth=?,photo=COALESCE(?,photo) WHERE id=?',$name,$birth,$photo,$id);
            return $id;
        }
        $this->query('INSERT INTO children(name,birth,photo) VALUES(?,?,?)',$name,$birth,$photo);
        return (int)$this->db->lastInsertId();
    }
    function assignments($day){
        return $this->rows('SELECT room,COALESCE(actual,planned) person FROM shifts WHERE day=? AND absent=0
            UNION ALL SELECT -1,devotional_id FROM lessons WHERE day=? AND devotional_id IS NOT NULL',$day,$day);
    }
    function suggestions($day,$lead){
        // Cuenta ambos servicios, los reemplazos efectivos y el devocional.
        $cols=$lead?',u.cedula':'';
        return $this->rows("WITH history AS (
            SELECT day, COALESCE(actual,planned) person FROM shifts
             WHERE absent=0 AND day BETWEEN DATE_SUB(?,INTERVAL 56 DAY) AND ?
            UNION ALL
            SELECT day, devotional_id FROM lessons
             WHERE devotional_id IS NOT NULL AND day BETWEEN DATE_SUB(?,INTERVAL 56 DAY) AND ?
        )
        SELECT u.id,u.name,u.photo IS NOT NULL picture $cols FROM users u
        LEFT JOIN (SELECT person,COUNT(*) turns,MAX(day) recent FROM history GROUP BY person) h ON h.person=u.id
        WHERE u.active=1 AND (h.recent IS NULL OR h.recent<DATE_SUB(?,INTERVAL 7 DAY))
        ORDER BY COALESCE(h.turns,0), h.recent, CRC32(CONCAT(?,':',u.id)) LIMIT 6",
        $day,$day,$day,$day,$day,$day);
    }
    function bioServices($uid,$today){
        return array_column($this->rows('SELECT DISTINCT service FROM shifts
            WHERE day=? AND room=0 AND absent=0 AND COALESCE(actual,planned)=?
            ORDER BY service',$today,$uid),'service');
    }
    function roster($day,$service){
        return $this->rows('SELECT s.*,p.name,p.cedula identifier,p.photo IS NOT NULL picture, a.name replacement FROM shifts s JOIN users p ON planned=p.id LEFT JOIN users a ON actual=a.id WHERE day=? AND service=? ORDER BY room,slot',$day,$service);
    }
    function children($day,$service,$room){
        return $this->rows('SELECT c.id,c.name,timestampdiff(YEAR,birth,?) age,v.present,
            (SELECT min(day) FROM visits WHERE child=c.id AND present=1) first_day
            FROM children c LEFT JOIN visits v ON v.child=c.id AND day=? AND service=?
            HAVING age BETWEEN ? AND ? ORDER BY c.name',$day,$day,$service,...AGES[$room]);
    }
    function summary($day){
        return $this->rows('SELECT service,room,count(*) total,sum(first_day=day AND first_service=service) fresh
            FROM visits JOIN (SELECT child,min(day) first_day FROM visits WHERE present=1 GROUP BY child) f USING(child)
            JOIN (SELECT child,min(service) first_service FROM visits WHERE day=? AND present=1 GROUP BY child) s USING(child)
            WHERE day=? AND present=1 GROUP BY service,room',$day,$day);
    }
}
