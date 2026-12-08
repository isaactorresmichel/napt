# T-004 — Entorno local A e importación del dump

- **Estado:** 🚧 in_progress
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
     mysql -u root -proot wordpress_napt \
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

- [ ] Build de PHP 7.2/NGINX sin errores.
- [ ] MariaDB healthy.
- [ ] 93 tablas importadas.
- [ ] Home EN/ES responde 200.
- [ ] Admin accesible.
- [ ] 29 adjuntos cargan.
- [ ] Sin errores fatales en logs.
- [ ] Baseline visual capturado.
- [ ] Snapshot generado y documentado.

## Riesgos

- Emulación amd64 lenta/fallida en M4.
- Repos Debian EOL.
- Falta de gd (ya incluido).
- Puerto 8080 en `SERVER_PORT` (ya forzado en nginx).
- Credenciales del compose.

## Evidencia

Compose y Dockerfiles creados; pendiente build/up.
