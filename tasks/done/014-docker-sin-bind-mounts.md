# T-014 — Docker sin bind mounts (A/B)

- **Estado:** ✅ done
- **Prioridad:** alta
- **Depende de:** T-005
- **Documentos:** [`docs/11-docker-sin-bind-mounts.md`](../../docs/11-docker-sin-bind-mounts.md)

## Contexto

Los bind mounts del código son lentos en macOS. Se decidió hornear el código en imágenes y usar volúmenes solo para datos.

## Entregables

- A: `.docker/docker-compose.local.yml`, `.docker/local/php.Dockerfile`, `.docker/local/nginx.Dockerfile`, `.docker/local/nginx.conf`, `.dockerignore`.
- B: `docker-compose.yml`, `docker/app/Dockerfile`, `docker/nginx/default.conf`, `.dockerignore`.
- Volúmenes nombrados para BD/uploads.
- Sin `.:/app` en ningún compose.

## Criterios de aceptación

- [x] Sin bind mounts de código.
- [x] Volúmenes solo para datos.
- [x] `.env` fuera de la imagen.
- [x] Documentación de rebuild.
- [x] `docker compose config` validado en A y B.
- [x] Build/up validado (A importado y B instalado).

## Evidencia

Archivos creados en A y B. Build/up evidenciado por [`docs/07`](../../docs/07-entorno-a-legacy.md)
(A con 93 tablas y baseline 92/92) y [`docs/08`](../../docs/08-entorno-b-next.md)
(B instalado y operativo). Detalle en [`docs/11`](../../docs/11-docker-sin-bind-mounts.md).
