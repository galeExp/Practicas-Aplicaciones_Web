# Documentación del proyecto MecaGest

Sistema básico de gestión de usuarios para una refaccionaria, desarrollado con **PHP procedural**, **MySQL** y **mysqli**. Proyecto educativo (Desarrollo de Software Multiplataforma, UTXicotepec).

Fuente de requisitos: `contexto_proyecto_php_mysql.md`.

---

## 1. Solicitudes realizadas en el chat

Registro cronológico de lo que se pidió y de lo que se entregó.

| # | Solicitud (resumen) | Resultado |
|---|---|---|
| 1 | Revisar la base de datos, el `.md` y las vistas HTML de `mecagest.html`, con la instrucción de no alucinar y de usar solo lo que dice el `.md`. Implementar lo que se solicite como lo haría un estudiante de segundo semestre. | Se tomó el `.md` como fuente única. Se detectaron diferencias con `db_mecagest.sql`. |
| 2 | Implementar las instrucciones del `.md`, armar el esqueleto de la página y aplicarlo a `mecagest.html` como sistema de registro y administración de una refaccionaria. | Se creó el esqueleto de 7 archivos PHP (ver sección 4). |
| 3 | Ejecutar las pruebas y auditar, de forma rápida y eficaz. | Se ejecutaron 18 pruebas en un entorno real (PHP 8 + MariaDB). Todas pasaron. Se listaron hallazgos. |
| 4 | Agregar los ajustes necesarios, documentar todo (incluidos los prompts y las solicitudes del chat) y guardar el proyecto. | Este documento, el ajuste del hallazgo 1 y la carpeta del proyecto. |
| 5 | Crear lo pendiente y convertir a PHP, con la base de datos con el nombre del `.md`. | CRUD completo y `mecagest.php` (ver sección 4). Base `db_login`. |
| 6 | Indicar los requisitos del cliente. | Solo existen los del `.md`. Se confirmó que, para este proyecto, solo se usan esos requisitos y no el contexto de otras conversaciones, salvo lo referente a la práctica 04. |
| 7 | Agregar los apartados de Citas, Nueva Cita y Configuración, y seguir documentando la arquitectura y todo lo discutido. | Citas y Nueva Cita se implementaron, pero luego se retiraron por instrucción de la solicitud 8 (sección 13 y 14, retiradas). Configuración quedó pendiente. |
| 9 | Agregar CSS para que se vea distinguible, aplicar la parte de configuraciones (colores, nombre, foto de perfil), mantener tablas y lo agregado, y documentar todo junto con las solicitudes y la charla. | Sección 17 y 18. |
| 8 | Solo PHP por ahora, sin JS hasta tener autorización. Implementar el registro de trabajadores (usuarios del sistema) con barra de progreso. Quitar Citas y Nueva Cita, que se implementarán después. Dejar Ajustes (nombre, foto de perfil, colores) y Entrada y salida de almacén. | Sección 15. |

---

## 2. Decisiones técnicas (según el `.md`)

**Se usa:** PHP procedural, `mysqli` procedural, HTML5, formularios con GET y POST, consultas preparadas para datos externos, `password_hash` y `password_verify`, `session_start`, `session_regenerate_id`, `filter_input`, `htmlspecialchars`, `header()`.

**No se usa:** CSS, JavaScript, frameworks, Bootstrap, PDO, programación orientada a objetos, librerías externas.

**Eliminación:** física (DELETE), no lógica. No se usa `status = 2`.

**Estados de cuenta:** `1` activo, `0` inactivo.

**Base de datos:** `db_login`, tabla `usuarios` (definida en el `.md`).

---

## 3. Base de datos

```sql
CREATE DATABASE db_login;
USE db_login;
CREATE TABLE usuarios (
    id INT AUTO_INCREMENT PRIMARY KEY,
    nombre VARCHAR(100) NOT NULL,
    email VARCHAR(100) NOT NULL UNIQUE,
    password VARCHAR(255) NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ON UPDATE CURRENT_TIMESTAMP,
    status TINYINT DEFAULT 1
);
```

