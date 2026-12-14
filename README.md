# TEXTILIA AI

Prototipo web para consultar procedimientos, pedidos e incidencias de una empresa textil con datos operativos de ejemplo.
El asistente usa un banco de preguntas/respuestas en MySQL: normaliza la consulta, busca coincidencias por pregunta, palabras clave y sinónimos, calcula una puntuación y responde solo si existe respaldo. Si no hay información suficiente, registra la consulta y orienta al responsable. No usa IA generativa ni APIs externas.

## Requisitos
- Windows 10
- XAMPP (Apache, PHP, MySQL)
- Navegador

## Instalación

1. Copiar esta carpeta como `C:\xampp\htdocs\textilia_ai`.

2. Iniciar Apache y MySQL desde el Panel de Control de XAMPP.

3. Crear la base de datos y cargar los datos de la empresa. Abrir `http://localhost/phpmyadmin` y ejecutar en orden:
   - `database/estructura.sql`
   - `database/datos_prueba.sql`

   O desde consola:

   ```powershell
   C:\xampp\mysql\bin\mysql.exe -u root < database\estructura.sql
   C:\xampp\mysql\bin\mysql.exe -u root < database\datos_prueba.sql
   ```

4. Abrir `http://localhost/textilia_ai/`.

## Usuarios de prueba

| Usuario | Contraseña | Rol |
|---|---|---|
| operario | operario123 | operario |
| supervisor | supervisor123 | supervisor |
| planeamiento | planea123 | planeamiento |

## Configuración de base de datos

El archivo `config/conexion.php` usa por defecto `root` sin contraseña, base `textilia_ai`, host `127.0.0.1`.
Puede cambiarlo con variables de entorno:

- `DB_HOST`
- `DB_NAME`
- `DB_USER`
- `DB_PASS`

## Funcionalidades

- RF01: consultas en lenguaje natural sobre procedimientos (`views/chat.php`).
- RF02: consulta de pedidos por código (`views/pedidos.php`).
- RF03: identificación del responsable por tipo de incidencia (`views/incidencias.php`).
- RF04: respuestas con fuente, referencia, versión y fecha.
- RF05: consultas no resueltas se registran y derivan a un responsable.
- Banco de conocimientos editable solo por supervisores (`views/conocimientos.php`).
- Historial de consultas y derivaciones (`views/historial.php`).
- Autenticación con roles y contraseñas hasheadas con `password_hash()`.
- Consultas preparadas con PDO; salidas HTML escapadas.

## Motor de búsqueda

- Normalización: minúsculas, sin tildes, sin puntuación, espacios simples.
- Palabras vacías se descartan.
- Puntuación: pregunta (40), palabras clave (30), sinónimos (20), categoría (10).
- Salida segura:
  - coincidencia suficiente y específica: responde con fuente;
  - coincidencia ambigua: solicita aclaración y muestra opciones;
  - sin coincidencia: no inventa respuesta, registra y deriva;
  - códigos `PED-xxx` se consultan directamente en la tabla `pedidos`.

## Estructura principal

```text
config/
  conexion.php  auth.php  helpers.php
modules/
  asistente/    normalizar.php  puntuacion.php  buscar.php
  pedidos/      consultar.php
  incidencias/  responsables.php
  conocimientos/ listar.php registrar.php editar.php meta.php
  historial/    listar.php
public/
  css/app.css   js/app.js
views/
  dashboard.php chat.php pedidos.php incidencias.php historial.php conocimientos.php
database/
  estructura.sql datos_prueba.sql
index.php  login.php  logout.php
```

## Pruebas de aceptación sugeridas

| Caso | Acción | Resultado esperado |
|---|---|---|
| CA01 | Preguntar “¿Cómo reporto una falla de máquina?” | Respuesta con fuente y versión |
| CA02-A | Buscar `PED-001` | Etapa, ubicación y avance |
| CA02-B | Buscar `PED-999` | Mensaje de no encontrado y derivación |
| CA03 | Consultar “Falla de máquina” en incidencias | Responsable de Mantenimiento |
| CA04 | Consultar un procedimiento | Fuente visible |
| CA05 | Preguntar algo fuera del banco | No inventa; registra y deriva |
| CA06 | Pregunta ambigua | Muestra opciones |
| CA07 | Usar funciones de supervisor con usuario operario | Acceso denegado |
| CA08 | Realizar consulta y ver historial | Persiste en MySQL |
| CA09 | Enviar campos vacíos | Validación controlada |

## Decisiones y alcance

- Proyecto de preparación; los datos pertenecen a la operación de ejemplo de la empresa.
- No integra sistemas reales ni controla maquinaria.
- No depende de Internet para el motor; Bootstrap se carga por CDN y puede reemplazarse por archivos locales si se requiere funcionamiento sin conexión.
- Uso de IA: este asistente no genera respuestas nuevas; solo recupera información verificada del banco de conocimientos.
