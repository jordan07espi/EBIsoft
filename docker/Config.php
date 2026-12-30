<?php
const EBI_LOCAL=true;
// Entorno local Docker. El paquete del host usa Config/conexion.php.
function ebiConnection():PDO {
    return new PDO('mysql:host=db;dbname=ebi;charset=utf8mb4','ebi',getenv('DB_PASSWORD'),[
        PDO::ATTR_EMULATE_PREPARES=>false, PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC
    ]);
}
function ebiSetting(string $key):string {return (string)getenv($key);}
