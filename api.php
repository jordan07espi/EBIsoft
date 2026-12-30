<?php
require __DIR__.'/app/Plan.php';
require __DIR__.'/app/Birthdays.php';
require __DIR__.'/app/Dao.php';
require __DIR__.'/app/Clock.php';
require __DIR__.'/app/Controller.php';
require __DIR__.'/app/Excel.php';
date_default_timezone_set('America/Guayaquil');
ini_set('display_errors','0');
ini_set('session.use_strict_mode','1');
session_name('EBISOFT');
$path=rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/';
session_set_cookie_params(['path'=>$path,'httponly'=>true,'samesite'=>'Strict','secure'=>isset($_SERVER['HTTPS'])]);
session_start();
header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
try {
    $_SESSION['token']??=bin2hex(random_bytes(24));
    check($_SERVER['REQUEST_METHOD']==='POST');
    $action=$_GET['a']??'';
    if($action!=='init') check(hash_equals($_SESSION['token'],$_POST['token']??''),'Actualiza la página.');
    // Las consultas independientes no deben esperar a las fotos u otras lecturas.
    if(in_array($action,['filterUsers','checkCedula','photo','childPhoto','thumbnails','search','state','totals','export','bioAccess'],true))session_write_close();
    $db=new Dao();
    if($action==='init' && !defined('EBI_LOCAL')){
        require __DIR__.'/Config/setup.php';
        ensureSchema($db);
    }
    if($action==='state') $revision=$db->one('SELECT revision FROM changes_feed')['revision'];
    $result=(new Controller($db))->run($action,$_POST);
    if(isset($revision)) $result['revision']=$revision;
    if(in_array($action,['profile','user','child','reset','import','lesson','shift','remove','arrival','money','entry','present','password'])){
        $db->query('UPDATE changes_feed SET revision=revision+1 WHERE id=1');
    }
    echo json_encode(($result??[])+['token'=>$_SESSION['token']??'','serverTime'=>time()],JSON_THROW_ON_ERROR);
} catch(Throwable $e){
    if($e instanceof PDOException && ($action??'')==='init'){
        error_log('EBIsoft SQL '.$e->getCode());
        $e=new DomainException('Revisa Config/conexion.php y los permisos de la base de datos.');
    }
    if($e instanceof PDOException && ($e->errorInfo[1]??0)===1062 && ($action??'')==='user'){
        $e=new DomainException('Esta cédula ya está registrada.');
    }
    http_response_code(400);
    if(!$e instanceof DomainException) error_log(get_class($e).' '.$e->getCode().' '.$e->getFile().':'.$e->getLine());
    echo json_encode(['error'=>$e instanceof DomainException?$e->getMessage():
        ($e->getCode()==='23000'?'Ya existe este registro o la persona tiene otro puesto en el servicio.':'No se pudo completar la operación. Revisa los datos.')]);
}
