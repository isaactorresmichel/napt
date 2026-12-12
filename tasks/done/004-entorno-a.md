# T-004 — Entorno local A e importación del dump

- **Estado:** ✅ done (2026-12-11; snapshot post-importación generado y documentado)
- **Prioridad:** alta
- **Depende de:** T-002
- **Documentos:** [`docs/07-entorno-a-legacy.md`](../../docs/07-entorno-a-legacy.md), [`docs/11-docker-sin-bind-mounts.md`](../../docs/11-docker-sin-bind-mounts.md)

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
- [x] Snapshot generado y documentado (`scripts/db-export.sh legacy`): `legacy-20261211-182524.sql`, 4.6M, SHA-256 `f8d1e9c…3fc3` (2026-12-11).

## Riesgos

- Emulación amd64 lenta/fallida en M4.
- Repos Debian EOL.
- Falta de gd (ya incluido).
- Puerto 8080 en `SERVER_PORT` (ya forzado en nginx).
- Credenciales del compose.

## Evidencia

Runbook [`docs/07`](../../docs/07-entorno-a-legacy.md): imágenes construidas, BD con 93
tablas, avisos PHP a logs, override local de force SSL y baseline aceptado
(92 entradas, 0 fallos, 2026-12-08).

Snapshot post-importación (2026-12-11, `./scripts/db-export.sh legacy`):

| Campo | Valor |
|---|---|
| Fecha | 2026-12-11, 18:25 (hora local) |
| Ruta | `napt-legacy/db/dumps/legacy-20261211-182524.sql` |
| Tamaño | 4 769 357 bytes (4.6M) |
| SHA-256 | `f8d1e9c03254128f59c0abed2a0dc6b5aabe3969e1ac7ede2708aa8d73bf3fc3` |
| Tablas | 93 (`CREATE TABLE`) |

El `.sql` no se versiona (`*.sql` en `.gitignore`) y contiene PII: no se comparte.
