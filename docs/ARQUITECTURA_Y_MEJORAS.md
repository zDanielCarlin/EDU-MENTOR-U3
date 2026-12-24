# Arquitectura MVC, Seguridad y Trazabilidad de Mejoras (U2 → U3 Final)

Este documento resume cómo la versión final de **EduMentor RAG (Unidad III)** resuelve cada una de las observaciones de la Unidad II y cumple todos los criterios de la rúbrica de Semana 16.

## 1. Resolución de observaciones de la Unidad II

| Criterio evaluado | Observación en Unidad II | Solución verificada en Unidad III Final |
|---|---|---|
| **Estructura Laravel/MVC** | Código compacto, sin Form Requests ni Policies. | Se implementaron **4 Policies** (`CursoPolicy`, `MaterialPolicy`, `ConsultaPolicy`, `PreguntaBancoPolicy`) registradas en `AppServiceProvider`, **16 Form Requests** con mensajes en español en `app/Http/Requests/`, modelos Eloquent completos para todas las tablas (`Valoracion`, `Reporte`, relaciones en `Curso` y `Consulta`) y capa de servicios desacoplada (`RagService`, `DocumentIndexer`, `LexicalRetriever`, `RealAiClient`). |
| **MySQL, relaciones y CRUD** | Banco de preguntas migrado sin interfaz. | CRUD completo web y API JSON para **Banco de preguntas** con archivo/restauración, búsqueda, exportación CSV e importación JSON/CSV; inscripción individual y masiva por lote con reactivación en un clic; cambio rápido de estado y visor de fragmentos indexados en materiales; exportación CSV anonimizada en seguimiento docente. Se preservan íntegras las **11 tablas y 15 claves foráneas**. |
| **Autenticación, permisos y validaciones** | Faltaban Policies, Form Requests y controles adicionales. | Policies + Form Requests + middleware `EnsureRole` + middleware `SecurityHeaders` (`X-Content-Type-Options`, `X-Frame-Options`, `Referrer-Policy`, `Permissions-Policy`) + `RateLimiter` con cubetas aisladas por módulo en `AppServiceProvider` + gestión de perfil y rotación de contraseña (`/perfil`) + vistas personalizadas de error (`403`, `404`, `419`, `429`, `500`). |
| **Integración real de IA y registro** | Necesidad de reforzar trazabilidad y comparación A/B. | Soporte real para **Google Gemini, Ollama local y OpenAI**; abstención estricta sin fuentes (`sin_evidencia`); registro de proveedor, modelo, duración en ms y citas en `consulta_fuentes`; citas `[1]` interactivas con resaltado de evidencia `<mark>`; **Laboratorio A/B interactivo** (`/cursos/{curso}/laboratorio-ab`) para contrastar Condición A (sin RAG) vs Condición B (con RAG) + **Diagnóstico IA** (`/diagnostico-ia`). |
| **Pruebas y metodología** | 9 pruebas sin ejecutar; comparación A/B pendiente. | **32 pruebas de integración HTTP** ejecutadas (`php tests/verificar_unidad3.php`: 32/32 OK, 140 solicitudes HTTP), **6 pruebas unitarias** ejecutadas (`php tests/verificar_servicios.php`: 6/6 OK), **prueba de rendimiento RNF-07** ejecutada (`php tests/rendimiento_u3.php`: mediana < 7 ms frente al umbral de 3000 ms), **suites PHPUnit** completas en `tests/Feature/` y `tests/Unit/`, y **experimento A/B emparejado de 20 casos** ejecutado y reproducible (`experimento/evaluar.php` + `06_Investigacion/`). |

## 2. Separación de capas MVC

- **Rutas:** `routes/web.php`, `routes/banco.php`, `routes/seguimiento.php`, `routes/console.php`
- **Middleware:** `EnsureRole`, `SecurityHeaders`, `ThrottleRequests` (limitadores nombrados)
- **Form Requests (`app/Http/Requests/`):** `Auth/*`, `Curso/*`, `Material/*`, `Consulta/*`, `Banco/*`, `Seguimiento/*`
- **Policies (`app/Policies/`):** `CursoPolicy`, `MaterialPolicy`, `ConsultaPolicy`, `PreguntaBancoPolicy`
- **Controladores (`app/Http/Controllers/`):** `AuthController`, `DashboardController`, `CursoController`, `MaterialController`, `DocumentoController`, `ConsultaController`, `BancoController`, `SeguimientoController`, `LaboratorioAbController`, `PerfilController`
- **Servicios (`app/Services/`):** `DocumentIndexer`, `LexicalRetriever`, `RealAiClient`, `RagService`
- **Modelos Eloquent (`app/Models/`):** `Usuario`, `Curso`, `Material`, `VersionMaterial`, `Fragmento`, `PreguntaBanco`, `Consulta`, `ConsultaFuente`, `Valoracion`, `Reporte`
- **Vistas y Componentes (`resources/views/`):** layouts (`app`, `guest`), autenticación, panel, cursos, materiales, consultas, banco, seguimiento, laboratorio A/B, diagnóstico IA, perfil, componente `<x-retroalimentacion>` y vistas HTTP `errors/{403,404,419,429,500}`.
