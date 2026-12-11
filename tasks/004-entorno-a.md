# T-004 — Entorno local A e importación del dump

- **Estado:** 🚧 in_progress (build/up, importación, smoke y baseline verificados; falta el snapshot post-importación)
- **Prioridad:** alta
- **Depende de:** T-002
- **Documentos:** [`docs/07-entorno-a-legacy.md`](../docs/07-entorno-a-legacy.md), [`docs/11-docker-sin-bind-mounts.md`](../docs/11-docker-sin-bind-mounts.md)

## Contexto

El legacy está congelado. Se creó un compose local **sin bind mounts** para levantarlo con imágenes y poder consultarlo/capturar baseline.

## Pasos

1. Iniciar Docker Desktop y verificar Rosetta.
2. Validar `docker compose -f .docker/docker-compose.local.yml config`.
3. Build:
   ```bash
   docker compose -f .docker/docker-compose.local.yml build
   ```
4. Levantar y esperar healthcheck.
5. Importar el dump:
   ```bash
   docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
     mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress_napt \
     < db/dumps/wordpress.napt-2026-12-08.sql
   ```
6. Ejecutar smoke test.
7. Capturar baseline visual.
8. Generar snapshot post-importación con `scripts/db-export.sh legacy`.

## Archivos creados

- `.docker/docker-compose.local.yml`
- `.docker/local/php.Dockerfile`
- `.docker/local/nginx.Dockerfile`
- `.docker/local/nginx.conf`
- `.dockerignore`

Los archivos originales del legacy no se modifican.

## Criterios de aceptación

- [x] Build de PHP 7.2/NGINX sin errores (`docs/07`, estado del entorno).
- [x] MariaDB healthy.
- [x] 93 tablas importadas.
- [x] Home EN/ES responde 200.
- [x] Admin accesible.
- [x] 29 adjuntos cargan.
- [x] Sin errores fatales en logs (avisos en logs, HTML limpio).
- [x] Baseline visual capturado (92/92, 2026-12-08).
- [ ] Snapshot generado y documentado (`scripts/db-export.sh legacy`): **sin evidencia**; `napt-legacy/db/dumps/` solo contiene el dump original.

## Riesgos

- Emulación amd64 lenta/fallida en M4.
- Repos Debian EOL.
- Falta de gd (ya incluido).
- Puerto 8080 en `SERVER_PORT` (ya forzado en nginx).
- Credenciales del compose.

## Evidencia

Runbook [`docs/07`](../docs/07-entorno-a-legacy.md): imágenes construidas, BD con 93
tablas, avisos PHP a logs, override local de force SSL y baseline aceptado
(92 entradas, 0 fallos, 2026-12-08). Único criterio sin evidencia: el snapshot
post-importación con `scripts/db-export.sh legacy`.
