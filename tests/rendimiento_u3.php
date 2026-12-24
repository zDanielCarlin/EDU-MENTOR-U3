<?php
/**
 * Ejecutar desde la raíz del proyecto con php tests/rendimiento_u3.php.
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

    $doc = new NavegadorU3($kernel,1);
    $clave = 'T9'.bin2hex(random_bytes(18));
    $u=Usuario::create(['nombres'=>'Titular','apellidos'=>'Prueba','rol'=>'docente',
        'correo'=>'titular@example.test','estado'=>'activo','password_hash'=>$clave]);
    for ($i=1;$i<=50;$i++){
        $curso=DB::table('cursos')->insertGetId(['codigo'=>'ACT-'.$i,'nombre'=>'Asignatura de prueba '.$i,'docente_id'=>$u->id]);
        DB::table('materiales')->insert(['titulo'=>'Guía de prueba '.$i,'curso_id'=>$curso,'registrado_por'=>$u->id,'estado'=>'publicado']);
    }
    $doc->iniciar('titular@example.test',$clave);
    echo "EduMentor RNF-07 ".date('c').". PHP ".PHP_VERSION.", Laravel ".$app->version().", SQLite en memoria.\n";
    echo "50 cursos y 50 materiales. Primera página de nueve registros. Un calentamiento previo por ruta.\n";
    foreach(['/cursos','/materiales'] as $ruta){
        $doc->leer($ruta); $dur=[];
        for($i=1;$i<=10;$i++){
            $start=hrtime(true);
            $html=$doc->leer($ruta); $dur[]=round((hrtime(true)-$start)/1e6,3);
            comprobar(str_contains($html,'de prueba'),'El listado no contiene los registros sintéticos');
        }
        echo $ruta." ms: ".implode(', ',$dur)."\n"; sort($dur);
        printf("Mediana %.3f ms. Máximo %.3f ms. Umbral 3000 ms: %s.\n",($dur[4]+$dur[5])/2,max($dur),max($dur)<=3000?'conforme':'revisar');
    }
    echo "Incluye kernel, sesión, SQL y Blade. Excluye red y renderizado del navegador. No es una prueba concurrente.\n";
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
