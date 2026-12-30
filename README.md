# EBIsoft · Escuela Bíblica Infantil

Aplicación local para la EBI de Rey de Vida. El sitio usa PHP 8.3, MySQL 8.4, PDO, JavaScript con Fetch, Tailwind CSS local y PhpSpreadsheet. La vista se monta en public/index.php y public/app.js. El controlador en app/Controller.php recibe las operaciones AJAX de public/api.php. El modelo de planificación está en app/Plan.php y el acceso a datos en app/Dao.php.

## Puesta en marcha

En esta computadora ya hay un archivo privado .env. Conserva sus valores y no lo publiques. Abre Docker Desktop y ejecuta en la carpeta del proyecto

```powershell
docker compose up -d --build
Get-Content .env | Select-String '^SETUP_CODE='
```

Abre [EBIsoft](http://localhost:8097/). En el primer ingreso usa el código de instalación y registra al administrador con su nombre, apellidos y cédula de diez dígitos. El código solo sirve mientras la tabla de usuarios esté vacía. Las cuentas nuevas usan la cédula como usuario y contraseña inicial. Cambia la contraseña desde Perfil → Cambiar clave al ingresar. Para detener la aplicación usa `docker compose stop`. Los datos se guardan en el volumen de MySQL. Evita eliminar el volumen.

En una instalación nueva, crea .env antes de levantar los contenedores. Usa dos valores aleatorios distintos para DB_PASSWORD y SETUP_CODE. Con Node instalado ejecuta `node worker/keys.cjs` una vez para agregar las claves VAPID. La inicialización en database/ se ejecuta al crear la base vacía. Si se mueve una base existente, conserva su contraseña y respalda los datos antes de cambiar la versión.

## Permisos del miembro

El menú habitual ofrece Inicio, Asistencia, Niños y Perfil. Bioseguridad aparece únicamente durante el domingo en que el miembro tenga un puesto efectivo en esa área. Se toma la hora de Guayaquil, desde las 00:00 hasta el cambio de día. El servidor comprueba la fecha y el servicio en cada operación. Cambiar de fecha en Inicio no cambia el permiso. Si hay un único servicio asignado, el módulo abre directamente ese horario. Si hay dos, se mantiene la selección automática y manual.

Las modificaciones de turnos y reemplazos se reflejan mediante SSE. Al perder el acceso, se cierra el formulario de Bioseguridad. El administrador y el líder siempre tienen el módulo disponible. La asistencia del miembro sigue vinculada a sus aulas.

## Jornada del domingo

1. En **Usuarios**, el administrador puede crear líderes y miembros. El líder puede consultar las secciones del sistema y gestionar solo cuentas de miembros. Restablecer clave devuelve la contraseña a la cédula, invalida las sesiones y elimina las suscripciones anteriores. Desactivar bloquea el acceso sin borrar el historial. Los nombres y apellidos se guardan en mayúsculas. El teléfono y la foto son opcionales. El líder comparte los permisos de planificación y control, sin administrar cuentas.
2. En **Enseñanzas**, selecciona el domingo o usa las flechas. Cada domingo tiene una clase común, temática, tema general del mes, responsable del devocional y notas. El tema mensual es opcional y agrupa las clases, por ejemplo «DESCUBRO A DIOS Y CONFÍO EN ÉL». El responsable de las 08:20 se elige entre todas las cuentas activas y puede quedar pendiente. El calendario de planificación habilita solo domingos y la enseñanza se comparte entre ambos horarios. La vista anual cambia con el año seleccionado.
3. En **Turnos**, selecciona el servicio de 09:00 a 10:30 o de 11:00 a 12:30. Busca un integrante escribiendo al menos dos caracteres del nombre o la cédula y selecciona una coincidencia. El puesto 1 de cada aula identifica al responsable. Hay hasta veinte puestos por grupo. Si alguien repite aula respecto al domingo anterior en cualquiera de los servicios, se muestra una advertencia. Una persona solo ocupa un puesto planificado por servicio. Para intercambiar dos puestos ocupados, quita primero una asignación.
4. En **Bioseguridad**, el domingo actual se selecciona el primer servicio antes de las 10:45 y el segundo a partir de esa hora, según la hora del servidor en Guayaquil. Se puede elegir otro servicio manualmente o volver al modo automático. Cambiar de fecha reinicia esa selección. El sistema espera a que se cierren los formularios antes de cambiar de horario. En cada servicio, el miembro asignado registra la hora de cada persona, el reemplazo o la falta de cobertura. Si se equivoca, puede editar o restablecer a pendiente. Al registrar un reemplazo, el acceso pasa a la persona que cubre. El equipo de Bioseguridad registra el ingreso de niños y las ofrendas en USD por aula y servicio. Una ofrenda de cero se distingue de una pendiente.
5. En **Asistencia**, el maestro ve su aula con los ingresos al principio. Puede marcar presentes, corregir marcas y registrar directamente a un niño nuevo. El aula depende de la edad cumplida ese domingo. El registro diario está disponible para domingos pasados y el actual según la hora de Guayaquil. Las sesiones reciben cambios por SSE. Si hay un formulario abierto se espera a que se cierre para conservar lo escrito.
6. **Resumen** cuenta las presencias confirmadas. La primera visita se calcula por la fecha y el servicio más antiguos con asistencia confirmada en el sistema. Si se comienza a usar a mitad de año, conviene registrar la asistencia histórica para distinguir a los niños que ya asistían. Se cuentan personas únicas y también asistencias por servicio.

Los nombres de aula y rangos de edad están en app/Plan.php. Las aulas 1, 2, 3 y 4 corresponden a 2–4, 5–6, 7–8 y 9–11 años. Se usa nombre completo y nacimiento para evitar duplicados.

## Sugerencias de rotación

Los buscadores de turnos, devocional y reemplazos sugieren hasta seis integrantes sin asignación ese domingo ni participación el domingo anterior. Se consideran ambos servicios, Bioseguridad y el devocional. Los reemplazos cuentan en lugar de la persona ausente. Si todavía no hay control de llegada se usa la planificación. Tienen prioridad quienes tengan menos participaciones en las ocho semanas anteriores y luego quienes lleven más tiempo sin servir.

Para elegir otra persona escribe al menos dos caracteres. La advertencia de rotación permite guardar igualmente. Cambia el domingo de la clase para recalcular sus sugerencias.

## Fichas de niños

Los miembros pueden consultar y registrar fichas desde Niños. Los administradores y líderes también pueden editarlas. Esta operación no crea usuarios ni marca asistencia. Las tarjetas muestran la edad cumplida en la fecha actual de Guayaquil y el aula correspondiente. Las listas de asistencia calculan la edad en el domingo seleccionado. Las fichas existentes sin foto se conservan hasta que se completen.

Para registrar un niño en Niños, Bioseguridad o Asistencia se requieren nombres y apellidos, fecha de nacimiento y foto. Desde Bioseguridad se registra también el ingreso y desde Asistencia se confirma la presencia. Los miembros mantienen los permisos de su turno. El directorio y sus fotos requieren una cuenta activa. El navegador centra y recorta la foto a un cuadrado antes de enviarla. Los archivos se guardan en la base de datos y se sirven mediante solicitudes autenticadas, sin direcciones públicas ni caché de la PWA.

## Importar Excel

En Enseñanzas o Turnos pulsa Excel y descarga la plantilla correspondiente. Conserva la primera fila, usa una sola hoja, sin fórmulas y con un máximo de 1000 filas de datos y 2 MB. La fecha se escribe como AAAA-MM-DD. Conserva las cédulas como texto para no perder ceros. En la columna serie escribe el tema general del mes. En devocional usa la cédula del responsable, su nombre completo si es único o una celda vacía si queda pendiente. Los textos de clase se guardan en mayúsculas.

| domingo | titulo | tematica | serie | devocional | notas |
|---|---|---|---|---|---|
| 2027-01-03 | Descubro al Dios de mi vida | Dios, desde el principio y hasta el fin | Descubro a Dios y confío en Él | | Bienvenida |

| domingo | servicio | aula | puesto | cedula |
|---|---|---|---|---|
| 2027-01-03 | 1 | 0 | 1 | 0123456789 |

Usa una cédula activa del equipo. El aula 0 es Bioseguridad. El servicio es 1 o 2. Puedes incluir varios meses. Los registros se actualizan por domingo para clases o por domingo, servicio, aula y puesto para turnos. Se conservan las filas que no figuran en la hoja. Ante un error se revierte el lote completo. Para cambiar un puesto con llegada registrada, restablece el control primero.

## PWA y despliegue

La instalación local escucha solo en la propia computadora. Para usar teléfonos se necesita hospedar la aplicación en un dominio con HTTPS accesible a los miembros, con la base de datos en una red privada. Usa public como raíz web. Antes de ingresar datos reales configura copias de seguridad, prueba su restauración y define quién puede acceder a los registros de menores y por cuánto tiempo se conservarán.

El manifiesto y el service worker permiten instalar la aplicación. Se almacena la interfaz estática. Las consultas y escrituras requieren conexión. No se almacenan respuestas de la API en la caché del service worker.

### Instalación y avisos en el teléfono

1. Despliega la aplicación con un dominio HTTPS y certificado válido. Mantén activos la web, MySQL y el servicio birthdays. No expongas MySQL a Internet. Si usas un proxy, conserva el dominio, evita el almacenamiento intermedio de events.php y configura Apache para reconocer HTTPS desde ese proxy de confianza.
2. En el servidor usa las mismas claves VAPID del entorno de destino y define VAPID_SUBJECT con la URL HTTPS de la organización o un correo de contacto real precedido por mailto:. Para una base existente aplica database/07.sql una sola vez. Inicia el proyecto con `docker compose up -d --build`. Comprueba el emisor con `docker compose logs --tail 20 birthdays`.
3. En Android abre la dirección HTTPS en Chrome y elige Perfil → Instalar. En iOS 16.4 o posterior, abre Safari → Compartir → Agregar a pantalla de inicio. Abre EBIsoft desde su icono y entra a Perfil.
4. Pulsa Activar notificaciones y permite los avisos del sistema. Usa Enviar prueba, deja la aplicación en segundo plano y comprueba que aparece el aviso. El emisor revisa la cola de prueba cada diez segundos. Si no llega, revisa permisos del dispositivo, conexión del servidor, registros del servicio y configuración VAPID. Repite para cada dispositivo.
5. Los recordatorios de Aula y Bioseguridad se envían los jueves y sábados desde las 08:00 de Guayaquil, con el área, la fecha y el horario del turno del domingo. Se consulta el plan vigente en cada ejecución y se evita repetir un aviso aceptado en el mismo día por dispositivo y turno. Si un turno se carga o cambia después del último día de avisos no se genera un recordatorio adicional. Los usuarios inactivos y las ausencias sin cobertura se excluyen.

### Perfil y cumpleaños

En Perfil puedes actualizar tu foto, nombres, apellidos, teléfono y fecha de nacimiento, cambiar la clave y activar avisos para este dispositivo. Las cuentas existentes comienzan sin fecha. El administrador también puede completarla en Usuarios. En el inicio se muestran los cumpleaños del día, según la hora de Ecuador continental, aunque se haya elegido otro domingo. Solo se incluyen los usuarios activos.

Al abrir la aplicación aparece una felicitación con confeti para los cumpleaños del día, una vez por cuenta y dispositivo, con una versión sin movimiento según las preferencias del sistema. El servicio birthdays se ejecuta mientras Docker está activo. Cada cinco minutos desde las 08:00 hasta la medianoche busca cumpleaños y envía una felicitación al usuario y un aviso a los demás dispositivos suscritos. Para el 29 de febrero se usa el 28 en años no bisiestos. La entrega depende del permiso del navegador y la red. Las suscripciones se desvinculan al cerrar sesión. Para recibir avisos una vez iniciada una nueva sesión, vuelve a activarlos. Las claves VAPID_PUBLIC y VAPID_PRIVATE ya están en el .env local. Conserva el par al migrar y configura VAPID_SUBJECT con la URL HTTPS de la organización o un contacto mailto válido en producción. Consulta el estado con `docker compose logs birthdays`.

## Pruebas aisladas

Con la imagen del proyecto ya construida, Python con openpyxl y, para la prueba visual, Node con Playwright y Edge disponibles, ejecuta en orden

```powershell
docker compose -p ebitest -f compose.yaml -f compose.test.yaml up -d --force-recreate --no-build
python tests/test.py
node tests/browser.cjs
node tests/schedule.cjs
node tests/children.cjs
node tests/devotional.cjs
node tests/access.cjs
node tests/pwa.cjs
Get-Content tests/birthdays.php -Raw | docker compose -p ebitest -f compose.yaml -f compose.test.yaml run -T --no-deps --rm birthdays php
docker compose -p ebitest -f compose.yaml -f compose.test.yaml down
```

La instancia temporal monta tests/clock.php para simular el domingo 27 de diciembre de 2026. Usa el puerto 8098 y una base en memoria. La prueba visual depende de los datos que crea la prueba de API.

## Actualización de instalaciones anteriores

La base local ya tiene aplicadas las migraciones database/03.sql, database/04.sql, database/05.sql, database/06.sql y database/07.sql. En otras instalaciones anteriores ejecuta solo las pendientes en orden una vez después del respaldo. En bases nuevas Docker ejecuta los scripts por orden. El nombre completo anterior queda en Nombres para revisión manual de los apellidos. Se conservan las contraseñas previas.

El flujo public/events.php informa de cambios mediante EventSource y se reconecta automáticamente. Configura el proxy sin almacenamiento intermedio en esa ruta. Cada sesión abierta usa una conexión de Apache. Para muchos dispositivos simultáneos dimensiona el servidor antes del despliegue.
