# T-003 — Scaffolding: README, AGENTS, docs y tasks

- **Estado:** ✅ done
- **Prioridad:** alta
- **Depende de:** T-001
- **Documentos:** todo `docs/` y `tasks/`

## Contexto

Se necesitaba un workspace con documentación extensiva de la auditoría, reglas para agentes y un backlog accionable.

## Entregables

- `README.md` del workspace.
- `AGENTS.md` con reglas no negociables.
- `.gitignore` y `.editorconfig`.
- `docs/`:
  - 00 resumen ejecutivo
  - 01 inventario legacy
  - 02 arquitectura legacy
  - 03 base de datos
  - 04 seguridad
  - 05 contenido y multimedia
  - 06 plan de migración a Elementor
  - 07 entorno A
  - 08 entorno B
  - 09 mapa de URLs y redirects
  - 10 staging y despliegue
  - `adr/` (4 ADRs)
  - `anexos/` (esquema BD, matriz de plugins, secretos)
- `tasks/` con backlog y tareas 001–005.
- `scripts/` con import/export/sanitize/smoke test.

## Criterios de aceptación

- [x] README y AGENTS creados.
- [x] Documentación de la auditoría completa.
- [x] Backlog con tareas y criterios.
- [x] Sin secretos ni dumps en los documentos.
- [x] Scripts iniciales creados.

## Evidencia

Ver el árbol del workspace en el README.
