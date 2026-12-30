<?php
require __DIR__.'/../app/Dao.php';
require __DIR__.'/../app/Clock.php';
session_name('EBISOFT');
$path=rtrim(dirname($_SERVER['SCRIPT_NAME']),'/').'/';
session_set_cookie_params(['path'=>$path,'httponly'=>true,'samesite'=>'Strict','secure'=>isset($_SERVER['HTTPS'])]);
session_start(['read_and_close'=>true]);
if(empty($_SESSION['uid'])) { http_response_code(204); exit; }
header('Content-Type: text/event-stream');
header('Cache-Control: no-store');
header('X-Accel-Buffering: no');
while(ob_get_level()) ob_end_clean();
$db=new Dao();
date_default_timezone_set('America/Guayaquil');
$last=null;
$today=$_GET['today']??'';
echo "retry: 1500\n\n";
for($i=0;$i<24 && !connection_aborted();$i++){
    $state=$db->one('SELECT revision FROM changes_feed JOIN users u ON u.id=? AND u.version=? AND u.active=1',$_SESSION['uid'],$_SESSION['version']);
    if(!$state){
        echo "event: expired\ndata: 1\n\n";
        flush();
        break;
    }
    if($today!==churchToday()){
        echo "event: midnight\ndata: ".churchToday()."\n\n";
        flush();
        break;
    }
    $rev=$state['revision'];
    echo $last===$rev ? ": keepalive\n\n" : "data: $rev\n\n";
    $last=$rev;
    flush();
    sleep(1);
}
