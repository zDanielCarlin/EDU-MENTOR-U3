# Seguimiento de consultas de EduMentor

## Estudiante

Abre **Consultar con IA**, entra al historial y elige una respuesta de un curso activo en el que sigues inscrito. Debajo de las fuentes puedes indicar si la respuesta fue útil, parcialmente útil o no útil. El comentario es opcional y admite hasta 500 caracteres. Volver a guardar sustituye la valoración de esa consulta.

Para comunicar un problema, elige el motivo y escribe, si lo deseas, un detalle de hasta 1500 caracteres. Evita incluir nombres o datos personales. Puedes comunicar motivos diferentes sobre la misma respuesta. Mientras haya un reporte pendiente o revisado por el mismo motivo, la plataforma impide duplicarlo. El estado de cada reporte aparece debajo de los formularios.

## Docente

Desde el detalle de un curso propio abre **Seguimiento y reportes**. El panel cuenta únicamente consultas de estudiantes del curso. Incluye su actividad histórica y excluye las pruebas del docente. Las consultas respondidas, sin evidencia, con error y en proceso suman el total. «Útil» se calcula sobre las valoraciones guardadas. Las respuestas sin voto quedan fuera del denominador. Si no hay votos, el porcentaje queda sin calcular.

Las preguntas se agrupan por texto en minúsculas sin espacios iniciales ni finales, de acuerdo con la intercalación de la base de datos. La frecuencia cuenta consultas, no estudiantes distintos. Los comentarios y reportes se muestran sin datos de la cuenta ni enlaces al historial individual. Se ocultan direcciones de correo y secuencias de ocho o más dígitos en el texto visible. Este filtro no garantiza el anonimato del texto libre.

En **Reportes del curso**, filtra por estado y despliega la pregunta y la respuesta para contrastarlas con los materiales. Marca el reporte como revisado mientras investigas o resuelto al terminar. Cambiar el estado conserva la respuesta original.

## Comprobaciones sugeridas

| Caso | Acción | Resultado esperado |
|---|---|---|
| RF-17 | Valorar una respuesta propia y cambiar la opción | Una fila en valoraciones y un solo voto en el panel. |
| RF-18 | Informar una fuente ajena a la respuesta y repetir el envío | Un reporte abierto y un mensaje de validación al repetir. |
| RF-19 | Ver los comentarios como docente titular | El comentario aparece sin datos de la cuenta del estudiante. |
| RF-21 | Formular la misma pregunta dos veces | Una fila con frecuencia dos. |
| RF-22 | Registrar dos valoraciones, una útil y otra parcialmente útil | El panel informa una útil de dos, equivalente al 50 %. |
| RF-23 | Marcar un reporte revisado y luego resuelto | El cambio se refleja en el filtro y en la consulta del estudiante. |
| Permisos | Intentar valorar una consulta ajena o tras perder la inscripción | El servidor rechaza la solicitud con 403. |
| Aislamiento | Abrir el panel de otro docente o enviar un reporte ajeno desde un curso propio | El servidor devuelve 403 para el panel ajeno y 404 para el reporte fuera de curso. |

Los ejemplos de la tabla son criterios de prueba. La utilidad percibida por los estudiantes se mide por separado de la evaluación experimental del modelo.
