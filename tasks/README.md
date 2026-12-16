# Tasks

Registro operativo del workspace. Cada tarea es un archivo Markdown con contexto, pasos, criterios de aceptación y evidencia.

> **Plan C:** el seguimiento de etapas, tareas y deferred se lleva en [`../docs/19-plan-c.html`](../docs/19-plan-c.html).

> **B archivado (2026-12-16):** no abrir tareas nuevas de B. Código en `archived/napt-next/` (fuera de git), backup verificado fuera del repo y contenedores/volúmenes/imágenes retirados (`docs/adr/009-archivo-b.md`). El proyecto principal es C.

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

## Fuente única de estado

- El **task file es la fuente única** de estado, prioridad, dependencias,
  criterios de aceptación y evidencia. No se replica en otros documentos.
- Al cerrar una tarea: `git mv` a `tasks/done/` (sin editar el contenido) y fila
  nueva en [`done/README.md`](done/README.md).
- [`README.md`](../README.md) §“Tareas” lista **solo tareas abiertas** con enlace
  al task file, más un puntero a `done/README.md`.
- [`docs/14-orquestacion.md`](../docs/14-orquestacion.md) describe el estado de
  los **entornos** y remite a los task files; no lista tareas.
- No se duplica estado en `docs/` ni en `README.md`: un cambio de estado,
  prioridad o evidencia se registra solo en el task file.

## Archivo de tareas cerradas (`done/`)

- Al pasar una tarea a `done` se mueve con `git mv` a `tasks/done/` conservando el nombre; el contenido no se edita.
- `tasks/done/README.md` mantiene el índice (tarea, título, fecha/hito, evidencia).
- `tasks/*.md` solo contiene tareas abiertas (`pending`, `in_progress`, `blocked`), más este `README.md`.
- Las rutas que apunten a una tarea archivada se actualizan en el mismo commit (`tasks/done/…`).
- `tasks/done/**` no se revisa ni se relee: solo al cerrar una tarea relacionada o en auditoría explícita (ver `AGENTS.md`).

## Convenciones

- Una tarea = un cambio verificable.
- No cerrar una tarea sin actualizar la documentación y ejecutar el smoke test.
- Si una tarea requiere una decisión del cliente, marcarla `blocked` y registrar la pregunta.