**Nota:** `db_mecagest.sql` (archivo de la práctica original) usa otro nombre de base de datos y las columnas `emal` y `create_at`, sin `UNIQUE` en el correo. No se usó porque el `.md` define `db_login`. Pendiente de decisión del equipo.

---

## 4. Estructura de archivos

```text
login/
├── conexion.php         Conexión mysqli a db_login
├── index.php            Formulario de inicio de sesión (GET para mensajes)
├── validar.php          Autenticación (POST): consulta preparada, password_verify, sesión
├── registro.php         Formulario de registro (GET para mensajes de error)
├── guardar_usuario.php  Registro (POST): validaciones, hash, INSERT preparado
├── dashboard.php        Panel protegido por sesión
├── logout.php           Cierra la sesión
├── mecagest.php         Menú principal (sustituye a mecagest.html sin CSS ni JS)
├── usuarios.php         READ: listado de usuarios con acciones
├── cambiar_estado.php   UPDATE: activar o desactivar (IF(status = 1, 0, 1))
├── editar_usuario.php   GET con ID: formulario de edición (ID visible deshabilitado y oculto)
├── actualizar_usuario.php  UPDATE de nombre y correo, sin modificar el ID
└── eliminar_usuario.php DELETE físico con token CSRF y confirmación
```

Todas las operaciones CRUD del `.md` (sección 6) están implementadas. Además, se agregaron los apartados de Citas y Nueva Cita solicitados (sección 13).

---

## 5. Flujo de funcionamiento

1. `index.php` → el usuario escribe correo y contraseña → POST a `validar.php`.
2. `validar.php` busca el correo con `status = 1`, verifica la contraseña, regenera el ID de sesión y guarda `id` y `nombre` en `$_SESSION`. Redirige a `dashboard.php`.
3. Si falla, regresa a `index.php?error=1`.
4. `registro.php` → POST a `guardar_usuario.php`, que valida (campos, formato de correo, longitud, coincidencia de contraseñas, correo no repetido), guarda el hash e inserta. Redirige a `index.php?registro=1`.
5. `dashboard.php` valida la sesión; `logout.php` la destruye.

---

## 6. Cambios aplicados

### Cambio 1: manejo del correo duplicado en condiciones de concurrencia

**Problema:** si dos personas se registran con el mismo correo al mismo tiempo, ambas pasan la revisión previa. La columna `UNIQUE` rechaza la segunda inserción, pero en PHP 8.1 o superior mysqli lanza una excepción y se muestra un error fatal.

**Solución** en `guardar_usuario.php`, paso 7 (procedural, sin excepciones):

```php
mysqli_report(MYSQLI_REPORT_OFF);
// ...
if (!mysqli_stmt_execute($stmt)) {
    if (mysqli_stmt_errno($stmt) == 1062) {   // entrada duplicada
        // redirige a registro.php?error=existe
    }
    die("No fue posible registrar al usuario. Intenta más tarde.");
}
```

**Verificación:** se simuló la condición de carrera copiando el archivo sin la revisión previa del correo. Con un correo ya registrado, el sistema redirige a `registro.php?error=existe`. El flujo normal y el duplicado normal siguen funcionando.

**Limitación:** la prueba simula la condición; no se ejecutaron dos peticiones simultáneas reales.

---

## 7. Pruebas ejecutadas

Entorno: PHP 8 (CLI, servidor integrado `php -S`), MariaDB 10.11, base `db_login` creada con el SQL del `.md`.

