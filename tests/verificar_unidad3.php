<?php
/**
 * Ejecutar desde la raíz del proyecto con php tests/verificar_unidad3.php.
 * Kernel HTTP de Laravel, sesiones independientes, SQLite en memoria y TXT temporales.
 * Los datos son sintéticos. Este programa no mide la calidad de un modelo de IA.
 */
declare(strict_types=1);

use App\Models\Usuario;
use App\Services\LexicalRetriever;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Foundation\Bootstrap\LoadConfiguration;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Http;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\HttpFoundation\StreamedResponse;

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
if (!extension_loaded('pdo_sqlite') || !extension_loaded('fileinfo') || !extension_loaded('mbstring')) {
    fwrite(STDERR, "Se requieren las extensiones pdo_sqlite, fileinfo y mbstring.\n");
    exit(1);
}
$raiz = dirname(__DIR__);
require $raiz.'/vendor/autoload.php';

final class VerificacionFallida extends RuntimeException {}

function comprobar(bool $condicion, string $motivo): void
{
    if (!$condicion) {
        throw new VerificacionFallida($motivo);
    }
}

/** Un navegador por actor. Conserva la cookie cifrada sin exponerla en la salida. */
final class NavegadorU3
{
    private array $cookies = [];
    private string $csrf = '';
    public static array $estados = [];
    public static int $peticiones = 0;

    public function __construct(private Kernel $kernel, private int $numero) {}

    public function enviar(string $metodo, string $ruta, int $esperado, array $datos = [],
        array $archivos = [], bool $token = true): Response
    {
        // Restablecer los objetos presentes en una misma ejecución CLI. Los datos
        // de cada sesión vuelven a cargarse con la cookie de su propio navegador.
        app('auth')->forgetGuards();
        app('session.store')->flush();
        $servidor = ['REMOTE_ADDR' => '192.0.2.'.$this->numero, 'HTTP_ACCEPT' => 'application/json'];
        if ($metodo !== 'GET' && $token) {
            $servidor['HTTP_X_CSRF_TOKEN'] = $this->csrf;
        }
        $json = null;
        if (str_starts_with($ruta, '/api/') && $datos !== []) {
            $servidor['CONTENT_TYPE'] = 'application/json';
            $json = json_encode($datos, JSON_THROW_ON_ERROR);
            $datos = [];
        }
        $solicitud = Request::create('http://localhost'.$ruta, $metodo, $datos,
            $this->cookies, $archivos, $servidor, $json);
        $respuesta = $this->kernel->handle($solicitud);
        foreach ($respuesta->headers->getCookies() as $cookie) {
            if ($cookie->getName() === config('session.cookie')) {
                $this->cookies[$cookie->getName()] = $cookie->getValue();
                $this->csrf = (string) app('session.store')->token();
            }
        }
        $this->kernel->terminate($solicitud, $respuesta);
        $real = $respuesta->getStatusCode();
        self::$estados[] = $real;
        ++self::$peticiones;
        comprobar($real === $esperado, "$metodo $ruta devolvió HTTP $real. Se esperaba $esperado.");
        return $respuesta;
    }

    public function leer(string $ruta, int $estado = 200): string
    {
        return (string) $this->enviar('GET', $ruta, $estado)->getContent();
    }

    public function iniciar(string $correo, string $clave): void
    {
        $this->leer('/login');
        $this->enviar('POST', '/login', 302, ['correo' => $correo, 'password' => $clave]);
        $this->leer('/panel');
    }
}

function registrar(int $id, string $rf, string $descripcion): void
{
    $codigos = implode(', ', NavegadorU3::$estados);
    printf("U3-%02d | OK | %s | %s | HTTP %s\n", $id, $rf, $descripcion, $codigos);
    NavegadorU3::$estados = [];
}

function archivoU3(string $temporal, string $nombre, string $contenido): UploadedFile
{
    $ruta = $temporal.'/'.$nombre;
    comprobar(file_put_contents($ruta, $contenido) === strlen($contenido), 'No se pudo crear el archivo temporal.');
    return new UploadedFile($ruta, $nombre, 'text/plain', UPLOAD_ERR_OK, true);
}

