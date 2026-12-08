# T-006 — Scaffolding Bedrock + Docker de B

- **Estado:** ⏸ blocked
- **Prioridad:** alta
- **Depende de:** T-005
- **Documentos:** [`docs/08-entorno-b-next.md`](../docs/08-entorno-b-next.md), [`docs/adr/001-stack-next.md`](../docs/adr/001-stack-next.md)

## Contexto

Crear el esqueleto del sitio nuevo, sin contenido, reproducible y listo para instalar WordPress + Elementor.

## Pasos

1. `composer create-project roots/bedrock napt-next`.
2. Crear `docker/`:
   - `php/Dockerfile` (PHP 8.4 + extensiones).
   - `nginx/default.conf`.
   - `mariadb/init/01-database.sql`.
3. Crear `docker-compose.yml`:
   - mariadb 11.4
   - php-fpm
   - nginx 8090
   - wp-cli
   - adminer 8091
   - mailpit
4. Crear `.env.example` y `.env` local.
5. Configurar `config/environments/development.php`.
6. Añadir `Makefile` con `up`, `down`, `reset`, `wp`.
7. Crear `README.md` de B.
8. Versionar en git (`main`).

## Criterios de aceptación

- [ ] `docker compose up -d --build` funciona.
- [ ] Servicios healthy.
- [ ] `.env.example` documentado y `.env` ignorado.
- [ ] `composer install` reproducible.
- [ ] README con comandos.
- [ ] Sin secretos en git.

## Evidencia

(pendiente)
