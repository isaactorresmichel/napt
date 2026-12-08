# T-004 — Entorno local A e importación del dump

- **Estado:** ⏳ pending
- **Prioridad:** alta
- **Depende de:** T-002
- **Documentos:** [`docs/07-entorno-a-legacy.md`](../docs/07-entorno-a-legacy.md)

## Contexto

El legacy está congelado pero aún no se ha ejecutado localmente. Necesitamos validar que el dump restaura correctamente y poder consultar el sitio para la migración.

## Pasos

1. Iniciar Docker Desktop y verificar Rosetta.
2. Ajustar `config/.env` para Docker (`DB_HOST=mariadb:3306`, usuario/base).
3. Actualizar `.docker/docker-compose-services.yml`:
   - MariaDB 10.6/10.11 con healthcheck.
   - Base `wordpress_napt`, usuario `wp_napt`.
   - Puertos 8080/8081/3307.
   - `php-fpm` con `platform: linux/amd64`.
4. Actualizar `.docker/php-fpm/Dockerfile`:
   - Repos Debian archive.
   - Extensión `gd` y `exif`.
   - Xdebug opcional.
5. Ajustar NGINX local (`napt-legacy.localhost`).
6. Levantar y esperar healthcheck.
7. Importar el dump.
8. Ejecutar smoke test.
9. Generar snapshot post-importación con `scripts/db-export.sh legacy`.

## Criterios de aceptación

- [ ] MariaDB healthy.
- [ ] 93 tablas importadas.
- [ ] Home EN/ES responde 200.
- [ ] Admin accesible.
- [ ] 29 adjuntos cargan.
- [ ] Sin errores fatales en logs.
- [ ] Snapshot generado y documentado.

## Riesgos

- Emulación amd64 lenta/fallida en M4.
- Repos Debian stretch EOL.
- Falta de gd.
- Credenciales del `.env` no coinciden con el compose.

## Evidencia

(pendiente)