$baseTmp = rtrim(sys_get_temp_dir(), '/\\');
$probe = $baseTmp.DIRECTORY_SEPARATOR.'edu-probe-'.bin2hex(random_bytes(4));
if (@file_put_contents($probe, 'ok') === false || !is_readable($probe)) {
    $baseTmp = $raiz.DIRECTORY_SEPARATOR.'storage'.DIRECTORY_SEPARATOR.'framework'.DIRECTORY_SEPARATOR.'testing';
    if (!is_dir($baseTmp)) {
        mkdir($baseTmp, 0700, true);
    }
} else {
    @unlink($probe);
}
$temporal = $baseTmp.DIRECTORY_SEPARATOR.'edu-u3-'.bin2hex(random_bytes(12));
if (!mkdir($temporal, 0700, true)) {
    fwrite(STDERR, "No se pudo preparar el directorio temporal.\n");
    exit(1);
}
$codigoSalida = 1;
$id = 0;
try {
    foreach (['framework/views', 'framework/sessions', 'framework/cache/data', 'app/private', 'logs'] as $dir) {
        mkdir($temporal.'/'.$dir, 0700, true);
    }
    // No se usa APP_ENV=testing para que Laravel compruebe el token CSRF.
    $entorno = [
        'APP_ENV' => 'integracion', 'APP_KEY' => 'base64:'.base64_encode(random_bytes(32)),
        'APP_URL' => 'http://localhost', 'APP_DEBUG' => 'false', 'APP_PREVIOUS_KEYS' => '',
        'APP_CONFIG_CACHE' => $temporal.'/config.php', 'APP_ROUTES_CACHE' => $temporal.'/routes.php',
        'APP_EVENTS_CACHE' => $temporal.'/events.php', 'VIEW_COMPILED_PATH' => $temporal.'/framework/views',
        'DB_CONNECTION' => 'sqlite', 'DB_DATABASE' => ':memory:', 'DB_URL' => '',
        'CACHE_STORE' => 'array', 'SESSION_DRIVER' => 'array', 'LOG_CHANNEL' => 'null',
        'QUEUE_CONNECTION' => 'sync', 'FILESYSTEM_DISK' => 'local', 'BCRYPT_ROUNDS' => '4',
    ];
    foreach ($entorno as $k => $v) {
        $_ENV[$k] = $_SERVER[$k] = $v;
        putenv($k.'='.$v);
    }
    $app = require $raiz.'/bootstrap/app.php';
    $app->useEnvironmentPath($temporal);
    $app->useStoragePath($temporal);
    $app->afterBootstrapping(LoadConfiguration::class, function ($app) use ($temporal) {
        $app['config']->set([
            'database.default' => 'sqlite',
            'database.connections' => ['sqlite' => [
                'driver' => 'sqlite', 'database' => ':memory:', 'prefix' => '', 'foreign_key_constraints' => true,
            ]],
            'filesystems.disks.local.root' => $temporal.'/app/private',
            'services.edumentor_ai' => ['provider' => 'deshabilitado', 'top_k' => 4],
        ]);
    });
    $kernel = $app->make(Kernel::class);
    $kernel->bootstrap();
    Http::preventStrayRequests();
    comprobar(DB::getDriverName() === 'sqlite' && DB::connection()->getDatabaseName() === ':memory:'
        && DB::selectOne('PRAGMA database_list')->file === '', 'Se requiere SQLite en memoria.');
    comprobar((int) DB::selectOne('PRAGMA foreign_keys')->foreign_keys === 1, 'Se requieren claves foráneas.');
    comprobar(config('filesystems.disks.local.root') === $temporal.'/app/private', 'Almacenamiento no aislado.');
    foreach (glob($raiz.'/database/migrations/*.php') as $migracion) {
        (require $migracion)->up();
    }
    echo "EduMentor RAG | Integración de la Unidad III | ".date('c')."\n";
    echo 'PHP '.PHP_VERSION.' | Laravel '.$app->version().' | SQLite '.DB::scalar('select sqlite_version()')." en memoria | Claves foráneas activas\n";
    echo "Datos sintéticos. Las solicitudes pasan por el kernel HTTP local. No se llama a servicios de IA.\n";
    echo "La respuesta y la cita de U3-18 son registros de prueba para verificar permisos y seguimiento.\n\n";

    $doc = new NavegadorU3($kernel, 1);
    $otroDoc = new NavegadorU3($kernel, 2);
    $alumno = new NavegadorU3($kernel, 3);
    $otro = new NavegadorU3($kernel, 4);
    $clave = 'T9'.bin2hex(random_bytes(18));
    foreach (['titular' => 'docente', 'secundario' => 'docente', 'externo' => 'estudiante'] as $nombre => $rol) {
        Usuario::create(['nombres' => ucfirst($nombre), 'apellidos' => 'Prueba', 'rol' => $rol,
            'correo' => $nombre.'@example.test', 'estado' => 'activo', 'password_hash' => $clave]);
    }

    $id = 1;
    $alumno->leer('/login');
    $alumno->leer('/api/cursos/1/preguntas', 401);
    $registro = ['nombres' => 'Estudiante', 'apellidos' => 'Prueba', 'correo' => 'alumno@example.test',
        'password' => $clave, 'password_confirmation' => $clave, 'rol' => 'docente'];
    $alumno->enviar('POST', '/registro', 302, $registro);
    $estudiante = Usuario::where('correo', $registro['correo'])->firstOrFail();
    comprobar($estudiante->rol === 'estudiante', 'El registro debe asignar el rol estudiante.');
    $otro->leer('/registro');
    $otro->enviar('POST', '/registro', 422, $registro);
    registrar($id, 'RF-01/02', 'Registro público, rol asignado por el servidor y correo único');

    $id = 2;
    $doc->iniciar('titular@example.test', $clave);
    $otroDoc->iniciar('secundario@example.test', $clave);
    $otro->iniciar('externo@example.test', $clave);
    $alumno->leer('/panel');
    registrar($id, 'RF-02', 'Inicio de sesión y cuatro sesiones independientes');

    $id = 3;
    $curso = ['codigo' => 'U3-A', 'nombre' => 'Taller de prueba', 'estado' => 'activo'];
    $alumno->enviar('POST', '/cursos', 403, $curso);
    comprobar(DB::table('cursos')->count() === 0, 'Se registró un curso sin permiso.');
    $otro->enviar('POST', '/logout', 302);
    $otro->leer('/panel', 401);
    $otro->iniciar('externo@example.test', $clave);
    registrar($id, 'RF-02/03', 'Restricción por rol, cierre de sesión y nuevo ingreso');

    $id = 4;
    $doc->enviar('POST', '/cursos', 302, $curso);
    $c = DB::table('cursos')->where('codigo', 'U3-A')->value('id');
    $doc->enviar('POST', '/cursos', 422, $curso);
    $curso['nombre'] = 'Taller revisado';
    $doc->enviar('PUT', "/cursos/$c", 302, $curso);
    comprobar(str_contains($doc->leer('/cursos'), $curso['nombre']), 'El listado no refleja el cambio.');
    $doc->enviar('POST', '/cursos', 302, array_replace($curso, ['codigo' => 'U3-B', 'nombre' => 'Segundo taller']));
    $b = DB::table('cursos')->where('codigo', 'U3-B')->value('id');
    registrar($id, 'RF-03', 'Alta, código duplicado, edición y listado persistente de cursos');

    $id = 5;
    $otroDoc->enviar('PUT', "/cursos/$c", 403, $curso);
    $otroDoc->enviar('DELETE', "/cursos/$c", 403);
    $alumno->leer("/cursos/$c", 403);
    $otro->leer("/cursos/$c", 403);
    registrar($id, 'RF-02/04', 'Titularidad docente y bloqueo de usuarios sin matrícula');

    $id = 6;
    $matricula = ['correo' => $estudiante->correo];
    $doc->enviar('POST', "/cursos/$c/inscripciones", 302, $matricula);
    $doc->enviar('POST', "/cursos/$c/inscripciones", 302, $matricula);
    $alumno->leer("/cursos/$c");
    comprobar(DB::table('inscripciones')->where('estado', 'activa')->count() === 1, 'Matrícula duplicada.');
    registrar($id, 'RF-04', 'Matrícula activa sin duplicados y acceso al curso');

    $id = 7;
    $material = ['curso_id' => $c, 'titulo' => 'Guía sintética del taller', 'tipo' => 'guia', 'estado' => 'borrador'];
    $doc->enviar('POST', '/materiales', 302, $material);
    $m = DB::table('materiales')->value('id');
    $alumno->leer("/materiales/$m", 403);
    comprobar(!str_contains($alumno->leer('/materiales'), $material['titulo']), 'El borrador está visible.');
    registrar($id, 'RF-05/08', 'Alta de material y ocultación del borrador al estudiante');

    $id = 8;
    $ruta = "/materiales/$m/documentos";
    $doc->enviar('POST', $ruta, 422, [], ['documento' => archivoU3($temporal, 'corto.txt', 'Texto breve')]);
    $texto1 = implode(' ', array_map(fn ($i) => 'termino'.str_pad((string) $i, 3, '0', STR_PAD_LEFT), range(1, 220)));
    $texto2 = 'El laboratorio de fotogrametría utiliza imágenes aéreas para reconstruir su modelo del terreno.';
    foreach (['version1.txt' => $texto1, 'version2.txt' => $texto2] as $nombre => $texto) {
        $doc->enviar('POST', $ruta, 302, [], ['documento' => archivoU3($temporal, $nombre, $texto)]);
    }
    $versiones = DB::table('versiones_material')->orderBy('numero_version')->get();
    comprobar($versiones->pluck('numero_version')->all() === [1, 2], 'Error en la secuencia de versiones.');
    $partes = DB::table('fragmentos')->where('version_id', $versiones[0]->id)->orderBy('orden')->pluck('texto');
    comprobar($partes->count() === 2 && count(explode(' ', $partes[0])) === 180
        && array_slice(explode(' ', $partes[0]), -35) === array_slice(explode(' ', $partes[1]), 0, 35),
        'Los fragmentos no conservan las 35 palabras de solapamiento.');
    $v = $versiones[1]->id;
    $descarga = "/documentos/$v/descargar";
    $alumno->leer($descarga, 403);
    $buscador = app(LexicalRetriever::class);
    comprobar($buscador->search($c, 'fotogrametría')->isEmpty(), 'Se recuperó un borrador.');
    registrar($id, 'RF-06/07', 'TXT corto rechazado, dos versiones privadas y solapamiento de 35 palabras');

    $id = 9;
    $material['estado'] = 'publicado';
    $doc->enviar('PUT', "/materiales/$m", 302, $material);
    comprobar(str_contains($alumno->leer('/materiales'), $material['titulo']), 'No aparece el material publicado.');
    $alumno->leer("/materiales/$m");
    $archivo = $alumno->enviar('GET', $descarga, 200);
    comprobar($archivo instanceof StreamedResponse, 'No se recibió una descarga.');
    ob_start();
    $archivo->sendContent();
    $bytes = ob_get_clean();
    comprobar($bytes === $texto2, 'El archivo descargado no coincide con el TXT enviado.');
    registrar($id, 'RF-05/06/08', 'Publicación y descarga idéntica a la segunda versión');

    $id = 10;
    $otro->leer($descarga, 403);
    $otroDoc->leer($descarga, 403);
    $otroDoc->enviar('PUT', "/materiales/$m", 403, $material);
    $alumno->enviar('POST', $ruta, 403);
    registrar($id, 'RF-02/06/08', 'Descarga y modificación privadas frente a otros usuarios');

    $id = 11;
    $api = "/api/cursos/$c/preguntas";
    $web = "/cursos/$c/banco";
    $pregunta = ['enunciado' => '¿Qué estudia la fotogrametría?', 'respuesta_referencia' => 'Referencia sintética.'];
    $doc->leer($web);
    $doc->leer("$web/crear");
    $doc->enviar('POST', $api, 419, $pregunta, [], false);
    $doc->enviar('POST', $api, 422, ['enunciado' => 'Corta']);
    $doc->enviar('POST', $api, 422, $pregunta + ['curso_id' => $b]);
    comprobar(DB::table('preguntas_banco')->count() === 0, 'Una solicitud rechazada creó una pregunta.');
    registrar($id, 'RF-09/RNF-01', 'Formularios, CSRF, longitud y asignación protegida del curso');

    $id = 12;
    $alta = $doc->enviar('POST', $api, 201, $pregunta);
    $p = json_decode($alta->getContent(), true, 512, JSON_THROW_ON_ERROR)['data']['id'];
    comprobar(str_contains($doc->leer($web), $pregunta['enunciado']), 'La vista del banco no muestra la pregunta.');
    $detalle = json_decode($doc->leer("$api/$p"), true)['data'];
    comprobar($detalle['curso_id'] === $c && $detalle['estado'] === 'activa'
        && $detalle['respuesta_referencia'] === $pregunta['respuesta_referencia'], 'Alta incompleta.');
    registrar($id, 'RF-09/10', 'Creación JSON, consulta individual y listado en Blade');

    $id = 13;
    $alumno->leer($api, 403);
    $otroDoc->leer($web, 403);
    $otroDoc->enviar('DELETE', "$api/$p", 403);
    $doc->leer("/api/cursos/$b/preguntas/$p", 404);
    comprobar(json_decode($doc->leer("/api/cursos/$b/preguntas"), true)['total'] === 0, 'Cruce entre bancos.');
    registrar($id, 'RF-02/10', 'Aislamiento del banco por rol, titular y curso');

    $id = 14;
    $doc->leer("$web/$p/editar");
    $pregunta['enunciado'] = '¿Qué significa la expresión <muestra> en el taller?';
    $doc->enviar('PUT', "$api/$p", 200, $pregunta);
    $html = $doc->leer($web);
    comprobar(str_contains($html, '&lt;muestra&gt;') && !str_contains($html, '<muestra>'), 'No se escapó el texto.');
    comprobar(json_decode($doc->leer("$api?buscar=muestra"), true)['total'] === 1, 'Filtro incorrecto.');
    registrar($id, 'RF-10/RNF-01', 'Edición, búsqueda y escape de texto en HTML');

    $id = 15;
    $doc->enviar('DELETE', "$api/$p", 200);
    comprobar(json_decode($doc->leer("$api?estado=activa"), true)['total'] === 0, 'El filtro incluye archivadas.');
    $doc->enviar('PUT', "$api/$p", 409, $pregunta);
    $doc->enviar('PATCH', "$api/$p/restaurar", 200);
    comprobar(DB::table('preguntas_banco')->where('id', $p)->value('estado') === 'activa', 'Falló la restauración.');
    registrar($id, 'RF-10', 'Archivo, filtro por estado, bloqueo de edición y restauración');

    $id = 16;
    $fuentes = $buscador->search($c, 'fotogrametría');
    comprobar($fuentes->isNotEmpty() && $fuentes->first()->version_id === $v
        && $buscador->search($b, 'fotogrametría')->isEmpty(), 'No se aisló la recuperación por curso.');
    $alumno->enviar('POST', '/consultas', 403, ['curso_id' => $b, 'pregunta' => '¿Qué es la fotogrametría?']);
    comprobar(DB::table('consultas')->count() === 0, 'Se registró una consulta en un curso ajeno.');
    registrar($id, 'RF-11/12', 'Recuperación léxica del curso y exclusión de otro curso');

    $id = 17;
    $sin = ['curso_id' => $c, 'pregunta' => '¿Cuándo florecen las orquídeas?'];
    $alumno->enviar('POST', '/consultas', 302, $sin);
    $sinFuente = DB::table('consultas')->first();
    comprobar($sinFuente->estado === 'sin_evidencia' && $sinFuente->respuesta === null
        && $sinFuente->proveedor_ia === null && $sinFuente->duracion_ms !== null
        && DB::table('consulta_fuentes')->count() === 0, 'Resultado sin evidencia incorrecto.');
    $alumno->leer('/consultas/'.$sinFuente->id);
    $alumno->enviar('PUT', '/consultas/'.$sinFuente->id.'/valoracion', 422, ['utilidad' => 'util']);
    registrar($id, 'RF-11/14/16', 'Registro sin evidencia, sin respuesta ni fuentes, y bloqueo de valoración');

    $id = 18;
    // Fixture explícita para probar permisos, representación y retroalimentación.
    // Nunca se atribuye esta fila a un proveedor ni se calcula rendimiento de IA.
    $marca = 'Pregunta sintética de control del historial';
    $q = DB::table('consultas')->insertGetId(['curso_id' => $c, 'estudiante_id' => $estudiante->id,
        'pregunta' => $marca, 'respuesta' => 'Dato sintético para comprobar la interfaz, sin generación de IA.',
        'estado' => 'respondida', 'respondido_en' => now()]);
    DB::table('consulta_fuentes')->insert(['consulta_id' => $q, 'fragmento_id' => $fuentes->first()->id,
        'orden_fuente' => 1, 'extracto_utilizado' => $texto2]);
    $detalle = $alumno->leer("/consultas/$q");
    comprobar(str_contains($detalle, $texto2) && str_contains($detalle, $material['titulo'])
        && str_contains($alumno->leer('/consultas'), $marca) && !str_contains($otro->leer('/consultas'), $marca),
        'Falló la visualización de la cita o el aislamiento del historial.');
    $otro->leer("/consultas/$q", 403);
    $doc->leer("/consultas/$q", 403);
    registrar($id, 'RF-15/20', 'Historial propio y presentación de la cita sintética con acceso restringido');

    $id = 19;
    $opinar = "/consultas/$q/valoracion";
    $otro->enviar('PUT', $opinar, 403, ['utilidad' => 'util']);
    $alumno->enviar('PUT', $opinar, 422, ['utilidad' => 'invalida']);
    $alumno->enviar('PUT', $opinar, 302, ['utilidad' => 'parcialmente_util']);
    $alumno->enviar('PUT', $opinar, 302, ['utilidad' => 'util', 'comentario' => 'Opinión sintética de control.']);
    comprobar(DB::table('valoraciones')->count() === 1 && DB::table('valoraciones')->value('utilidad') === 'util',
        'La modificación debe conservar una única valoración.');
    registrar($id, 'RF-17', 'Validación, titularidad y actualización de una sola valoración');

    $id = 20;
    $reportar = "/consultas/$q/reportes";
    $datos = ['motivo' => 'informacion_incompleta', 'detalle' => 'Caso de prueba de contacto@example.test.'];
    $otro->enviar('POST', $reportar, 403, $datos);
    $alumno->enviar('POST', $reportar, 422, ['motivo' => 'invalido']);
    $alumno->enviar('POST', $reportar, 302, $datos);
    $alumno->enviar('POST', $reportar, 422, $datos);
    $r = DB::table('reportes')->value('id');
    comprobar(DB::table('reportes')->count() === 1 && DB::table('reportes')->value('estado') === 'pendiente',
        'Debe existir un único reporte pendiente.');
    registrar($id, 'RF-18', 'Reporte válido, motivo controlado y rechazo de duplicados abiertos');

    $id = 21;
    $seguimiento = "/cursos/$c/seguimiento";
    $panel = $doc->leer($seguimiento);
    comprobar(str_contains($panel, 'Opinión sintética de control.') && str_contains($panel, $marca)
        && str_contains($panel, '100,0 %') && str_contains($panel, '[dato omitido]')
        && !str_contains($panel, 'contacto@example.test') && str_contains($panel, '<p>Consultas</p><strong>2</strong>'),
        'El panel no refleja los totales, el comentario o la ocultación del correo sintético.');
    comprobar(!str_contains($doc->leer("/cursos/$b/seguimiento"), $marca), 'El panel mezcla cursos.');
    registrar($id, 'RF-19/21/22', 'Indicadores del curso, preguntas, comentarios y ocultación del correo sintético');

    $id = 22;
    $revisar = "/cursos/$c/reportes/$r";
    $otroDoc->leer($seguimiento, 403);
    $alumno->leer($seguimiento, 403);
    $otroDoc->enviar('PATCH', $revisar, 403, ['estado' => 'resuelto']);
    $doc->enviar('PATCH', "/cursos/$b/reportes/$r", 404, ['estado' => 'resuelto']);
    comprobar(DB::table('reportes')->value('estado') === 'pendiente', 'Se modificó un reporte ajeno.');
    registrar($id, 'RF-02/23', 'Seguimiento restringido al titular y reporte aislado por curso');

    $id = 23;
    $doc->enviar('PATCH', $revisar, 302, ['estado' => 'revisado']);
    comprobar(str_contains($doc->leer("$seguimiento?estado=revisado"), 'Caso de prueba'), 'Filtro de revisión incorrecto.');
    $doc->enviar('PATCH', $revisar, 302, ['estado' => 'resuelto']);
    $doc->enviar('PATCH', $revisar, 422, ['estado' => 'revisado']);
    comprobar(DB::table('reportes')->value('estado') === 'resuelto'
        && !str_contains($doc->leer("$seguimiento?estado=pendiente"), 'Caso de prueba'), 'Cierre de reporte incorrecto.');
    registrar($id, 'RF-23', 'Revisión, filtros, resolución y bloqueo de reapertura');

    $id = 24;
    $doc->enviar('DELETE', "/cursos/$c/inscripciones/{$estudiante->id}", 302);
    $alumno->leer($descarga, 403);
    $alumno->leer("/consultas/$q", 403);
    $alumno->enviar('PUT', $opinar, 403, ['utilidad' => 'no_util']);
    comprobar(!str_contains($alumno->leer('/consultas'), $marca), 'El historial conserva un curso sin matrícula.');
    $doc->enviar('POST', "/cursos/$c/inscripciones", 302, $matricula);
    $alumno->leer("/consultas/$q");
    registrar($id, 'RF-04/17/20', 'Baja y reactivación de matrícula con revocación de permisos');

    $id = 25;
    $doc->enviar('DELETE', "/materiales/$m", 302);
    $alumno->leer($descarga, 403);
    $alumno->leer("/consultas/$q", 403);
    comprobar($buscador->search($c, 'fotogrametría')->isEmpty() && DB::table('versiones_material')->count() === 2
        && DB::table('consulta_fuentes')->count() === 1, 'Archivo de material o conservación de versiones incorrectos.');
    $doc->enviar('DELETE', "/cursos/$b", 302);
    $doc->enviar('DELETE', "/cursos/$c", 302);
    $doc->leer($web);
    $doc->enviar('POST', $api, 409, $pregunta);
    comprobar(!DB::table('cursos')->where('id', $b)->exists()
        && DB::table('cursos')->where('id', $c)->value('estado') === 'archivado'
        && DB::table('preguntas_banco')->count() === 1, 'No se respetaron las dependencias al eliminar cursos.');
    registrar($id, 'RF-03/08/10/12', 'Archivo con dependencias, banco de solo lectura y eliminación de curso vacío');

    // Reactivar curso y material para las pruebas extendidas de arquitectura, Laboratorio A/B, CSV y perfil
    $doc->enviar('PUT', "/cursos/$c", 302, $curso);
    $doc->enviar('PATCH', "/materiales/$m/estado", 302, ['estado' => 'publicado']);

    $id = 26;
    $respLogin = $alumno->enviar('GET', '/panel', 200);
    comprobar($respLogin->headers->get('X-Content-Type-Options') === 'nosniff'
        && $respLogin->headers->get('X-Frame-Options') === 'SAMEORIGIN'
        && $respLogin->headers->get('Referrer-Policy') === 'strict-origin-when-cross-origin',
        'Faltan cabeceras HTTP de seguridad.');
    $cursoModel = \App\Models\Curso::findOrFail($c);
    $docModel = Usuario::where('correo', 'titular@example.test')->firstOrFail();
    $otroDocModel = Usuario::where('correo', 'secundario@example.test')->firstOrFail();
    comprobar(\Illuminate\Support\Facades\Gate::forUser($docModel)->allows('update', $cursoModel)
        && !\Illuminate\Support\Facades\Gate::forUser($otroDocModel)->allows('update', $cursoModel)
        && \Illuminate\Support\Facades\Gate::forUser($estudiante)->allows('view', $cursoModel),
        'Las Policies de Laravel no resolvieron los permisos esperados.');
    registrar($id, 'RNF-01/MVC', 'Cabeceras HTTP de seguridad, Policies registradas y cambio rápido de estado');

    $id = 27;
    $csvBanco = $doc->enviar('GET', "/cursos/$c/banco/exportar", 200);
    comprobar(str_contains((string) $csvBanco->headers->get('Content-Type'), 'text/csv'), 'Exportación CSV de banco inválida.');
    $alumno->leer("/cursos/$c/banco/exportar", 403);
    $jsonImport = json_encode([
        ['pregunta' => '¿Cómo reconstruye el terreno la fotogrametría aérea?', 'referencia' => 'Mediante imágenes aéreas.'],
    ], JSON_THROW_ON_ERROR);
    $doc->enviar('POST', "/cursos/$c/banco/importar", 302, [], ['archivo' => archivoU3($temporal, 'lote.json', $jsonImport)]);
    comprobar(DB::table('preguntas_banco')->where('curso_id', $c)->count() === 2, 'La importación JSON no creó la pregunta.');
    registrar($id, 'RF-09/10', 'Exportación CSV e importación JSON del banco de preguntas');

    $id = 28;
    $csvSeg = $doc->enviar('GET', "/cursos/$c/seguimiento/exportar", 200);
    comprobar(str_contains((string) $csvSeg->headers->get('Content-Type'), 'text/csv'), 'Exportación CSV de seguimiento inválida.');
    $alumno->leer("/cursos/$c/seguimiento/exportar", 403);
    $otroDoc->leer("/cursos/$c/seguimiento/exportar", 403);
    registrar($id, 'RF-19/22', 'Exportación CSV anonimizada de seguimiento docente y aislamiento');

    $id = 29;
    $doc->leer("/cursos/$c/laboratorio-ab");
    $alumno->leer("/cursos/$c/laboratorio-ab", 403);
    $otroDoc->leer("/cursos/$c/laboratorio-ab", 403);
    $htmlSoloRec = (string) $doc->enviar('POST', "/cursos/$c/laboratorio-ab", 200, [
        'pregunta' => '¿Para qué utiliza imágenes aéreas la fotogrametría?',
        'modo' => 'solo_recuperacion',
    ])->getContent();
    comprobar(str_contains($htmlSoloRec, 'Score BM25:') && str_contains($htmlSoloRec, '<mark class="hl">'),
        'El Laboratorio A/B no mostró el score BM25 ni el resaltado de evidencia.');
    $doc->leer('/diagnostico-ia');
    $alumno->leer('/diagnostico-ia', 403);
    registrar($id, 'IA-AB/RF-12', 'Laboratorio A/B docente (recuperación BM25 con resaltado) y diagnóstico IA');

    $id = 30;
    config()->set('services.edumentor_ai', [
        'provider' => 'gemini',
        'model' => 'gemini-2.5-flash',
        'endpoint' => 'https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent',
        'api_key' => 'CLAVE_SINTETICA_TEST',
        'top_k' => 4,
        'timeout' => 30,
    ]);
    Http::fake([
        'generativelanguage.googleapis.com/*' => Http::sequence()
            ->push(['candidates' => [['content' => ['parts' => [['text' => 'La fotogrametría reconstruye modelos del terreno con imágenes aéreas [1].']]]]]], 200)
            ->push(['error' => 'quota'], 429),
    ]);
    $alumno->enviar('POST', '/consultas', 302, ['curso_id' => $c, 'pregunta' => '¿Cómo funciona el laboratorio de fotogrametría?']);
    $ultimaOk = DB::table('consultas')->orderByDesc('id')->first();
    comprobar($ultimaOk->estado === 'respondida' && $ultimaOk->proveedor_ia === 'Google Gemini API'
        && $ultimaOk->modelo_ia === 'gemini-2.5-flash' && str_contains((string) $ultimaOk->respuesta, '[1]'),
        'La consulta RAG con proveedor Gemini simulado no persistió citas ni metadatos.');
    $vistaOk = $alumno->leer('/consultas/'.$ultimaOk->id);
    comprobar(str_contains($vistaOk, 'cite-chip') && str_contains($vistaOk, 'fuente-1'), 'Las citas interactivas no se renderizaron.');
    $alumno->enviar('POST', '/consultas', 302, ['curso_id' => $c, 'pregunta' => '¿Qué reconstruye la fotogrametría con imágenes?']);
    $ultimaErr = DB::table('consultas')->orderByDesc('id')->first();
    comprobar($ultimaErr->estado === 'error' && $ultimaErr->respuesta === null
        && str_contains((string) $ultimaErr->detalle_error, '429')
        && !str_contains((string) $ultimaErr->detalle_error, 'CLAVE_SINTETICA_TEST'),
        'El manejo de error HTTP 429 no registró estado error limpio sin secretos.');
    registrar($id, 'RF-13/14/16', 'Pipeline RAG Gemini (citas interactivas, metadatos y manejo de error 429 sin secretos)');

    $id = 31;
    $alumno->leer('/perfil');
    $alumno->enviar('PUT', '/perfil', 302, ['nombres' => 'Estudiante Actualizado', 'apellidos' => 'Prueba UNS']);
    comprobar(Usuario::findOrFail($estudiante->id)->nombres === 'Estudiante Actualizado', 'No se actualizó el perfil.');
    $alumno->enviar('PUT', '/perfil/password', 422, [
        'current_password' => 'ClaveIncorrecta99',
        'password' => 'NuevaClave2027ok',
        'password_confirmation' => 'NuevaClave2027ok',
    ]);
    $nuevaClave = 'N9'.bin2hex(random_bytes(16));
    $alumno->enviar('PUT', '/perfil/password', 302, [
        'current_password' => $clave,
        'password' => $nuevaClave,
        'password_confirmation' => $nuevaClave,
    ]);
    $alumno->enviar('POST', '/logout', 302);
    $alumno->iniciar('alumno@example.test', $nuevaClave);
    registrar($id, 'RF-01/02', 'Gestión de perfil, validación de contraseña actual y rotación de contraseña');

    $id = 32;
    $doc->enviar('POST', "/cursos/$c/inscripciones", 302, ['correos' => "externo@example.test\nnoexiste@example.test"]);
    comprobar(DB::table('inscripciones')->where('curso_id', $c)->where('estado', 'activa')->count() === 2,
        'La inscripción masiva no activó al estudiante válido.');
    $doc->enviar('DELETE', "/cursos/$c/inscripciones/".Usuario::where('correo', 'externo@example.test')->value('id'), 302);
    $doc->enviar('PATCH', "/cursos/$c/inscripciones/".Usuario::where('correo', 'externo@example.test')->value('id').'/reactivar', 302);
    comprobar(DB::table('inscripciones')->where('curso_id', $c)->where('estado', 'activa')->count() === 2,
        'No se pudo reactivar la inscripción en un clic.');
    registrar($id, 'RF-04', 'Inscripción masiva por lote y reactivación directa de matrícula');

    echo "\nResultado: $id de $id casos conformes. ".NavegadorU3::$peticiones." solicitudes HTTP internas.\n";
    echo "Alcance: SQLite en memoria + Policies + FormRequests + Laboratorio A/B + CSV + Perfil + Gemini Http::fake.\n";
    $codigoSalida = 0;
} catch (Throwable $error) {
    // Evitar que una excepción de infraestructura revele credenciales, cookies o rutas completas.
    $razon = $error instanceof VerificacionFallida ? $error->getMessage() :
        get_class($error).' en '.basename($error->getFile()).' (línea '.$error->getLine().')';
    printf("U3-%02d | FALLO | %s\n", $id, $razon);
    echo "Ejecución detenida. Los casos posteriores no fueron verificados.\n";
} finally {
    $destino = realpath($temporal);
    if ($destino !== false && is_dir($destino) && !is_link($temporal)
        && preg_match('/^edu-u3-[a-f0-9]{24}$/D', basename($destino))) {
        (new Filesystem())->deleteDirectory($destino);
    }
}
exit($codigoSalida);
