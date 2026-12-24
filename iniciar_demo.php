<?php
/**
 * Demo local de EduMentor. El mismo archivo funciona como enrutador del
 * servidor PHP de desarrollo. El único directorio web es public/.
 */
declare(strict_types=1);

use Illuminate\Contracts\Console\Kernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\DB;

if (!in_array(PHP_SAPI, ['cli', 'cli-server'], true)) {
    http_response_code(404);
    exit;
}

$servidor = PHP_SAPI === 'cli-server';
$directorio = __DIR__.'/storage/demo-unidad3';
$privado = $directorio.'/app/private';
$base = $privado.'/edumentor.sqlite';
$archivoClave = $privado.'/clave-app';
$marca = $directorio.'/instancia.txt';
$inicio = $directorio.'/datos-cargados.txt';
$identidad = 'EduMentor RAG demo U3';
$modelo = 'llama3.2:3b';
$puerto = $servidor ? (int) $_SERVER['SERVER_PORT'] : filter_var($argv[1] ?? 8013,
    FILTER_VALIDATE_INT, ['options' => ['min_range' => 1024, 'max_range' => 65535]]);

function exigirDemo(bool $resultado, string $mensaje): void
{
    if (!$resultado) {
        throw new RuntimeException($mensaje);
    }
}

function localDemo(string $url): ?string
{
    $opciones = stream_context_create(['http' => [
        'timeout' => 2, 'follow_location' => 0, 'header' => "Connection: close\r\n",
    ]]);
    $datos = @file_get_contents($url, false, $opciones);
    return is_string($datos) ? $datos : null;
}

