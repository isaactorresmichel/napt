# T-001 — Crear workspace y mover legacy a A

- **Estado:** ✅ done
- **Prioridad:** alta
- **Depende de:** —
- **Documentos:** [`docs/01-inventario-legacy.md`](../../docs/01-inventario-legacy.md)

## Contexto

Todo el respaldo vivía en `~/Desktop/nutritionandpersonaltraining.com-dockerized`. Se necesitaba un workspace que separara el legacy congelado (A) del nuevo sitio (B), sin perder `.git`, `vendor`, uploads ni el dump.

## Pasos ejecutados

1. Crear `~/Desktop/napt-workspace`.
2. Mover el repo completo a `napt-workspace/napt-legacy` con `mv` (preserva `.git` y archivos).
3. Verificar que el proyecto sigue intacto.

## Evidencia

- `napt-workspace/napt-legacy` existe con 19 entradas en la raíz.
- `.git` presente y funcional.
- `vendor/`, `public/app`, `public/content/uploads` preservados.
- El dump se movió a `db/dumps/wordpress.napt-2026-12-08.sql`.

## Criterios de aceptación

- [x] Workspace creado.
- [x] Legacy movido sin copiar (se conserva el historial).
- [x] Repo git operativo.
- [x] Dump localizado y documentado.
