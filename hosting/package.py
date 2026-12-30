"""Construye el ZIP del host sin copiar la configuración de Docker ni los datos locales."""
from pathlib import Path
from zipfile import ZipFile, ZIP_DEFLATED
import re
root=Path(__file__).resolve().parents[1]
folder="sistema_ebisoft/"
def read(path):
    return (root/path).read_text(encoding="utf-8")
def schema():
    # Instalación limpia. Solo CREATE e INSERT, nunca DROP ni migraciones sobre datos existentes.
    sql=read("database/01.sql")
    sql=sql.replace("name VARCHAR(100) NOT NULL, cedula", """name VARCHAR(201) NOT NULL,
        first_name VARCHAR(100) NOT NULL DEFAULT '',last_name VARCHAR(100) NOT NULL DEFAULT '',
        phone VARCHAR(24) NOT NULL DEFAULT '',photo MEDIUMBLOB,birth DATE,cedula""")
    sql=sql.replace('devotional VARCHAR(100), notes VARCHAR(500)',"""devotional VARCHAR(201), notes VARCHAR(500), devotional_id INT,
        FOREIGN KEY(devotional_id) REFERENCES users(id)""")
    sql=sql.replace("birth DATE NOT NULL,","birth DATE NOT NULL,photo MEDIUMBLOB,")
    sql+="\nCREATE TABLE changes_feed (id TINYINT PRIMARY KEY, revision BIGINT NOT NULL);\nINSERT IGNORE INTO changes_feed VALUES(1,1);\n"
    sql+=read('database/04.sql').split(';',1)[1]+read('database/07.sql')
    sql=sql.replace("CREATE TABLE ","CREATE TABLE IF NOT EXISTS ").replace(");",") ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;")
    sql=sql.replace("VALUES(1,1) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;","VALUES(1,1);")
    return "<?php\nif(!defined('EBISOFT_APP')){http_response_code(404);exit;}\nreturn [\n"+",\n".join('"'+s.strip()+'"' for s in sql.split(';') if s.strip())+"\n];\n"
with ZipFile(root/'sistema_ebisoft.zip','w',ZIP_DEFLATED,compresslevel=6) as z:
    def put(path,text):
        z.writestr(folder+path,text.encode("utf-8"))
    for p in (root/'public').iterdir():
        if not p.is_file() or p.suffix not in ['.js','.css','.webmanifest','.svg','.png','.php']:continue
        if p.suffix!='.php':
            z.write(p,folder+p.name)
            continue
        source=read(p).replace("__DIR__.'/../app/","__DIR__.'/app/")
        if p.name=='api.php':
            source=source.replace('    $db=new Dao();',"""    $db=new Dao();
    if($action==='init'){
        require __DIR__.'/Config/setup.php';
        ensureSchema($db);
    }""")
            source=source.replace("} catch(Throwable $e){","""} catch(Throwable $e){
    if($e instanceof PDOException && ($action??'')==='init'){
        error_log('EBIsoft SQL '.$e->getCode());
        $e=new DomainException('Revisa Config/conexion.php y los permisos de la base de datos.');
    }""")
        put(p.name,source)
    put('.htaccess','DirectoryIndex index.php\n')
    for path in ['Config','app','worker','vendor']:
        put(path+'/.htaccess','Require all denied\n')
    for p in (root/'app').glob('*.php'):
        if p.name!='Config.php':put('app/'+p.name,read(p))
    put('app/Config.php',"""<?php
define('EBISOFT_APP',true);
require_once dirname(__DIR__).'/Config/conexion.php';
""")
    put('Config/conexion.php',read('Config/conexion.php'))
    put('Config/setup.php',read('hosting/setup.php'))
    put('Config/schema.php',schema())
    put('cron.php',read('hosting/cron.php'))
    worker=read('worker/birthdays.php').split("if(realpath($_SERVER")[0]
    put('worker/birthdays.php',worker.replace("<?php","<?php\nif(PHP_SAPI!=='cli'){http_response_code(404);exit;}").replace("__DIR__.'/app/","dirname(__DIR__).'/app/"))
    for path in ['vendor','worker/vendor']:
        for p in (root/path).rglob('*'):
            if p.is_file():z.write(p,folder+p.relative_to(root).as_posix())
    assert len(z.namelist())==len(set(z.namelist()))
    print('Archivos:',len(z.namelist()))
