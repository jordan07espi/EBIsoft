# EBIsoft · Instalación en el hosting

## Preparación

- El ZIP contiene la carpeta sistema_ebisoft y los datos de conexión solicitados en Config/conexion.php. Guárdalo como archivo privado.
- Usa PHP 8.3 de 64 bits para el sitio y la tarea cron. Extensiones necesarias incluyen PDO MySQL, mbstring, GD con PNG, ZIP, XML, DOM, SimpleXML, XMLReader, XMLWriter, Fileinfo, OpenSSL y cURL. BCMath o GMP son opcionales para acelerar las notificaciones.
- El paquete se probó con Apache y MySQL 8.4. Selecciona MySQL 8 o equivalente con soporte para consultas WITH. La base ejecuttr_sistema_ebisoft debe existir y estar vacía al instalar por primera vez. Asigna al usuario indicado en Config/conexion.php permisos para crear tablas, claves foráneas, consultar, insertar, actualizar y eliminar filas.
- Usa HTTPS. En Apache o LiteSpeed permite las reglas de .htaccess. Si utilizas otro servidor, bloquea el acceso web a las carpetas Config, app, vendor y worker, y al archivo cron.php.

## Publicación

1. Extrae sistema_ebisoft.zip dentro de public_html. El resultado debe ser public_html/sistema_ebisoft/index.php. No anides dos carpetas con el mismo nombre. Elimina cualquier copia del ZIP del directorio público inmediatamente después de la extracción.
2. Abre https://TU-DOMINIO/sistema_ebisoft/ directamente en el dominio definitivo. Al abrir por primera vez se crean las tablas y se registra la dirección para los avisos. No necesitas importar SQL, editar rutas, ejecutar Composer ni subir un archivo .env.
3. Registra al administrador usando el código SETUP_CODE de Config/conexion.php. La contraseña inicial es la cédula. Cámbiala en Perfil al entrar. La instalación comienza sin datos locales. Los usuarios que ya tenían instalada la app local deben entrar al nuevo dominio y volver a habilitar los avisos.
4. Comprueba que /sistema_ebisoft/Config/conexion.php y /sistema_ebisoft/vendor/autoload.php den 403 o 404. Si usas una aplicación en la raíz del dominio con reglas de reescritura, excluye la carpeta sistema_ebisoft de esas reglas en caso de que intercepte la ruta.
5. En cPanel abre Tareas cron. Programa cada minuto, con * en los cinco campos. Si la carpeta de la cuenta es /home/ejecuttr y php corresponde a PHP 8.3, el comando es

    php /home/ejecuttr/public_html/sistema_ebisoft/cron.php

Confirma con el panel la ruta absoluta y el ejecutable de PHP. La tarea se ejecuta por consola. Mantiene los recordatorios de turnos, cumpleaños y avisos de prueba. Sin esa tarea no se envían notificaciones en segundo plano. Para probar, entra a Perfil desde el teléfono, activa las notificaciones y usa Enviar prueba. Espera al siguiente minuto.

El servidor debe admitir conexiones HTTPS salientes y respuestas SSE sin almacenamiento intermedio. Si el flujo en tiempo real se interrumpe, consulta al proveedor por los límites de procesos PHP simultáneos y el almacenamiento intermedio de events.php.

## Mantenimiento

La conexión, el código de instalación y las claves VAPID están en Config/conexion.php. Conserva las claves VAPID y respalda la base antes de cualquier actualización. No publiques el ZIP ni guardes copias de configuración o respaldos dentro de public_html. El instalador está destinado a una base nueva y no migra datos de otros sistemas.