try {
    exigirDemo((bool) $puerto, 'Indica un puerto entre 1024 y 65535.');
    $url = 'http://127.0.0.1:'.$puerto;
    if ($servidor) {
        // El servidor integrado solo sirve archivos públicos de la aplicación.
        $uri = rawurldecode((string) parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH));
        if (preg_match('~^/assets/[a-zA-Z0-9_-]+\.(?:js|css)$~D', $uri) || $uri === '/robots.txt') {
            return false;
        }
    } else {
        echo "EduMentor RAG | Unidad III | Demostración local\n";
        exigirDemo(version_compare(PHP_VERSION, '8.4.1', '>='), 'Usa PHP 8.4.1 o superior. Se probó con PHP 8.5.12.');
        foreach (['pdo_sqlite', 'mbstring', 'openssl', 'fileinfo', 'curl', 'dom', 'xml', 'tokenizer'] as $ext) {
            exigirDemo(extension_loaded($ext), "Habilita la extensión PHP $ext. Consulta php --ini.");
        }
        exigirDemo(function_exists('proc_open'), 'PHP necesita proc_open para iniciar el servidor.');
        exigirDemo(is_file(__DIR__.'/vendor/autoload.php'), 'Extrae también la carpeta vendor del paquete.');
        $prueba = @stream_socket_server('tcp://127.0.0.1:'.$puerto);
        exigirDemo(is_resource($prueba), "Puerto $puerto ocupado o inaccesible. Prueba php iniciar_demo.php 8020");
        fclose($prueba);
        if (!is_dir($directorio)) {
            exigirDemo(mkdir($directorio, 0700, true), 'No se pudo preparar storage/demo-unidad3.');
            exigirDemo(file_put_contents($directorio.'/.gitignore', "*\n", LOCK_EX) !== false,
                'No se pudo excluir el contenido privado del control de versiones.');
            exigirDemo(file_put_contents($marca, $identidad, LOCK_EX) !== false, 'No se pudo marcar el directorio de la demo.');
        }
        exigirDemo(!is_link($directorio) && is_file($marca) && file_get_contents($marca) === $identidad,
            'La carpeta de demostración ya existe y no se reconoce. Extrae el paquete en un directorio nuevo.');
        foreach (['app/private', 'framework/views', 'framework/sessions', 'framework/cache/data', 'logs'] as $sub) {
            exigirDemo(is_dir($directorio.'/'.$sub) || mkdir($directorio.'/'.$sub, 0700, true),
                "No se pudo crear $sub en el almacenamiento de la demo.");
        }
        exigirDemo(!is_link($base) && !is_link($archivoClave), 'La demo requiere archivos locales propios.');
        if (!is_file($archivoClave)) {
            exigirDemo(!file_exists($base) && !is_file($inicio), 'Falta la clave de esta demo. Restaura la copia completa.');
            $claveNueva = 'base64:'.base64_encode(random_bytes(32));
            exigirDemo(file_put_contents($archivoClave, $claveNueva, LOCK_EX) === strlen($claveNueva), 'No se pudo guardar la clave privada.');
            @chmod($archivoClave, 0600);
        }
        if (!is_file($base)) {
            exigirDemo(!is_file($inicio), 'Falta el archivo SQLite. Restaura la copia completa de la demo.');
            $nuevo = fopen($base, 'x');
            exigirDemo(is_resource($nuevo), 'No se pudo crear la base SQLite independiente.');
            fclose($nuevo);
        }
    }

    $clave = trim((string) file_get_contents($archivoClave));
    exigirDemo(str_starts_with($clave, 'base64:') && strlen((string) base64_decode(substr($clave, 7), true)) === 32,
        'Clave inválida. Restaura la copia completa de la demo.');
    $entorno = [
        'APP_ENV' => 'local', 'APP_DEBUG' => 'false', 'APP_URL' => $url, 'APP_KEY' => $clave,
        'APP_PREVIOUS_KEYS' => '', 'LOG_CHANNEL' => 'single', 'APP_LOCALE' => 'es',
        'APP_CONFIG_CACHE' => $directorio.'/framework/config.php',
        'APP_ROUTES_CACHE' => $directorio.'/framework/routes.php',
        'APP_EVENTS_CACHE' => $directorio.'/framework/events.php',
        'LARAVEL_STORAGE_PATH' => $directorio, 'VIEW_COMPILED_PATH' => $directorio.'/framework/views',
        'DB_CONNECTION' => 'sqlite', 'DB_URL' => '', 'DB_DATABASE' => $base, 'DB_FOREIGN_KEYS' => 'true',
        'SESSION_DRIVER' => 'file', 'SESSION_COOKIE' => 'edu_u3_demo_'.$puerto,
        'SESSION_DOMAIN' => 'null', 'SESSION_SECURE_COOKIE' => 'false',
        'CACHE_STORE' => 'file', 'QUEUE_CONNECTION' => 'sync', 'FILESYSTEM_DISK' => 'local',
        'EDUMENTOR_AI_PROVIDER' => 'ollama', 'EDUMENTOR_AI_MODEL' => $modelo, 'EDUMENTOR_AI_API_KEY' => '',
        'EDUMENTOR_AI_ENDPOINT' => 'http://127.0.0.1:11434/api/chat', 'EDUMENTOR_RAG_TOP_K' => '4',
    ];
    foreach ($entorno as $k => $v) {
        $_ENV[$k] = $_SERVER[$k] = $v;
        putenv($k.'='.$v);
    }
    require __DIR__.'/vendor/autoload.php';
    $app = require __DIR__.'/bootstrap/app.php';
    $app->useStoragePath($directorio);
    $app->useEnvironmentPath($directorio);
    if ($servidor) {
        $app->handleRequest(Request::capture());
        return;
    }
    $app->make(Kernel::class)->bootstrap();
    exigirDemo(config('database.default') === 'sqlite'
        && realpath(config('database.connections.sqlite.database')) === realpath($base)
        && empty(config('database.connections.sqlite.url')) && realpath(config('filesystems.disks.local.root')) === realpath($privado),
        'Se detuvo el inicio por una configuración de almacenamiento incompatible.');
    exigirDemo(realpath(DB::selectOne('PRAGMA database_list')->file) === realpath($base),
        'Se esperaba la base SQLite independiente.');
    // Artisan ejecuta solo las migraciones pendientes. La semilla se carga una vez.
    $migrar = Artisan::call('migrate', ['--no-interaction' => true]);
    exigirDemo($migrar === 0, 'Artisan no pudo aplicar las migraciones de la demo.');
    if (!is_file($inicio)) {
        exigirDemo(Artisan::call('db:seed', ['--no-interaction' => true]) === 0, 'No se pudieron cargar los datos de práctica.');
        exigirDemo(file_put_contents($inicio, date('c'), LOCK_EX) !== false, 'No se pudo guardar el estado de la demo.');
        echo "Base independiente creada. Datos de práctica cargados.\n";
    } else {
        echo "Se conservaron los datos de la demostración anterior.\n";
    }
    $info = localDemo('http://127.0.0.1:11434/api/tags');
    $modelos = json_decode($info ?? '', true)['models'] ?? null;
    if (!is_array($modelos)) {
        echo "Ollama no responde en 127.0.0.1:11434. Puedes usar los demás módulos.\n";
    } elseif (!in_array($modelo, array_column($modelos, 'name'), true)) {
        echo "Ollama está disponible, falta $modelo. Puedes usar los demás módulos.\n";
    } else {
        echo "Ollama anuncia el modelo $modelo.\n";
    }
    echo "\nAbre $url/login en tu navegador. Consulta las cuentas de práctica en README.md.\n";
    echo "Mantén esta ventana abierta. Para detener la demo pulsa Ctrl+C.\n\n";
    $proceso = proc_open([PHP_BINARY, '-S', '127.0.0.1:'.$puerto, '-t', __DIR__.'/public', __FILE__],
        [STDIN, STDOUT, STDERR], $pipes, __DIR__.'/public', null, ['bypass_shell' => true]);
    exigirDemo(is_resource($proceso), 'No se pudo iniciar el servidor PHP.');
    if (($argv[2] ?? '') === '--probar') {
        try {
            for ($i = 0; $i < 25; ++$i) {
                usleep(200000);
                $login = localDemo($url.'/login');
                if ($login !== null) break;
            }
            exigirDemo(str_contains($login ?? '', 'name="_token"') && str_contains($login ?? '', 'EduMentor')
                && str_contains(localDemo($url.'/assets/app.css') ?? '', '.app-shell'), 'No se pudo verificar el formulario de acceso.');
            echo "Verificación correcta. El formulario de acceso y la hoja de estilos respondieron.\n";
        } finally {
            proc_terminate($proceso);
        }
        proc_close($proceso);
        exit(0);
    }
    exit(proc_close($proceso));
} catch (Throwable $e) {
    if ($servidor) {
        http_response_code(500);
        echo 'No se pudo cargar la demo local. Consulta la consola de inicio.';
        return;
    }
    $mensaje = get_class($e) === RuntimeException ? $e->getMessage()
        : get_class($e).' en '.basename($e->getFile()).' (línea '.$e->getLine().').';
    fwrite(STDERR, "No se pudo iniciar EduMentor. $mensaje\nConsulta README.md y storage/demo-unidad3/logs.\n");
    exit(1);
}
