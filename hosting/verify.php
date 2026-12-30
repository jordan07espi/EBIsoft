<?php
$zip=new ZipArchive();
if($zip->open('/tmp/package.zip')!==true)exit(1);
$root='/var/www/html/public';
if(!$zip->extractTo($root))exit(2);
$zip->close();
chdir($root.'/sistema_ebisoft');
$file='Config/conexion.php';
$cfg=file_get_contents($file);
$cfg=str_replace("'localhost'","'db'",$cfg);
$cfg=preg_replace("/password = '[^']*'/","password = 'test-only'",$cfg);
$cfg=preg_replace("/'SETUP_CODE'=>'[^']*'/","'SETUP_CODE'=>'test-local'",$cfg);
file_put_contents($file,$cfg);
copy('/tmp/clock.php','app/Clock.php');