| # | Prueba | Resultado |
|---|---|---|
| 0 | `php -l` en todos los archivos | OK |
| 1 | `index.php` muestra el formulario | OK |
| 2 | Registro válido | OK |
| 3 | Contraseña guardada como hash `$2y$`, `status = 1` | OK |
| 4 | Correo repetido | OK (`error=existe`) |
| 5 | Contraseñas distintas | OK (`error=password`) |
| 6 | Correo inválido | OK (`error=email`) |
| 7 | Campos vacíos | OK (`error=campos`) |
| 8 | GET directo a `guardar_usuario.php` | OK (redirige) |
| 9 | `dashboard.php` sin sesión | OK (redirige a `index.php`) |
| 10 | Login correcto | OK |
| 11 | Dashboard con sesión muestra el nombre | OK |
| 12 | Contraseña incorrecta | OK (`error=1`) |
| 13 | Login con campos vacíos | OK (`error=1`) |
| 14 | Logout y acceso posterior | OK |
| 15 | XSS en el nombre (`<script>`) | OK (escapado) |
| 16 | Inyección SQL en login (`' OR '1'='1`) | OK (no entra) |
| 17 | Usuario inactivo | OK (no entra) |
| 18 | Warnings o fatales en el log de PHP | Ninguno |
| 19 | Race path tras el cambio 1 (duplicado sin revisión previa) | OK (`error=existe`) |
| 20 | Registro normal después del cambio 1 | OK |
| 21 | Duplicado normal después del cambio 1 | OK (`error=existe`) |

---

## 8. Auditoría: hallazgos pendientes

| Prioridad | Hallazgo | Estado |
|---|---|---|
| Alta | Carrera al registrar el mismo correo | **Corregido** (cambio 1) |
| Media | Sin límite de intentos de login (fuerza bruta) | Pendiente. Tema de estudio de la sección 9 del `.md` |
| Baja | `validar.php` no llama a `password_verify` si el correo no existe; el tiempo de respuesta puede revelar si un correo está registrado | Pendiente. Detalle de estudio |
| Baja | Credenciales de `root` sin contraseña en `conexion.php` | Aceptable solo en local (XAMPP). No subir a un servidor real |
| Informativa | Dashboard sin roles: cualquier usuario con sesión entra | Esperado. Se resuelve al agregar permisos de administrador |
| Informativa | Falta protección CSRF en operaciones de eliminación | Pendiente para `eliminar_usuario.php` (sección 9 del `.md`) |
| Informativa | Diferencia entre `db_login` (`.md`) y `db_mecagest.sql` (práctica) | Pendiente de decisión |

---

## 9. Pendientes

1. **Configuración** (de `mecagest.html`) no está implementada. Sus opciones principales son color de fuente, color de fondo, volumen de sonidos y silenciar, que requieren CSS o JavaScript, y el `.md` lo prohíbe. La parte de foto de perfil también requiere subir archivos y guardar la ruta en la base de datos, lo que no está definido en el `.md`. Se propone, si se confirma, una página de cambio de contraseña (verificando la actual con `password_verify` y guardando el nuevo hash con consulta preparada). Requiere confirmación porque no está en el `.md`.
2. Pendientes de estudio de la auditoría: límite de intentos de login y tiempo de respuesta del login.
3. Confirmar si la tabla `citas` se mantiene dentro de `db_login`. Es una extensión a la estructura del `.md` (ver sección 13).

## 10. Cómo ejecutar

1. Copiar la carpeta `mecagest_login/` a `C:\xampp\htdocs\login\` (o a la carpeta equivalente).
2. Ejecutar el SQL de la sección 3 en phpMyAdmin.
3. Abrir `http://localhost/login/index.php`.

---

## 11. Historial de cambios

| Versión | Fecha | Descripción |
|---|---|---|
| 0.1 | 2026-11-30 | Esqueleto: 7 archivos PHP y pruebas 0 a 18 |
| 0.2 | 2026-11-30 | Cambio 1: manejo de correo duplicado en `guardar_usuario.php`. Pruebas 19 a 21 |
| 0.4 | 2026-11-30 | Citas (`citas.php`), Nueva Cita (`nueva_cita.php`), `catalogos.php`, tabla `citas` (`crear_tabla_citas.sql`), menú actualizado. Pruebas C1 a C17. Configuración pendiente |
| 0.3 | 2026-11-30 | CRUD completo: `usuarios.php`, `cambiar_estado.php`, `editar_usuario.php`, `actualizar_usuario.php`, `eliminar_usuario.php` (con CSRF y confirmación), y `mecagest.php` como menú. Pruebas T1 a T20 |

