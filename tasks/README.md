# Tasks

Backlog operativo del workspace. Cada tarea es un archivo Markdown con contexto, pasos, criterios de aceptación y evidencia.

## Estados

| Estado | Significado |
|---|---|
| `pending` | Lista para ejecutarse |
| `in_progress` | En curso |
| `blocked` | Depende de una decisión o de otra tarea |
| `done` | Completada y verificada (archivada en `done/`) |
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

## Archivo de tareas cerradas (`done/`)

- Al pasar una tarea a `done` se mueve con `git mv` a `tasks/done/` conservando el nombre; el contenido no se edita.
- `tasks/done/README.md` mantiene el índice (tarea, título, fecha/hito, evidencia).
- `tasks/*.md` solo contiene tareas abiertas (`pending`, `in_progress`, `blocked`), más `backlog.md` y este `README.md`.
- Las rutas que apunten a una tarea archivada se actualizan en el mismo commit (`tasks/done/…`).
- `tasks/done/**` no se revisa ni se relee: solo al cerrar una tarea relacionada o en auditoría explícita (ver `AGENTS.md`).

## Convenciones

- Una tarea = un cambio verificable.
- No cerrar una tarea sin actualizar la documentación y ejecutar el smoke test.
- Si una tarea requiere una decisión del cliente, marcarla `blocked` y registrar la pregunta.
