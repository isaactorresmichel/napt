# T-006 — Scaffolding Bedrock + Docker de B

- **Estado:** 🚧 in_progress
- **Prioridad:** alta
- **Depende de:** T-005
- **Documentos:** [`docs/08-entorno-b-next.md`](../docs/08-entorno-b-next.md), [`docs/11-docker-sin-bind-mounts.md`](../docs/11-docker-sin-bind-mounts.md)

## Contexto

Crear el esqueleto del sitio nuevo, sin contenido, reproducible y sin bind mounts.

## Entregables

- Bedrock base en `napt-next`.
- `composer.json` con WordPress 7.1.5.
- `config/application.php` y `config/environments/*`.
- `web/index.php`, `web/wp-config.php`.
- Tema hijo `hello-elementor-napt`.
- Plugins descargados en `web/app/plugins`.
- Hello Elementor en `web/app/themes`.
- `docker/app/Dockerfile` (stages builder/php/nginx).
- `docker/nginx/default.conf`.
- `docker-compose.yml` (mariadb, php-fpm, nginx, adminer, mailpit).
- `.env.example`, `.env` local.
- `.dockerignore`, `.gitignore`.
- `Makefile`, `README.md`.

## Criterios de aceptación

- [x] Estructura Bedrock creada.
- [x] Tema hijo creado.
- [x] Plugins/temas extraídos.
- [x] Compose sin bind mounts.
- [x] `.env` fuera de git.
- [ ] `docker compose config` válido.
- [ ] Build/up validado.
- [ ] `composer.lock` extraído y versionado.
- [ ] WordPress instalado (T-007).

## Evidencia

Archivos creados; pendiente build/up.
