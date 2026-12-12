# T-002 — Congelar A, ordenar dump y documentar

- **Estado:** ✅ done
- **Prioridad:** alta
- **Depende de:** T-001
- **Documentos:** [`docs/01-inventario-legacy.md`](../../docs/01-inventario-legacy.md), [`docs/03-base-de-datos.md`](../../docs/03-base-de-datos.md)

## Contexto

El respaldo tenía cambios de producción sin commitear y dos plugins sin trackear. El dump estaba en la raíz del repo y no debía versionarse por contener PII y credenciales.

## Pasos ejecutados

1. Crear `db/dumps/` y `db/init/`.
2. Mover `wordpress.napt.sql` → `db/dumps/wordpress.napt-2026-12-08.sql`.
3. Calcular SHA-256.
4. Añadir a `.gitignore`: `.DS_Store` y `db/dumps/*.sql`.
5. Crear `db/README.md` con metadatos y reglas.
6. Crear rama `legacy/frozen`.
7. Commit de snapshot con los cambios y plugins de producción.
8. Tag `legacy-snapshot-2026-12-08`.

## Evidencia

- Commit `5719812` — “Snapshot legacy NAPT 2026-12-08: plugins y cambios de produccion”.
- Tag `legacy-snapshot-2026-12-08`.
- SHA-256 del dump: `c3b1f0edc0e826859536950baaac601b904dde700805d86fcda3f482e655af6f`.
- `git status` limpio (el dump y `.DS_Store` quedan ignorados).

## Criterios de aceptación

- [x] Dump fuera de la raíz y con hash.
- [x] Dump ignorado por git.
- [x] Cambios y plugins de producción preservados en un commit.
- [x] Tag de snapshot.
- [x] Documentación del dump.
