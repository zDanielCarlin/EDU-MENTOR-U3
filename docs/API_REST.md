# Documentación de la API REST · EduMentor RAG

## 1. Descripción general

EduMentor RAG expone una API REST JSON para la gestión del **Banco de preguntas** por curso, protegida con autenticación de sesión Laravel, middleware de rol (`role:docente`), **Policies** (`CursoPolicy`, `PreguntaBancoPolicy`), **Form Requests** de validación, protección CSRF (`X-CSRF-TOKEN`) y límite de frecuencia aislado (`throttle:banco-api`: 60 solicitudes/minuto por usuario).

- **Formato:** `application/json` (UTF-8)
- **Prefijo base:** `/api/cursos/{curso}/preguntas`
- **Restricciones de ruta:** `{curso}` y `{pregunta}` son enteros positivos (`[0-9]+`)

## 2. Endpoints

| Método | Ruta | Controlador | Descripción | Códigos HTTP |
|---|---|---|---|---|
| `GET` | `/api/cursos/{curso}/preguntas` | `BancoController@index` | Lista paginada (10/pág.) con filtros `buscar`, `estado` (`todas`, `activa`, `archivada`) y `page`. | `200`, `401`, `403`, `422` |
| `POST` | `/api/cursos/{curso}/preguntas` | `BancoController@store` | Registra una nueva pregunta activa en el curso. Devuelve cabecera `Location`. | `201`, `401`, `403`, `409`, `419`, `422` |
| `GET` | `/api/cursos/{curso}/preguntas/{pregunta}` | `BancoController@show` | Devuelve el detalle de una pregunta perteneciente al curso indicado. | `200`, `401`, `403`, `404` |
| `PUT` | `/api/cursos/{curso}/preguntas/{pregunta}` | `BancoController@update` | Actualiza `enunciado` y `respuesta_referencia` de una pregunta activa. | `200`, `401`, `403`, `404`, `409`, `419`, `422` |
| `DELETE` | `/api/cursos/{curso}/preguntas/{pregunta}` | `BancoController@destroy` | Archiva la pregunta (borrado lógico reversible). | `200`, `401`, `403`, `404`, `409`, `419` |
| `PATCH` | `/api/cursos/{curso}/preguntas/{pregunta}/restaurar` | `BancoController@restore` | Restaura una pregunta archivada al estado `activa`. | `200`, `401`, `403`, `404`, `409`, `419` |

## 3. Ejemplos de solicitud y respuesta

### Crear pregunta (`POST /api/cursos/1/preguntas`)

**Cabeceras:**
```http
Content-Type: application/json
Accept: application/json
X-CSRF-TOKEN: <token_sesion>
```

**Cuerpo JSON:**
```json
{
  "enunciado": "¿Qué garantiza la idempotencia del método HTTP PUT?",
  "respuesta_referencia": "Repetir una petición PUT idéntica deja el recurso en el mismo estado."
}
```

**Respuesta `201 Created`:**
```json
{
  "data": {
    "id": 21,
    "curso_id": 1,
    "creado_por": 1,
    "enunciado": "¿Qué garantiza la idempotencia del método HTTP PUT?",
    "respuesta_referencia": "Repetir una petición PUT idéntica deja el recurso en el mismo estado.",
    "estado": "activa",
    "creado_en": "2026-12-24T16:40:00.000000Z"
  }
}
```

### Error de validación o intento de sobrescribir campos protegidos (`422 Unprocessable Content`)

Los campos `curso_id`, `creado_por` y `estado` tienen la regla `missing` en `StorePreguntaBancoRequest` y `UpdatePreguntaBancoRequest` para impedir asignación masiva maliciosa.

```json
{
  "message": "El servidor asigna el curso, el autor y el estado.",
  "errors": {
    "curso_id": ["El servidor asigna el curso, el autor y el estado."]
  }
}
```

### Reglas de conflicto de estado (`409 Conflict`)
- Intentar crear, editar, archivar o restaurar preguntas en un curso `archivado`.
- Intentar editar una pregunta cuyo estado sea `archivada` (debe restaurarse primero).
