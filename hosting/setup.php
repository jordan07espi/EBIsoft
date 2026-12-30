<?php
if(!defined('EBISOFT_APP')){http_response_code(404);exit;}
function ensureSchema(Dao $db):void {
    $tables=$db->query('SHOW TABLES')->fetchAll(PDO::FETCH_COLUMN);
    if(!in_array('ebi_install',$tables,true)){
        check(!$tables,'La base ya tiene tablas de otra instalación. Revisa la conexión antes de continuar.');
        $db->query("CREATE TABLE IF NOT EXISTS ebi_install (id INT PRIMARY KEY, origin VARCHAR(255) NOT NULL)");
    }
    if($db->one('SELECT id FROM ebi_install WHERE id=1'))return;
    foreach(require __DIR__.'/schema.php' as $sql) $db->query($sql);
    $domain=$_SERVER['SERVER_NAME']??'';
    check(filter_var($domain,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME),'Revisa el dominio del servidor.');
    $db->query('INSERT IGNORE INTO ebi_install(id,origin) VALUES(1,?)','https://'.$domain.'/sistema_ebisoft/');
}
