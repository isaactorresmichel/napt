---
name: napt-env-b
description: Levanta, verifica o detiene el entorno nuevo B (napt-next, Bedrock + Elementor) en local con Docker. Se usa cuando hay que arrancar el sitio nuevo tras un rebuild de imágenes, comprobar que responde en http://napt-next.localhost:8090 o revisar sus servicios auxiliares.
---

# Entorno B — next (sitio nuevo)

B es la **fuente de verdad** del sitio nuevo. El código se hornea en las
imágenes: cualquier cambio de código exige rebuild.

## Cuándo usarla

- Arrancar B tras cambiar código, compose o build.
- Verificar que el sitio responde y que `mariadb`/`php-fpm`/`nginx` están arriba.
- Detener el stack sin perder la BD ni los uploads.

## Prerequisitos

- Docker Desktop corriendo, con Compose v2.
- Puertos libres: 8090 (web), 8091 (Adminer), 3308 (MariaDB), 8025/1025 (Mailpit).
- `napt-next/.env` existente (creado desde `.env.example`); el script solo
  comprueba que exista, no lo lee ni lo imprime.

## Comando recomendado

```bash
./scripts/env-b-up.sh
```

Hace build + up, espera hasta 120 s y reporta URL y código HTTP. Flags:

| Flag | Efecto |
|---|---|
| `--no-build` | `up` con las imágenes existentes |
| `--rebuild` | reconstruye aunque el stack ya esté arriba |
| `--down` | detiene el stack y conserva BD y uploads |
| `--url` / `--print` | imprime solo la URL |
| `--help` | uso y variables |

Variables: `NAPT_NEXT_DIR`, `NAPT_NEXT_COMPOSE`, `NAPT_NEXT_URL`,
`WAIT_TIMEOUT`.

## Verificación

- Web: <http://napt-next.localhost:8090> → `200` (acepta `2xx`/`3xx`).
- Admin: `/wp/wp-admin/` → login; WP-CLI como `www-data`.
- Smoke test: `./scripts/smoke-test.sh http://napt-next.localhost:8090`.
- Correo de pruebas: Mailpit en <http://localhost:8025>.

Si el nombre no resuelve, añadir `127.0.0.1 napt-next.localhost` a `/etc/hosts`.

## Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| `Falta …/.env` | `.env` no creado | `cp .env.example .env` y ajustar `DB_*` y salts |
| `El daemon de Docker no responde` | Docker Desktop apagado | Abrir Docker Desktop y repetir |
| HTTP `000` / no resuelve | `/etc/hosts` sin la entrada | Añadir `127.0.0.1 napt-next.localhost` |
| `200` pero sin cambios de código | Imagen vieja (sin bind mounts) | Repetir con `--rebuild` |
| Timeout de 120 s | Build lento o MariaDB sin arrancar | `cd napt-next && docker compose logs --tail=50` |
| Uploads o caché vacíos tras recrear | Volumen/artefactos de WP Rocket | `cd napt-next && make rocket-init` |

## Advertencia

No hay bind mounts: editar archivos del host no cambia el contenedor hasta
reconstruir. El script nunca usa `down -v`.
