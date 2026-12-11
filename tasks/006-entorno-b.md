# T-006 — Scaffolding Bedrock + Docker de B

- **Estado:** ✅ done (scaffolding validado: build/up y `docker compose config`; instalación en T-007, lock en T-017)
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
- [x] `docker compose config` válido.
- [x] Build/up validado (B opera: WordPress instalado y páginas base).
- [ ] `composer.lock` extraído y versionado → **fuera de alcance de esta tarea**; se sigue en T-017.
- [ ] WordPress instalado → **alcance de T-007** (ya verificado allí).

## Evidencia

Scaffolding completo en `napt-next/`; build y arranque evidenciados por
[`docs/08`](../docs/08-entorno-b-next.md) (WordPress 7.1.5 instalado, tema hijo y
plugins activos, Polylang EN/ES). El `composer.lock` queda en T-017 y la
instalación en T-007.