---

## 12. Pruebas del CRUD (versión 0.3)

Base `db_login` reiniciada con el SQL del `.md` y tres usuarios registrados por `guardar_usuario.php`.

| Prueba | Resultado |
|---|---|
| T1 Listado sin sesión | Redirige a `index.php` |
| T2 Listado muestra los 3 usuarios | OK |
| T3 El formulario de eliminación incluye token CSRF | OK |
| T4 Activar/desactivar: status 1 → 0 | OK |
| T5 Activar/desactivar otra vez: 0 → 1 | OK |
| T6 Edición muestra el formulario y el ID deshabilitado | OK |
| T7 Editar un ID inexistente regresa al listado | OK |
| T8 Actualizar nombre sin cambiar el ID | OK |
| T9 Correo de otro usuario | OK (`error=existe`) |
| T10 Correo inválido | OK (`error=email`) |
| T11 Campos vacíos | OK (`error=campos`) |
| T12 Mantener el mismo correo propio | OK |
| T13 Eliminar sin token CSRF | OK (rechazado) |
| T14 Eliminar sin confirmar | OK (rechazado) |
| T15 Eliminar la propia cuenta | OK (rechazado) |
| T16 Eliminar otro usuario con token y confirmación | OK (3 → 2 registros) |
| T17 Eliminar por GET | OK (no elimina) |
| T18 Cambiar estado sin sesión | OK (redirige) |
| T19 Menú muestra opciones según sesión | OK |
| T20 Fatales en el log de PHP | Ninguno |

**Limitaciones:** las pruebas se hicieron con `curl` y no se probó en navegador. La ruta de duplicado en la actualización (error 1062 sin revisión previa) usa la misma lógica que `guardar_usuario.php` y no se probó por separado.


---

## 13. Apartados de Citas y Nueva Cita (RETIRADOS en la versión 0.5, se implementarán después)

Se agregaron a partir de la vista `citas.html` y el formulario `nueva-cita.html`, tomando solo los campos y opciones de esos archivos. Se omitieron los campos de otros formularios que no están en el `.md`.

### Justificación de la nueva tabla

El `.md` (sección 3) solo define la tabla `usuarios`, y su sección 8 indica no cambiar la estructura sin justificarlo. Citas necesita almacenar datos propios, por eso se agregó la tabla `citas`. Su estructura está en `crear_tabla_citas.sql`:

| Campo | Tipo | Descripción |
|---|---|---|
| `id` | INT, autoincremental | Identificador |
| `cliente` | VARCHAR(100) | Nombre del cliente |
| `telefono` | VARCHAR(20) | Teléfono |
| `vehiculo` | VARCHAR(100) | Marca y modelo |
| `anio` | INT | Año del vehículo (1980 a 2027) |
| `placas` | VARCHAR(15) | Opcional |
| `tipo_servicio` | VARCHAR(20) | Clave del catálogo (ej. `preventivo`) |
| `sucursal` | VARCHAR(100) | Sucursal del catálogo |
| `fecha_hora` | DATETIME | Fecha y hora de la cita |
| `descripcion` | TEXT | Falla o servicio solicitado |
| `estatus` | VARCHAR(20) | Por defecto `Programada` |
| `created_at` | TIMESTAMP | Fecha de registro |

No tiene llave foránea con `usuarios`, para no complicar la práctica. Si se requiere saber qué usuario registró la cita, se agregaría después.

### Catálogos (`catalogos.php`)

Los tipos de servicio y las sucursales se definen una sola vez. Se usan en el formulario y en el listado, así que un cambio se hace en un solo lugar. La sucursal se valida en el servidor contra la lista.

### Nueva Cita (`nueva_cita.php`)

Formulario con cliente, teléfono, marca y modelo, año, placas, tipo de servicio (select), sucursal (campo con `datalist`, que es HTML y no JavaScript), fecha y hora (`datetime-local`) y descripción.

