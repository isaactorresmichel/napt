# Backlog

| ID | Tarea | Prioridad | Estado | Depende de |
|---|---|---|---|---|
| [T-001](done/001-workspace-y-mover-legacy.md) | Crear workspace y mover legacy a A | Alta | ✅ done | — |
| [T-002](done/002-congelar-a-y-dump.md) | Congelar A, ordenar dump y documentar | Alta | ✅ done | T-001 |
| [T-003](done/003-scaffolding-y-docs.md) | Scaffolding: README, AGENTS, docs, tasks | Alta | ✅ done | T-001 |
| [T-004](done/004-entorno-a.md) | Entorno local A + importación del dump | Alta | ✅ done (2026-12-11; snapshot `legacy-20261211-182524.sql`) | T-002 |
| [T-005](done/005-decisiones-plugins.md) | Decisiones de plugins para B | Alta | ✅ done | cliente |
| [T-006](done/006-entorno-b.md) | Scaffolding Bedrock + Docker de B | Alta | ✅ done (build/up y compose validados; lock en T-017, instalación en T-007) | T-005 |
| [T-007](done/007-instalacion-b.md) | Instalación WP + Elementor Pro + plugins en B | Alta | ✅ done (2026-12-11; 18 plugins, LayerSlider 9.0.2, correo en Mailpit) | T-006 |
| [T-008](done/008-pagina-piloto-elementor.md) | Página piloto Elementor EN/ES | Alta | ✅ done (2026-12-11; AJ-01/AJ-03 aceptadas como desviación, copy aprobado; AJ-02/04/05 pendientes de decisión) | T-007 |
| [T-009](done/009-baseline-visual.md) | Baseline visual 1:1 de A | Alta | ✅ done (92/92) | T-004 |
| T-010 | Migración ola 2: corporativas (Services diferido a Ola 3) | Media | ⏳ pending | T-008, T-009 |
| T-011 | Migración ola 3: tienda 33 productos | Media | ⏳ pending | T-007 |
| T-012 | Redirects y SEO | Media | ⏳ pending | T-010 |
| [T-014](done/014-docker-sin-bind-mounts.md) | Docker sin bind mounts (A/B) | Alta | ✅ done | T-005 |
| [T-015](done/015-plugins-descargados.md) | Descargar y verificar plugins premium/free | Alta | ✅ done | T-005 |
| [T-016](done/016-documentacion-final.md) | Actualizar documentación con decisiones finales | Alta | ✅ done | T-005 |
| [T-017](done/017-composer-lock.md) | Extraer `composer.lock` de B y versionarlo | Media | ✅ done (2026-12-11) | T-006 |
| [T-018](done/018-scripts-y-skills-entornos.md) | Scripts y skills de arranque de entornos A/B | Media | ✅ done | T-004, T-014 |

Las tareas cerradas (`✅ done`) están archivadas en [`tasks/done/`](done/README.md).

## Notas de alcance

- **T-013 eliminada.** Despliegue fuera de alcance por decisión del usuario (2026-12-11).
  El staging se documenta en [`docs/10`](../docs/10-staging-y-despliegue.md) como referencia
  operativa, pero ya no hay tarea asignada.

- **T-008 — Home: piloto cerrado (2026-12-11).** La tarea pasa a
  [`tasks/done/008`](done/008-pagina-piloto-elementor.md) con el commit de
  verificación `4984bf3`. El cierre es del **piloto**, no una publicación.
  - **Decisiones del usuario (2026-12-11):** **AJ-01 y AJ-03 aceptadas como
    desviación** (galería al 100 % en 768; `line-height` del CTA 15.6 px) y
    **copy del Home EN/ES aprobado**. Registro en
    [`docs/12`](../docs/12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11).
  - **Carrusel `#personal-training` (Swiper): aprobado** y excluido de
    revisiones, pixelmatch y correcciones (no tocar `line-height` 31.5 px,
    offset ni estilo).
  - **AJ-10 (switcher accesible): aprobado/verificado** en B `1c7e81e` y
    workspace `0fdc5a9`; evidencia `/tmp/napt-qa-switcher-r2/` (fuera de Git).
  - **Hero (AJ-06): aprobado por el usuario el 2026-12-11.**
  - **AJ-02/AJ-04/AJ-05: medidos el 2026-12-11 y pendientes de decisión** en la
    fase final: familia tipográfica (A `Myriad Pro Regular` vs B `Open Sans`),
    wrapping de block 4 sin recorte y deriva ES de hasta −5.5 px en 390/360.
  - **Diferidos:** AJ-07 (favicon 404, excepción única del gate de consola),
    AJ-08 (enlace x.com) y AJ-09 (schema SEO).
  - **El Home NO está publicado:** “diferido” no significa “corregido”; solo lo
    bloqueante retiene el gate.
  - Versiones de la evidencia visual: B `c2a6469`; workspace `2aee839`. Informe
    QA R4 con veredicto **bloqueado**; artefactos en `/tmp/napt-qa-home-r4/`
    (fuera de Git).

- **Videos EN/ES — cerrado (2026-12-09).** Páginas 30/31 con
  `template-videos.php`, CPT `videos` (`public=false`, sin rewrite) con 9
  entradas y orden por fecha descendente. Listado: 6 en página 1 con patrón
  `1,2,3,1,3,2` y 3 en página 2 con `1,2,3`, en EN y ES. Los iframes llenan el
  100% de la tarjeta en 1440/1024/768/390/360 (el `[embed]` de `wpautop` se
  corrige con CSS acotado). Los singles `/videos/<slug>/` y
  `/es/videos-es/<slug>/` son **404 intencional** por paridad con A (ver
  [`docs/09`](../docs/09-mapa-urls-y-redirects.md)). Sin regresión en Home,
  About ni Contact. Queda pendiente el QA visual final de Videos.

- **Services EN/ES — diferido a la Ola 3 (T-011).** En B son los placeholders
  26 (`/services/`) y 27 (`/es/servicios/`); en A son las páginas 30 y 475.
  Motivo: en A `/services/` **no es una landing**: es la **página de tienda de
  WooCommerce** (`woocommerce_shop_page_id = 30`) servida con el **archivo de
  categorías de producto** (4 filas alternadas imagen/texto, badge PayPal y
  sidebar con menú, categorías y carrito). `/es/servicios/` (475) está **vacía**
  y solo renderiza el H1. Sin categorías ni productos en B (Ola 3) no hay 1:1
  posible ni enlaces válidos; por decisión del arquitecto (2026-12-08) no se
  construye con contenido estático. Los placeholders 26/27 se mantienen sin
  editar para no dejar enlaces de menú rotos.
  **Criterios para retomarlo:**
  1. Categorías de producto EN/ES creadas en B con descripción e imágenes.
  2. Plantilla de archivo Woo del tema hijo en paridad 1:1 (filas alternadas +
     sidebar) con datos reales.
  3. Resuelto el mapeo `/services/` vs `/shop/` (ver
     [`docs/09`](../docs/09-mapa-urls-y-redirects.md)).
  4. QA 1:1 en 1440/1024/768/390/360 y verificación de enlaces.

## Siguiente

1. **T-010**: ola 2 de páginas corporativas (Home y sus residuales quedan en la
   fase final de ajustes de [`docs/15`](../docs/15-ajustes-finales.md)).
2. **T-011 / T-012**: ola 3 de tienda, redirects y SEO.
