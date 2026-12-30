<?php
// La PWA usa tamaños exactos sin cambiar los originales del menú.
$size=(int)($_GET['size']??0);
if(!in_array($size,[180,192,512],true)){http_response_code(404);exit;}
$src=imagecreatefrompng(__DIR__.'/icon512.png');
$out=imagecreatetruecolor($size,$size);
imagefill($out,0,0,imagecolorallocate($out,36,51,99));
imagecopyresampled($out,$src,0,0,0,0,$size,$size,imagesx($src),imagesy($src));
header('Content-Type: image/png');
header('Cache-Control: public, max-age=86400');
imagepng($out);