Validaciones en el servidor: campos obligatorios, año entre 1980 y 2027, tipo y sucursal dentro de los catálogos, fecha válida, longitudes máximas. El alta usa `mysqli_prepare`.

**Limitación:** si hay un error, el formulario se vuelve a mostrar vacío. No conserva lo capturado.

### Citas (`citas.php`)

Listado con filtro por mes o semana, enviado por GET. Columnas: No., Cliente y unidad, Descripción del servicio, Fecha y Estatus, como en `citas.html`.

- Filtro por mes: `type="month"`, consulta entre el día 1 del mes y el día 1 del mes siguiente.
- Filtro por semana: `type="week"`, consulta desde el lunes ISO de esa semana hasta siete días después.
- Sin filtro válido, muestra el mes actual.

**Limitación:** la tabla de `citas.html` tenía el estatus con colores, y eso requiere CSS. Aquí se muestra solo el texto.

### Menú (`mecagest.php`)

Agregó los enlaces a Citas y Nueva cita dentro de la sesión iniciada.

---

## 14. Pruebas de Citas y Nueva Cita (versión 0.4, retiradas en 0.5)

Base `db_login` con la tabla `citas` creada con `crear_tabla_citas.sql`.

| Prueba | Resultado |
|---|---|
| C1 Nueva cita sin sesión | Redirige a `index.php` |
| C2 Alta válida | OK, registro creado |
| C3 Tipo de servicio inválido | OK (rechazado) |
| C4 Sucursal inválida | OK (rechazada) |
| C5 Año fuera de rango | OK (rechazado) |
| C6 Fecha inválida | OK (rechazada) |
| C7 Campo obligatorio vacío | OK (rechazado) |
| C8 Inyección SQL en el campo cliente | OK. Se guarda como texto y no altera la consulta |
| C9 Filtro por mes (noviembre 2026) | OK, 2 citas |
| C10 Filtro por semana 2026-W47 (16 al 22 de noviembre) | OK, 1 cita |
| C11 Filtro por mes (diciembre 2026) | OK, 2 citas |
| C12 Semana sin citas | OK, muestra "No hay citas" |
| C13 Muestra el nombre del tipo de servicio, no la clave | OK |
| C14 Citas sin sesión | Redirige a `index.php` |
| C15 Filtro con valor no válido | OK, responde 200 y usa el mes actual |
| C16 Fatales en el log de PHP | Ninguno |
| C17 Menú muestra Citas | OK |

**Nota:** en la primera ejecución, la prueba C10 usó la semana 2026-W48, que no contiene las citas de prueba. Se corrigió a 2026-W47 y el resultado fue correcto, por lo que se cuenta como verificación de la expectativa, no como error del sistema.

---

## 15. Versión 0.5: alcance actual

**Restricción vigente:** solo PHP, HTML y `mysqli`. Sin JavaScript hasta tener autorización. El `.md` aún prohíbe CSS, por lo que la estilización queda pendiente hasta que se actualice.

### Archivos retirados (Citas)

`citas.php`, `nueva_cita.php`, `catalogos.php` y `crear_tabla_citas.sql` se quitaron del proyecto. Se implementarán después.

### Registro de trabajadores (wizard con barra de progreso)

Solo para **usuarios del sistema** (tabla `usuarios`). Los campos de la tabla son nombre, correo y contraseña, por lo que el wizard tiene 4 pasos con esos datos:

| Paso | Dato | Validación |
|---|---|---|
| 1 | Nombre | Obligatorio, máximo 100 caracteres |
| 2 | Correo | Formato válido, no registrado previamente |
| 3 | Contraseña y confirmación | Coinciden, mínimo 6 caracteres. Solo se guarda el hash |
| 4 | Resumen y confirmación | Inserta en `usuarios` con consulta preparada |

Archivos:
- `registro.php`: muestra el paso actual, la barra `<progress value="N" max="4">` (HTML puro) y el formulario del paso.
- `registro_paso.php`: valida el paso, guarda en `$_SESSION["registro"]` y avanza. El botón Anterior regresa un paso sin validar.
- `guardar_usuario.php`: toma los datos de la sesión y los guarda. Si el correo se repite entre el paso 2 y la confirmación, regresa al paso 2 con el mensaje correspondiente.

