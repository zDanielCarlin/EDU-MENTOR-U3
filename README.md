# EduMentor RAG · Unidad III

Aplicaciones Distribuidas I · Universidad Nacional del Santa

EduMentor permite que el docente gestione cursos, matrículas, materiales y preguntas de referencia. Cada estudiante consulta los documentos publicados de sus cursos, revisa las fuentes y puede valorar o reportar una respuesta. El panel docente agrupa las preguntas, las valoraciones y los reportes de cada curso.

## Inicio rápido en Windows

1. Extrae **todo** el ZIP en una carpeta nueva con permisos de escritura. Conserva `vendor`, `bootstrap`, `storage` y `experimento` junto a `artisan`.
2. Comprueba en PowerShell que `php -v` muestra PHP 8.4.1 o superior de la serie 8. Se probó con PHP 8.5.12 y Laravel 13.42.0. El paquete incluye las dependencias PHP de ejecución.
3. Haz doble clic en **INICIAR_DEMO.bat**. También puedes ejecutar `php iniciar_demo.php` desde la raíz del proyecto.
4. Abre [el acceso local](http://127.0.0.1:8013/login). Mantén abierta la consola mientras usas el sistema. Presiona **Ctrl+C** para detenerlo.

El iniciador usa Artisan para aplicar migraciones en SQLite y cargar los datos de práctica la primera vez. Guarda la base, la clave de aplicación y los archivos en `storage/demo-unidad3/`. Al repetir el inicio conserva tus cambios. Su configuración se limita al proceso. El archivo `.env` de la instalación MySQL queda separado. Para comenzar otra demostración desde cero, extrae el paquete en otra carpeta.

Si el puerto está ocupado, ejecuta `php iniciar_demo.php 8020` y abre [el puerto alternativo](http://127.0.0.1:8020/login). Para verificar el arranque y cerrar automáticamente el servidor, usa `php iniciar_demo.php 8020 --probar`. Esta opción comprueba la página de acceso y la hoja de estilos.

La demostración funciona sin descargar dependencias. Para generar respuestas se requiere Ollama con el modelo instalado. El iniciador consulta la lista de modelos en el equipo local. Si el servicio falta, puedes seguir trabajando con los cursos, las matrículas, los materiales y el banco.

### Cuentas de práctica

| Rol | Correo | Contraseña de práctica |
|---|---|---|
| Docente | `docente@edumentor.test` | `Demo2026!Segura` |
| Estudiante | `estudiante@edumentor.test` | `Demo2026!Segura` |

Estas cuentas son públicas y ficticias. Úsalas únicamente en un entorno local aislado. La semilla crea un curso de Aplicaciones Distribuidas I, una matrícula, los materiales Aula Cóndor y Guía de sistemas distribuidos, y 20 preguntas de referencia. El historial comienza vacío.

### Recorrido para la sustentación

1. Entra como docente y abre **Cursos → Aplicaciones Distribuidas I**. Revisa la matrícula y los dos materiales publicados. Abre **Banco de preguntas**, registra una pregunta, edítala, archívala y restáurala.
2. Abre una ventana privada para la cuenta de estudiante. Comprueba la descarga del material. En **Consultar con IA**, selecciona el curso y pregunta «¿Qué código interno identifica la prueba del Proyecto Aula Cóndor?».
3. Si Ollama responde, compara la salida con el apartado 8 del material. Verifica el fragmento, la versión, el proveedor, el modelo y el tiempo. Abre la consulta desde el historial, registra una valoración y, si corresponde, un reporte de prueba.
4. Regresa a la sesión docente. En **Seguimiento y reportes**, comprueba los indicadores y filtra los reportes pendientes. Revisa el detalle y marca la incidencia como revisada o resuelta.
5. Para observar el caso sin evidencia, prueba con «¿Zircotest 999999 galaxioprueba?». El sistema registra `sin_evidencia` si la recuperación queda vacía. Un error del proveedor se registra por separado.

## Instalación principal con MySQL

Usa esta modalidad para verificar la base relacional del proyecto. Trabaja en una instalación local con MySQL 8, PHP de línea de comandos y las extensiones `pdo_mysql`, `pdo_sqlite`, `mbstring`, `openssl`, `fileinfo`, `curl`, `dom`, `xml` y `tokenizer`. SQLite se utiliza en las pruebas y en el ensayo A/B. Los comandos siguientes se ejecutan desde el directorio que contiene `artisan`.

```powershell
Get-Command php
php -v
php --ini
php -m
```

Si trabajas a partir del código fuente sin `vendor`, instala las versiones fijadas en `composer.lock` mediante `composer install --no-dev --prefer-dist --optimize-autoloader`. Esto requiere Composer y acceso a los paquetes. Al usar el ZIP completo puedes omitir ese paso.

### 1. Base y usuario

Con una cuenta administradora de MySQL crea una base **nueva y vacía**. El comando falla de forma segura si ese nombre ya existe. En ese caso elige otro nombre y actualiza `DB_DATABASE`.

```sql
CREATE DATABASE edumentor_unidad3 CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
```

En el administrador de MySQL crea una cuenta local dedicada, por ejemplo `edu_local`, con una contraseña privada. Limita sus permisos a esa base. Las migraciones necesitan crear y modificar tablas, claves externas e índices. La aplicación ya instalada utiliza lectura, inserción, actualización y eliminación. Evita las cuentas administrativas en `.env`.

### 2. Configuración local

```powershell
if (-not (Test-Path -LiteralPath .env)) { Copy-Item -LiteralPath .env.example -Destination .env }
```

Edita el archivo `.env` y conserva los valores adecuados para tu equipo. Completa `DB_PASSWORD` en privado. Ajusta el puerto si MySQL escucha en otro.

```dotenv
APP_ENV=local
APP_DEBUG=false
APP_URL=http://127.0.0.1:8000
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=edumentor_unidad3
DB_USERNAME=edu_local
DB_PASSWORD=
SESSION_DRIVER=file
CACHE_STORE=file
FILESYSTEM_DISK=local
```

Ejecuta `php artisan key:generate` **solo al crear una instalación con APP_KEY vacía**. En una restauración conserva la clave original. Verifica que `DB_DATABASE` apunta a la base nueva antes de migrar.

```powershell
php artisan config:clear
php artisan migrate --seed
php artisan migrate:status
php artisan route:list
php artisan serve --host=127.0.0.1 --port=8000
```

Entra en [la aplicación con MySQL](http://127.0.0.1:8000/login) con las cuentas de práctica. Para una instalación sin datos de demostración, usa `php artisan migrate` y crea al docente con `php artisan edumentor:create-teacher`. El registro público crea estudiantes. El docente inscribe a cada estudiante desde el curso usando su correo.

En los siguientes arranques basta con iniciar MySQL y ejecutar `php artisan serve --host=127.0.0.1 --port=8000`. Evita volver a cargar las semillas tras editar los datos de demostración. No uses `migrate:fresh` sobre datos que debas conservar.

## Ollama y diagnóstico de IA

La integración local utiliza la API de chat en el mismo equipo que PHP. En la modalidad MySQL revisa estos valores de `.env`.

```dotenv
EDUMENTOR_AI_PROVIDER=ollama
EDUMENTOR_AI_MODEL=llama3.2:3b
EDUMENTOR_AI_ENDPOINT=http://127.0.0.1:11434/api/chat
EDUMENTOR_AI_API_KEY=
EDUMENTOR_RAG_TOP_K=4
```

1. Abre la aplicación local de Ollama. Si utilizas la consola y no hay servicio activo, inicia `ollama serve` en otra ventana.
2. Ejecuta `ollama list` o `Invoke-RestMethod -Uri http://127.0.0.1:11434/api/tags` y comprueba la presencia de `llama3.2:3b`. Si falta y dispones de Internet y espacio, `ollama pull llama3.2:3b` realiza la descarga manual.
3. Tras cambiar `.env`, ejecuta `php artisan config:clear` y reinicia el servidor local. La demostración rápida siempre usa Ollama en el puerto 11434.

| Síntoma | Comprobación |
|---|---|
| PHP ejecuta una versión antigua | Usa `Get-Command php -All` y coloca el directorio de PHP compatible antes de otras instalaciones en el PATH de la terminal. |
| `could not find driver` | Comprueba con `php --ini` qué archivo carga PHP y habilita `pdo_sqlite` o `pdo_mysql`. |
| Error de escritura o vista compilada | Verifica que la cuenta del proceso pueda escribir en `storage` y `bootstrap/cache`. Extrae el ZIP fuera de ubicaciones de solo lectura. |
| HTTP 419 | Vuelve a cargar el formulario e inicia sesión en la misma dirección y puerto. |
| Sin evidencia | Revisa matrícula, curso activo, publicación del material, versión lista y vocabulario de la pregunta. La recuperación es léxica. Un PDF escaneado requiere OCR previo. |
| Error de IA | Comprueba puerto, modelo, memoria y disponibilidad local. La primera carga del modelo puede tardar más. Revisa el registro privado de Laravel. |
| No se muestran valoraciones | Utiliza una consulta respondida de una cuenta de estudiante con matrícula activa. Los indicadores excluyen las consultas del docente. |

El procesamiento admite PDF con texto, TXT y Markdown hasta 5 MB. El indexador acepta de 50 a 100 000 caracteres de texto, genera hasta 100 fragmentos de 180 palabras con solapamiento de 35 y puntúa por coincidencias léxicas. Las referencias del banco de preguntas quedan fuera del índice documental.

### Gemini como alternativa opcional

En una instalación configurada mediante `.env`, selecciona `EDUMENTOR_AI_PROVIDER=gemini` y asigna a `EDUMENTOR_AI_MODEL` un modelo habilitado para tu cuenta. Usa su dirección HTTPS de generación de contenido en `EDUMENTOR_AI_ENDPOINT`, con el formato `https://generativelanguage.googleapis.com/v1beta/models/MODELO:generateContent`. Sustituye `MODELO` por el identificador elegido.

Guarda `EDUMENTOR_AI_API_KEY` únicamente como secreto del servidor. El cliente la envía en la cabecera `x-goog-api-key`. Evita incluirla en direcciones, capturas, documentos, registros y repositorios. El uso de un proveedor externo envía la pregunta y los fragmentos recuperados fuera del equipo. Habilítalo solo con autorización para ese material. La evaluación A/B incluida utiliza Ollama.

## Pruebas reproducibles

```powershell
php tests/verificar_unidad3.php
php tests/verificar_servicios.php
php tests/rendimiento_u3.php
```

El primer script ejecuta **32 casos de integración HTTP** (140 solicitudes internas) con kernel HTTP, sesiones separadas, SQLite en memoria y claves foráneas activas, cubriendo autenticación, Policies, Form Requests, cabeceras de seguridad, cursos, matrícula individual/masiva, materiales, descarga, banco (web + API JSON + CSV/JSON), consultas RAG (abstención, Gemini `Http::fake` y error 429), valoraciones, reportes, seguimiento CSV, Laboratorio A/B y perfil de usuario. El segundo script valida **6 pruebas unitarias** sobre `DocumentIndexer`, `LexicalRetriever`, `RealAiClient`, Policies, Form Requests y modelos Eloquent. Adicionalmente, `tests/Feature/` y `tests/Unit/` contienen suites PHPUnit completas (`phpunit.xml`).

Para la documentación detallada de la arquitectura MVC, la API REST y el despliegue en InfinityFree/GitHub, revisa:
- [Arquitectura MVC y mejoras (U2 → U3)](docs/ARQUITECTURA_Y_MEJORAS.md)
- [Documentación API REST](docs/API_REST.md)
- [Guía de despliegue en InfinityFree y GitHub](docs/DESPLIEGUE_INFINITYFREE.md)
- [Banco de preguntas](docs/BANCO.md) y [Seguimiento docente](docs/SEGUIMIENTO.md)

Para comprobar solamente la recuperación de los 20 casos, ejecuta

```powershell
php experimento/evaluar.php 11434 --solo-recuperacion
```

Para repetir el experimento completo con Ollama disponible, ejecuta

```powershell
php experimento/evaluar.php
```

Se puede especificar otro puerto local como primer argumento. La prueba lee `aula.txt`, `guia.txt` y `casos.json`, crea un índice temporal, precalienta el modelo y alterna el orden de las condiciones por pregunta. A utiliza el modelo sin extractos y B utiliza el mismo modelo con hasta cuatro fragmentos. Son 40 intentos de generación después del precalentamiento. La duración depende del equipo.

Cada corrida completa crea un subdirectorio fechado en `experimento/` con `fragmentos.json`, `configuracion.json` y `respuestas.jsonl`. Comprueba los errores y las terminaciones de cada registro antes de analizarlo. Compara por identificador las respuestas y sus citas con las referencias. El script recoge salidas y tiempos. La revisión de exactitud y sustento requiere examinar el contenido. Conserva por separado cada corrida.

La descripción de la API, los comandos HTTP y los controles de acceso están en [Banco de preguntas](docs/BANCO.md). El flujo de valoración y reporte se explica en [Seguimiento docente](docs/SEGUIMIENTO.md).

## Respaldo y restauración

**Demostración SQLite.** Detén el servidor. Guarda una copia privada de toda la carpeta `storage/demo-unidad3/`, incluida su clave, junto con la versión del código. Para recuperarla, restaura la carpeta completa en una extracción limpia antes del primer arranque y ejecuta el iniciador. Comprueba acceso, matrícula y descarga. Protege esta copia porque contiene documentos y sesiones.

**MySQL.** Pausa temporalmente las escrituras y utiliza una carpeta de respaldo privada fuera del directorio web. El ejemplo de PowerShell solicita la contraseña de MySQL de manera interactiva. Ajusta la cuenta, el puerto y el nombre de la base a tu instalación.

```powershell
$destino = Join-Path (Split-Path -Parent (Get-Location).Path) ("respaldo-edu-" + (Get-Date -Format yyyyMMdd-HHmmss))
New-Item -ItemType Directory -Path $destino
mysqldump --host=127.0.0.1 --port=3306 --user=edu_local --password --single-transaction --no-tablespaces --result-file="$destino/edumentor.sql" edumentor_unidad3
if ($LASTEXITCODE -ne 0) { throw "No se completó el volcado de MySQL" }
Copy-Item -LiteralPath storage/app/private -Destination "$destino/private" -Recurse
```

Conserva también el código, `composer.lock` y la clave original APP_KEY en un almacén de secretos. Prueba la restauración en una instalación independiente. Crea una base vacía con otro nombre, conecta el cliente `mysql` a esa base y ejecuta `SOURCE C:/ruta/privada/edumentor.sql` con la ruta real del respaldo. Restaura el contenido de `private` en `storage/app/private`. Configura la nueva base y la clave original, ejecuta `php artisan config:clear` y `php artisan migrate:status`, y comprueba el historial y las descargas antes de reanudar operaciones.

## Despliegue

Configura Apache o Nginx con **`public/` como única raíz web** y dirige las rutas de la aplicación a `public/index.php`. En Apache habilita las reglas de reescritura incluidas. Usa HTTPS y establece `APP_ENV=production`, `APP_DEBUG=false`, `SESSION_SECURE_COOKIE=true` y la dirección HTTPS real en `APP_URL`. La demo y el servidor de desarrollo se reservan para el equipo local.

Mantén `.env`, claves, documentos, SQLite, resultados experimentales, respaldos y registros fuera del directorio público y de cualquier ZIP compartido tras el uso. Concede escritura a la cuenta del servidor únicamente donde sea necesaria. Mantén los documentos en el disco privado y las descargas bajo el controlador autenticado. Evita exponer el puerto 11434 a Internet.

En una base nueva de producción ejecuta `php artisan migrate --force` sin semilla de demostración y crea una cuenta docente propia desde la consola. Revisa el acceso por roles, las restricciones de carga, los límites de solicitudes, el estado del proveedor y la recuperación de respaldos antes de habilitar usuarios reales.

### Registro RNF-07

El segundo script mide la generación de la primera página de cursos y materiales en el servidor local. Crea 50 registros de cada clase en memoria y mide diez solicitudes por ruta después de calentar la vista. Los tiempos del navegador y de la IA se comprueban por separado.
