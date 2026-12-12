# tasks/done — Archivo de tareas cerradas

Archivo de tareas cerradas; no se revisan salvo excepción de `AGENTS.md`.

Los archivos se conservan íntegros (contexto, pasos, criterios y evidencia) y no se editan.
Solo se consultan al cerrar una tarea relacionada o en una auditoría explícita; no se
reabren sin decisión del usuario.

| Tarea | Título | Fecha/hito | Evidencia |
|---|---|---|---|
| [T-001](001-workspace-y-mover-legacy.md) | Crear workspace y mover legacy a A | — | `napt-legacy` movido con `.git`, `vendor`, uploads y dump intactos |
| [T-002](002-congelar-a-y-dump.md) | Congelar A, ordenar dump y documentar | 2026-12-08 | Commit `5719812`, tag `legacy-snapshot-2026-12-08`, dump con SHA-256 en `db/` |
| [T-003](003-scaffolding-y-docs.md) | Scaffolding: README, AGENTS, docs y tasks | — | `README.md`, `AGENTS.md`, `.gitignore`, `.editorconfig`, `docs/` y `tasks/` creados |
| [T-005](005-decisiones-plugins.md) | Decisiones de plugins para B | — | Tabla de decisiones en la tarea; reflejada en `docs/anexos/matriz-plugins.md` y `docs/adr/` |
| [T-006](006-entorno-b.md) | Scaffolding Bedrock + Docker de B | — | `docker compose build`/`up` y `docker compose config` validados (instalación en T-007, lock en T-017) |
| [T-004](004-entorno-a.md) | Entorno local A e importación del dump | 2026-12-11 | 93 tablas y baseline 92/92; snapshot `legacy-20261211-182524.sql` (4.6M, SHA-256 `f8d1e9c…3fc3`) fuera de Git |
| [T-007](007-instalacion-b.md) | Instalación de WordPress + Elementor Pro en B | 2026-12-11 | 18 plugins activos, tema hijo activo, LayerSlider 9.0.2; correo en Mailpit (ID `5KmDPdRtxZU4zqLyA5cp6E`) |
| [T-008](008-pagina-piloto-elementor.md) | Página piloto Elementor EN/ES (Home) | 2026-12-11 | Commit `4984bf3`; smoke test OK, HTTP 200/301, logs y consola limpios, carrusel ES verificado en 4 viewports; AJ-01/AJ-03 aceptadas como desviación y copy aprobado; AJ-02/04/05 pendientes de decisión |
| [T-009](009-baseline-visual.md) | Baseline visual 1:1 de A | 2026-12-08 | 92 entradas, 92 capturadas, 0 fallos; `manifest.json.generatedAt` = `2026-12-08T19:45:50.358Z`; capturas fuera de Git |
| [T-010](010-migracion-ola-2-corporativas.md) | Migración ola 2: corporativas | 2026-12-12 | AC1-7 ✅; 10/10 rutas, 40/40 capturas, Mailpit +2, smoke `exit 0`; NF-7 resuelto (solo `Open Sans:300` + `PT Sans:400`; red real 0 px y mismas líneas); evidencia `docs/qa/evidencia/T-010/2026-12-12-b-ola2/` |
| [T-011](011-migracion-ola-3-tienda.md) | Migración ola 3: tienda (34 productos, plantillas Woo y QA 1:1) | 2026-12-12 | AC1–AC7 ✅; 34 productos (17+17), 22 precios idénticos a A, 40/40 capturas `failures=0`, `/services/` 200 con conteos/sidebar, AC6.8 con `theme_mod`; P7.2: 56 URLs 200 sin redirects; evidencia `docs/qa/evidencia/T-011/2026-12-12-b-plantillas/` |
| [T-014](014-docker-sin-bind-mounts.md) | Docker sin bind mounts (A/B) | — | Compose sin `.:/app`; volúmenes nombrados solo para BD/uploads |
| [T-015](015-plugins-descargados.md) | Descargar y verificar plugins premium/free | — | 10 premium (GPL Club) + 10 free (WP.org); versiones en `docs/anexos/plugins-descargados.md` |
| [T-016](016-documentacion-final.md) | Actualizar documentación con decisiones finales | — | `docs/`, `README.md` y `AGENTS.md` alineados con las decisiones cerradas |
| [T-017](017-composer-lock.md) | Extraer y versionar `composer.lock` de B | 2026-12-11 | `composer.lock` versionado y build reproducible |
| [T-018](018-scripts-y-skills-entornos.md) | Scripts y skills de arranque de entornos | — | `scripts/env-a-up.sh`, `scripts/env-b-up.sh`, `scripts/README.md`, skills `napt-env-a`/`napt-env-b` (commits `ac5d995`, `9d5d0bb`) |
| [T-012](012-redirects-y-seo.md) | Redirects y SEO | 2026-12-12 | 7/7 AC; shim `/es/inicio/` en `page-sitemap.xml`, 55 URLs 0≠200, página 16 en papelera (`/es/services/` 410); smoke test exit 0; evidencia `docs/qa/evidencia/T-012/2026-12-12-local-sitemap-shim/` |

Las fechas se toman de la evidencia registrada en cada tarea; `—` significa que el archivo
no consigna fecha.