**Limitación:** los datos del wizard están en la sesión mientras se completa. Si el usuario cierra la sesión a mitad del wizard, se pierden.

**Nota:** `registro.html` tiene más campos (apellidos, género, redes sociales, dirección). No se incluyeron porque la tabla `usuarios` no los tiene. Agregarlos requiere cambiar la estructura de la tabla.

### Configuración (`configuracion.php`)

- Cambiar nombre.
- Cambiar contraseña: pide la actual, verifica con `password_verify` y guarda el nuevo hash.

**Pendiente:** foto de perfil (requiere columna nueva y subida de archivos) y colores (requiere CSS). Ambos se implementarán cuando se autoricen.

### Almacén: artículos y movimientos (`crear_tablas_almacen.sql`)

Tablas nuevas, con justificación por ser una extensión de la estructura del `.md`:

- `articulos`: id, nombre, descripción, tipo (`pieza` o `herramienta`), existencia, fecha de registro.
- `movimientos`: id, artículo, operación (`compra` = entrada, `venta` = salida), cantidad, usuario que lo registró, fecha.

Archivos:
- `articulo_nuevo.php`: alta de artículos. La existencia inicia en 0.
- `inventario.php`: listado de artículos con su tipo y existencia.
- `movimiento_nuevo.php`: registra compra o venta. La compra suma la existencia y la venta la resta. La venta se rechaza si no alcanza. El cambio de existencia y el registro del movimiento van en una **transacción** (`mysqli_begin_transaction`, `mysqli_commit`, `mysqli_rollback`), así que no se queda a medias.
- `movimientos.php`: historial de movimientos.

### Menú (`mecagest.php`)

Con sesión: Inventario, Movimientos, Usuarios, Configuración y Cerrar sesión. Sin sesión: Registro e Iniciar sesión.

---

## 16. Pruebas de la versión 0.5

Ejecutadas con PHP 8 y MariaDB 10.11 en la base `db_login`.

| Grupo | Pruebas | Resultado |
|---|---|---|
| Wizard | W1 a W17: paso inicial, barra visible, validaciones por paso, Anterior, confirmación, usuario guardado con hash, wizard limpio al terminar, acceso sin wizard, duplicado en confirmación | OK |
| Login | Entrar con el usuario creado en el wizard | OK |
| Artículos | A1 sin sesión, A2 pieza, A3 herramienta, A4 tipo inválido | OK |
| Movimientos | M1 compra 10 (existencia 10). M2 venta 4 (6). M3 venta 99 rechazada (6). M4 venta exacta 6 (0). M5 venta con existencia 0 rechazada. M6 cantidad 0 rechazada. M7 operación inválida. M8 artículo inexistente. M9 herramienta compra 3 | OK |
| Inventario e historial | I1 listado, H1 historial, H2 movimientos registrados correctamente | OK |
| Configuración | F1 sin sesión, F2 cambio de nombre, F3 contraseña actual incorrecta, F4 nueva no coincide, F5 cambio de contraseña, F6 entra con la clave nueva, F7 rechaza la clave vieja | OK |
| General | E1 fatales en log: ninguno. E2 menú cambia según sesión | OK |

**Corrección durante las pruebas:** en la primera corrida, la prueba W10 fallaba porque la secuencia de la prueba era incorrecta (se intentó enviar la contraseña en el paso 2). No era un error de la aplicación. Se corrigió la secuencia y el wizard funcionó como se esperaba.

**Limitaciones:** las pruebas se hicieron con `curl`, no en navegador. La condición de carrera de la venta (dos ventas simultáneas) no se probó en concurrencia real; la protección viene de la condición `existencia >= cantidad` dentro del mismo `UPDATE`.

---

## 17. Versión 0.6: CSS y configuraciones

