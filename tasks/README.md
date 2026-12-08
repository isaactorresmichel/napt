# Tasks

Backlog operativo del workspace. Cada tarea es un archivo Markdown con contexto, pasos, criterios de aceptación y evidencia.

## Estados

| Estado | Significado |
|---|---|
| `pending` | Lista para ejecutarse |
| `in_progress` | En curso |
| `blocked` | Depende de una decisión o de otra tarea |
| `done` | Completada y verificada |
| `cancelled` | Descartada |

## Formato

```markdown
# T-XXX — Título

- **Estado:** pending
- **Prioridad:** alta/media/baja
- **Depende de:** T-XXX / —
- **Documentos:** enlaces

## Contexto
...

## Pasos
1. ...

## Criterios de aceptación
- [ ] ...

## Evidencia
...
```

## Convenciones

- Una tarea = un cambio verificable.
- No cerrar una tarea sin actualizar la documentación y ejecutar el smoke test.
- Si una tarea requiere una decisión del cliente, marcarla `blocked` y registrar la pregunta.
