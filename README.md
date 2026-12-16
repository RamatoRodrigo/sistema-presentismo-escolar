# Sistema de presentismo escolar

Aplicación local para consultar alumnos, revisar su historial de asistencia y anticipar el riesgo de alcanzar el límite de inasistencias. Está desarrollada en PHP, MySQL, HTML, CSS y JavaScript, con una separación MVC.

## Requisitos

- PHP 8.1 o superior con las extensiones `PDO` y `pdo_mysql`.
- MySQL con las tablas `alumnos` y `presentismo` ya creadas.
- Un servidor web local (Apache, Nginx o el servidor de desarrollo de PHP).

Este proyecto no usa Python ni paquetes de `pip`. MySQL debe instalarse y configurarse por separado.

## Conexión con MySQL Workbench

La aplicación no crea ni modifica los registros de asistencia. Conectala a la misma instancia y base que usás en Workbench. Configurá estas variables de entorno antes de iniciar el servidor:

| Variable | Predeterminado | Descripción |
| --- | --- | --- |
| `DB_HOST` | `127.0.0.1` | Servidor MySQL |
| `DB_PORT` | `3306` | Puerto MySQL |
| `DB_NAME` | `presentismo_escolar` | Base de datos |
| `DB_USER` | `root` | Usuario MySQL |
| `DB_PASSWORD` | vacío | Contraseña MySQL |

No guardes contraseñas en el repositorio. La cuenta MySQL necesita permisos de lectura sobre las tablas. El usuario con el que se ejecuta PHP necesita permiso de escritura sobre `config/config.json` para guardar cambios desde la interfaz.

## Iniciar en Windows

Desde PowerShell, ubicáte en `sistema-presentismo` y ejecutá:

```powershell
$env:DB_NAME = "nombre_de_tu_base"
$env:DB_USER = "tu_usuario"
$env:DB_PASSWORD = "tu_contraseña"
.\start-local.ps1
```

`start-local.ps1` comprueba PHP 8.1+ y PDO MySQL. Si no encuentra una instalación compatible, instala PHP 8.3 desde `winget`; cuando el controlador viene incluido pero deshabilitado, lo carga para esta ejecución sin modificar el `php.ini` global. Antes de iniciar el servidor, verifica la conexión a MySQL y que existan las tablas y columnas requeridas. Luego abre `http://127.0.0.1:8000` en el navegador; usá `-Port 8080` si ese puerto está ocupado y `-NoBrowser` para no abrirlo automáticamente.

El servidor MySQL debe estar iniciado y accesible con las variables configuradas. Para probar solamente la interfaz sin conexión a la base, agregá `-SkipDatabaseCheck`; las vistas que consultan alumnos no tendrán datos hasta configurar MySQL. El servidor integrado de PHP es para uso local, no para publicar la aplicación en Internet. Si usás Apache/XAMPP, configurá las mismas variables en el entorno del servidor y apuntá el document root a `sistema-presentismo/public`.

El script también puede leer `DB_HOST`, `DB_PORT`, `DB_NAME`, `DB_USER` y `DB_PASSWORD` desde `sistema-presentismo/.env`. Las variables ya definidas en el entorno de PowerShell tienen prioridad sobre las del archivo.

## Funcionalidad

- **Panel de riesgo:** muestra alumnos activos, inasistencias acumuladas, justificadas y nivel de riesgo.
- **Alumnos:** búsqueda, ordenamiento, estado activo/baja y acceso a la ficha e historial.
- **Configuración:** modifica y persiste las reglas en `sistema-presentismo/config/config.json`.
- **Duplicados:** considera duplicado un registro adicional del mismo alumno, fecha y tipo de clase; solo el registro de menor ID participa del cálculo. Los duplicados se informan en la ficha.
- **Justificaciones:** no suman al límite mientras no se supere el máximo configurado. Por defecto no hay límite; desde la primera justificación posterior al máximo se computa el valor de la falta.
- **Riesgo:** los umbrales se calculan como proporción del máximo y se redondean hacia arriba (para un máximo de 15: 8 y 12).

Los valores iniciales están centralizados en `sistema-presentismo/config/config.json`. El cálculo aplica el valor del estado y el multiplicador del tipo de clase; una tardanza sin minutos registrados se interpreta dentro de la tolerancia. Los alumnos inactivos se excluyen del panel de riesgo, pero permanecen disponibles en el listado y sus fichas.

## Tiempo de desarrollo

El desafío se desarrolló durante aproximadamente 7 días, contemplando las etapas de análisis del problema, definición de las reglas de negocio, configuración de la base de datos, diseño de la solución, desarrollo y pruebas. 

La mayor parte del tiempo la invertí en tareas de investigación y documentación. Luego, en la validación del funcionamiento de la aplicación, procurando que la interfaz sea intuitiva y fácil de navegar, y asegurando que el sistema brinde utilidad y visibilidad de la información.
