# Banco de preguntas por curso

El banco cubre RF-09 y RF-10. En **Cursos**, abre una asignatura a tu cargo, entra en **Banco de preguntas** y elige **Nueva pregunta**. Guarda el enunciado y, si ya conoces la respuesta, agrega la referencia con el apartado del material que la respalda. El listado permite buscar, desplegar la referencia, editar, archivar y restaurar.

Las preguntas pertenecen a un solo curso. El docente titular puede consultar las preguntas archivadas y restaurarlas para volver a editarlas. En un curso archivado, todo el banco queda disponible en modo de lectura. Las referencias se guardan en la tabla existente `preguntas_banco` y quedan fuera de los fragmentos que recibe la IA.

## API JSON

Usa una sesión web de docente activo del mismo sitio. Envía la cookie de sesión y `Accept: application/json`. Para POST, PUT, DELETE y PATCH incluye `X-CSRF-TOKEN` con el valor de la etiqueta `meta[name="csrf-token"]` de la página autenticada. Al enviar un cuerpo JSON usa `Content-Type: application/json`. Inicia sesión de nuevo si la sesión caduca.

La ruta base es `/api/cursos/{curso}/preguntas`. Sustituye `{curso}` y `{pregunta}` por sus identificadores numéricos.

| Método | Ruta | Resultado |
|---|---|---|
| GET | Base | 200. Página de hasta 10 preguntas ordenadas por identificador descendente. |
| POST | Base | 201. Crea una pregunta activa y devuelve su dirección en la cabecera Location. |
| GET | Base + `/{pregunta}` | 200. Devuelve la pregunta y la referencia. |
| PUT | Base + `/{pregunta}` | 200. Reemplaza el enunciado y la referencia de una pregunta activa. |
| DELETE | Base + `/{pregunta}` | 200. Archiva la pregunta y conserva sus datos. |
| PATCH | Base + `/{pregunta}/restaurar` | 200. Restablece el estado activo. |

El listado admite `buscar` (hasta 120 caracteres del enunciado), `estado` (`activa`, `archivada` o `todas`, valor predeterminado) y `page` (entero desde 1). Una consulta de ejemplo es `GET /api/cursos/1/preguntas?estado=activa&buscar=pr%C3%A9stamo&page=1`. La respuesta incluye un arreglo `data`, `current_page`, `last_page`, `per_page` y `total`.

POST y PUT requieren un `enunciado` de 10 a 1500 caracteres. `respuesta_referencia` admite hasta 6000 caracteres o `null`. Si se omite durante el reemplazo, se borra la referencia. El servidor obtiene el curso de la ruta y el autor de la sesión. El estado cambia con DELETE y PATCH.

### Ejemplo de alta con datos ficticios

Para `POST /api/cursos/1/preguntas`, el cuerpo de la solicitud sería

```json
{
  "enunciado": "¿Cuánto dura un préstamo ordinario?",
  "respuesta_referencia": "Tres días calendario, según el apartado 6 de la guía de Aula Cóndor."
}
```

El formato de respuesta individual se ilustra con valores de ejemplo. El servidor asigna los identificadores y la fecha.

```json
{
  "data": {
    "id": 12,
    "curso_id": 1,
    "creado_por": 3,
    "estado": "activa",
    "enunciado": "¿Cuánto dura un préstamo ordinario?",
    "respuesta_referencia": "Tres días calendario, según el apartado 6 de la guía de Aula Cóndor.",
    "creado_en": "2026-12-01T14:00:00.000000Z"
  }
}
```

### Manejo de errores

| HTTP | Causa | Acción |
|---|---|---|
| 401 | Sesión ausente en una consulta autenticada | Iniciar sesión. |
| 403 | Cuenta inactiva, rol distinto de docente o curso ajeno | Verificar el titular del curso. |
| 404 | Curso inexistente o pregunta ausente en ese curso | Consultar el listado del curso. |
| 409 | Escritura en curso archivado o edición de una pregunta archivada | Reactivar el curso o restaurar la pregunta. |
| 419 | Sesión o token CSRF caducado o inválido | Volver a cargar la página autenticada y tomar el token vigente. |
| 422 | Formato, longitud, filtro o campo de control incorrecto | Corregir los campos indicados en `errors`. |

Al enviar un enunciado demasiado corto se espera una respuesta 422 como esta

```json
{
  "message": "La pregunta debe tener al menos 10 caracteres.",
  "errors": {
    "enunciado": ["La pregunta debe tener al menos 10 caracteres."]
  }
}
```

## Comprobación funcional

1. Crea una pregunta en un curso de prueba, recarga y comprueba la referencia.
2. Busca una palabra del enunciado, modifica la referencia y verifica el cambio.
3. Archiva la pregunta y comprueba que solo aparece en «Archivadas» y «Todas». Restáurala y revisa el identificador original.
4. Con el mismo docente, consulta el identificador de esa pregunta dentro de otro curso propio. Debe devolver 404.
5. Con un estudiante o con otro docente, verifica que el banco del curso responde 403.
6. Verifica que una pregunta de menos de 10 caracteres devuelve 422 y que el total permanece igual.
