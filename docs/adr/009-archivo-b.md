# ADR-009 — Archivo y retirada de B (`napt-next`)

- **Estado:** aceptado
- **Fecha:** 2026-12-16
- **Decisores:** usuario (decisión de negocio), developer (ejecución)

## Contexto

El proyecto principal es el **Plan C** (`napt-progressive/`). La ruta B
(`napt-next/`: Bedrock + Elementor Pro + tema hijo) quedó congelada el
2026-12-13 y su ambiente local detenido. Mantener su código, contenedores,
volúmenes e imágenes en el workspace y en Docker consumía espacio y generaba
ambigüedad sobre cuál es el sitio vigente.

## Decisión

Archivar B y retirar su entorno local tras un respaldo verificado y una prueba
de restauración:

- **C** (`napt-progressive/`) es el proyecto principal y fuente de verdad.
- **B** se movió a `archived/napt-next/` (se conserva el repo git anidado y su
  commit `4055397d82be6c5a47196d9a50725161e09183e3`, rama `main`).
- `/archived/` se añadió al `.gitignore` raíz; nada de `archived/` se versiona.
- Se retiraron los contenedores, los volúmenes `napt-next_napt_next_db` y
  `napt-next_napt_next_uploads` y las imágenes `napt-next-nginx` /
  `napt-next-php-fpm`. No se ejecutó `docker prune` global.
- A (`napt-legacy/`) y C no se tocaron.

## Respaldo

- Destino (fuera del workspace/repo):
  `$HOME/Desktop/napt-archive/backups/napt-next/20261216-113954/` (`chmod 700`).
- Contenido: dump comprimido de `napt_next` (108 tablas), tar de uploads (269
  archivos), copia de los 3 dumps históricos de `napt-next/db/dumps/`,
  `SHA256SUMS` y `manifest.md`.
- Verificación: `gzip -t` OK, `CREATE TABLE` = 108 = tablas origen, `tar -tzf`
  OK, `shasum -a 256 -c SHA256SUMS` OK.
- Prueba de restauración en contenedor/volumen temporal `mariadb:11.4` (sin
  puertos publicados): 108 tablas restauradas; temporales eliminados después.
- No se copiaron `.env` ni valores de secretos al repositorio ni al manifest.

## Qué se archivó

En `archived/` (fuera de git, ignorado):

- `archived/napt-next/` — código completo de B (incluye `.env` y dumps locales,
  nunca versionados).
- `archived/docs/06-plan-migracion-elementor.md`
- `archived/docs/08-entorno-b-next.md`
- `archived/docs/15-ajustes-finales.md`
- `archived/scripts/env-b-up.sh`
- `archived/scripts/visual-qa-woo.mjs` (QA 1:1 Woo A↔B, T-011)
- `archived/scripts/wp-migrate-woo-catalog.php` (migración Woo A→B)
- `archived/skills/napt-env-b/` (skill retirada de las activas)

## Documentación actualizada

- `README.md`, `AGENTS.md`, `tasks/README.md`, `scripts/README.md`.
- `docs/10`, `docs/11`, `docs/13`, `docs/14`, `docs/19-plan-c.html` y
  `docs/20-plan-produccion-c12.html` (referencias y exclusiones de `/archived/`).
- `scripts/db-export.sh`, `scripts/db-import.sh`, `scripts/db-sanitize.sh`:
  el target `next` apunta a `archived/napt-next` y queda documentado como
  archivado; `scripts/smoke-test.sh` solo actualiza comentarios.
- `.opencode/agents/architect.md`, `.opencode/agents/developer.md`,
  `.opencode/skills/napt-env-progressive/SKILL.md`.
- `napt-progressive/scripts/prepare-plugins.sh`: solo comentario.
- `docs/12-paridad-visual-1a1.md` sigue vigente para los criterios 1:1 (A↔C);
  sus referencias históricas a B se conservan. `docs/qa/**` y `tasks/done/**`
  se mantienen históricos.

## Consecuencias

- El árbol activo queda A (`napt-legacy/`), C (`napt-progressive/`) y el
  archivo local ignorado `archived/`.
- `archived/` no está respaldado por git; su respaldo vive fuera del workspace.
- El target `next` de los scripts de BD no es operativo sin rearmar el entorno
  archivado.

## Pendientes

- Definir política de retención del backup externo de B
  (`$HOME/Desktop/napt-archive/backups/napt-next/`): cuándo se puede eliminar o
  si se conserva como archivo histórico.
- Si se necesita reactivar B: reconstruir imágenes/volúmenes desde
  `archived/napt-next/` y el backup, con decisión explícita; no se hace por
  defecto.
