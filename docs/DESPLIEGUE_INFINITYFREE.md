# Guía de Despliegue en InfinityFree y Control de Versiones (GitHub)

## 1. Despliegue en InfinityFree (actualización sin perder la BD)

Esta versión conserva **exactamente las mismas 11 tablas y 15 claves foráneas** de la Unidad III, por lo que **no requiere modificar ni borrar tu base de datos MySQL actual en InfinityFree**.

### Paso A: Subir archivos actualizados
1. Conéctate por FTP (FileZilla) o File Manager al directorio `htdocs/` de tu cuenta en InfinityFree.
2. Conserva tu archivo `.env` actual de producción (NO lo sobrescribas con `.env.example`).
3. Sube las carpetas actualizadas desde `02_Codigo_Fuente/`:
   - `app/` (incluye los nuevos `Policies/`, `Http/Requests/`, `Services/RagService.php`, controladores y modelos)
   - `bootstrap/app.php`
   - `config/services.php`
   - `public/assets/` (`app.css`, `app.js`, `banco.css`, `seguimiento.css`)
   - `resources/views/` (incluye `laboratorio/`, `perfil/`, `errors/` y vistas mejoradas)
   - `routes/` (`web.php`, `banco.php`, `seguimiento.php`)
4. Si en InfinityFree tienes Laravel directamente dentro de `htdocs/`, coloca `deploy/infinityfree_root.htaccess` como `htdocs/.htaccess` para proteger `.env`, `storage/`, `vendor/` y enrutar el tráfico hacia `public/`.

### Paso B: Verificar variables en `.env` de producción
```dotenv
APP_ENV=production
APP_DEBUG=false
APP_URL=https://tu-dominio.wuaze.com
SESSION_DRIVER=file
CACHE_STORE=file
FILESYSTEM_DISK=local

# Recomendado para InfinityFree (sin servidor local Ollama):
EDUMENTOR_AI_PROVIDER=gemini
EDUMENTOR_AI_MODEL=gemini-2.5-flash
EDUMENTOR_AI_ENDPOINT=https://generativelanguage.googleapis.com/v1beta/models/gemini-2.5-flash:generateContent
EDUMENTOR_AI_API_KEY=TU_CLAVE_PRIVADA_EN_SERVIDOR
EDUMENTOR_RAG_TOP_K=4
EDUMENTOR_AI_TIMEOUT=45
```

### Paso C: Limpiar cachés compiladas (sin SSH)
Como InfinityFree no ofrece SSH, elimina (si existen) los archivos generados dentro de:
- `bootstrap/cache/config.php`
- `bootstrap/cache/routes-v7.php`
- `storage/framework/views/*.php`

Luego ingresa como docente a **`/diagnostico-ia`** y haz clic en **"Ejecutar prueba de conexión"** para comprobar en vivo la conexión con Google Gemini desde InfinityFree.

---

## 2. Subir el código limpio a GitHub (resolver observación de U2)

Para evitar la observación de "repositorio desactualizado o sin commits":

```powershell
cd C:\ruta\a\02_Codigo_Fuente
git init
git checkout -b main
git add .gitignore .env.example artisan composer.json composer.lock phpunit.xml README.md app bootstrap/app.php bootstrap/providers.php config database deploy docs experimento public resources routes tests
git commit -m "feat(u3): arquitectura MVC con Policies, Form Requests, RAG BM25, Laboratorio A/B y 32 pruebas"
git remote add origin https://github.com/TU_USUARIO/TU_REPOSITORIO.git
git push -u origin main
```

> **Importante:** Nunca subas `.env`, `storage/demo-unidad3/`, ni claves API a GitHub. El archivo `.gitignore` ya excluye estos elementos automáticamente.