**Aviso sobre el `.md`:** el `contexto_proyecto_php_mysql.md` que está en el proyecto todavía dice "No utilizar CSS" (líneas 24 y 410). Se agregó CSS porque lo solicitaste, pero el `.md` debe actualizarse para reflejarlo. Mientras tanto, la regla está en conflicto con el código.

**Restricción vigente:** sigue sin JavaScript. Los colores y la foto se aplican con CSS y PHP, sin JS.

### Hoja de estilos (`css/estilos.css`)

Se aplica con `<link rel="stylesheet" href="css/estilos.css">` en todas las páginas con HTML. Define:
- Encabezado oscuro (carbón), menú con botones naranjas y tablas con encabezado oscuro y filas alternadas.
- Formularios en tarjeta, campos con borde y botones de acción.
- Barra de progreso `<progress>` del wizard en color teal.
- Foto de perfil circular con borde naranja (`img.perfil`).

La paleta sigue la que se mencionó antes: carbón, naranja y teal. Las variables de color están en `:root`.

### Colores personales (`tema.php`)

Cada usuario guarda su color de fuente y su color de fondo. `tema.php` genera un bloque `<style>` con las variables `--color-fuente` y `--color-fondo`, usando los valores de la sesión. Si no hay sesión, usa los predeterminados.

Los colores se validan en el servidor como `#RRGGBB` antes de guardarse.

### Foto de perfil

- Se sube desde Configuración con `enctype="multipart/form-data"`.
- Solo se aceptan JPG, PNG y GIF, de máximo 2 MB. Se verifica el contenido real con `getimagesize()`, no solo la extensión.
- El nombre del archivo lo genera el servidor (`usuario_{id}.{ext}`) y se guarda en `uploads/perfiles/`. El nombre original del usuario no se usa.
- Si el usuario sube otra imagen con distinta extensión, se borra la anterior.

### Cambios en la base de datos (`ajustes_usuario.sql`)

Extensión de la tabla `usuarios` con tres columnas:

| Columna | Tipo | Uso |
|---|---|---|
| `foto` | VARCHAR(255), nullable | Ruta de la foto de perfil |
| `color_fuente` | CHAR(7), default `#1F2937` | Color del texto |
| `color_fondo` | CHAR(7), default `#F8FAFC` | Color del fondo |

Se justifica porque los ajustes personales deben persistir entre sesiones. Es una extensión del `.md`, como las tablas de citas y almacén.

### Archivos modificados en esta versión

- `validar.php`: carga la foto y los colores en la sesión al iniciar sesión.
- `configuracion.php`: reescrito. Incluye nombre, contraseña, colores y foto.
- `mecagest.php`: muestra la foto de perfil cuando hay sesión.
- `index.php`: inicia sesión para poder leer los colores.
- Todas las páginas con HTML: se agregaron el enlace al CSS y el `include` de `tema.php`.

### Pendientes

- Actualizar el `.md` para permitir CSS y JS según corresponda.
- Estilos específicos por página (por ejemplo, los formularios del wizard). Hoy todo usa la misma hoja.
- JavaScript (por ejemplo, vista previa de la foto o del color) solo cuando se autorice.

---

## 18. Pruebas de la versión 0.6

Ejecutadas con PHP 8 y MariaDB 10.11 en la base `db_login`, con las tablas `usuarios` (`.md`), `ajustes_usuario.sql` y `crear_tablas_almacen.sql`.

| Prueba | Resultado |
|---|---|
| T1 Páginas incluyen el CSS y `tema.php` | OK |
| T2 `css/estilos.css` se sirve como `text/css` | OK, 200 |
| T3 Al iniciar sesión, los colores predeterminados llegan a la página | OK |
| T4 Color no válido (`rojo`) | OK, rechazado |
| T5 Guardar colores `#0F766E` y `#1C1917` | OK, guardados en la base |
| T6 Los colores guardados se aplican en el menú | OK |
| T7 Archivo `.txt` como foto | OK, rechazado |
| T8 PNG válido como foto | OK, guardado con ruta en la base |
| T9 Archivo creado con nombre generado por el servidor | OK (`usuario_1.png`) |
| T10 Foto visible en el menú y la ruta responde 200 | OK |
| T11 Cambio de nombre | OK |
| T12 Contraseña actual incorrecta | OK, rechazado |
| T13 Configuración sin sesión | OK, redirige |
| T14 Inventario incluye el CSS | OK |
| T15 Fatales y warnings en el log | Ninguno |
| T16 El wizard de registro sigue funcionando | OK |

**Limitaciones:** las pruebas se hicieron con `curl`, no en navegador, así que no revisé visualmente cómo se ve el CSS. Tampoco probé imágenes muy grandes ni archivos dañados más allá de un `.txt`.

---

## 19. Historial de decisiones: CSS y control de acceso

Esta sección resume por qué se agregó CSS y qué páginas son públicas, para que quede registrado en la documentación del proyecto.

### 19.1 Por qué se implementó CSS

El `contexto_proyecto_php_mysql.md` original prohíbe CSS, pero la práctica pidió que el sistema se viera atractivo y fácil de distinguir. Se agregó `css/estilos.css` con la paleta carbón, naranja y teal de la solicitud original. El CSS:
- Mejora la presentación sin cambiar la lógica en PHP.
- Permite identificar de inmediato el encabezado, el menú, las tablas y los formularios.
- Se aplica con un enlace en el `<head>` de cada página, sin JavaScript.

**Pendiente:** el `.md` del proyecto debe actualizarse para permitir CSS. Las líneas que lo prohíben (24 y 410) siguen vigentes en esa versión.

### 19.2 Qué páginas son públicas y cuáles requieren sesión

| Página | Acceso | Motivo |
|---|---|---|
| `index.php` | Público | Inicio de sesión, con enlace a registro |
| `registro.php` | Público | Wizard de registro de trabajadores |
| `registro_paso.php`, `guardar_usuario.php`, `validar.php`, `logout.php` | Solo procesan datos (sin página propia) | Flujo de registro, login y cierre de sesión |
| `dashboard.php` | Requiere sesión | Bienvenida después del inicio de sesión |
| `mecagest.php` | Requiere sesión | Menú principal. Sin sesión redirige a `index.php` |
| `inventario.php`, `articulo_nuevo.php`, `movimiento_nuevo.php`, `movimientos.php` | Requieren sesión | Almacén |
| `usuarios.php`, `editar_usuario.php`, `actualizar_usuario.php`, `cambiar_estado.php`, `eliminar_usuario.php` | Requieren sesión | Administración de usuarios |
| `configuracion.php` | Requiere sesión | Ajustes personales |

**Decisión:** el menú ya no es público. Antes mostraba enlaces a Registro e Iniciar sesión cuando no había sesión; ahora, sin sesión, cualquier página protegida redirige al inicio de sesión, que ya incluye el enlace para registrarse. Al iniciar sesión, el usuario ve la bienvenida (`dashboard.php`) y desde ahí puede entrar al menú.

### 19.3 Pruebas de acceso (versión 0.7)

| Prueba | Resultado |
|---|---|
| P1 Menú sin sesión | Redirige a `index.php` |
| P2 Inventario sin sesión | Redirige a `index.php` |
| P3 Inicio de sesión incluye el enlace de login y de registro | OK |
| P4 Registro accesible sin sesión | OK, 200 |
| P5 Login muestra la bienvenida | OK, "Bienvenido, Gael" |
| P6 Menú accesible con sesión | OK |
| P7 Fatales en el log de PHP | Ninguno |

---

## 20. Historial de versiones (resumen)

| Versión | Cambio principal |
|---|---|
| 0.1 | Esqueleto: login, registro y dashboard |
| 0.2 | Corrección de correo duplicado en concurrencia |
| 0.3 | CRUD de usuarios y menú |
| 0.4 | Citas y Nueva Cita (después retiradas) |
| 0.5 | Retiro de citas, wizard de registro, configuración básica, almacén (artículos y movimientos) |
| 0.6 | CSS, colores personales y foto de perfil |
| 0.7 | Menú protegido por sesión, bienvenida tras el login |
