---
name: napt-env-a
description: Levanta, verifica o detiene el entorno legacy A (napt-legacy) en local con Docker. Se usa cuando hay que consultar el sitio heredado, exportar contenido, capturar baseline visual o comprobar que A responde en http://napt-legacy.localhost:8080.
---

# Entorno A — legacy (solo consulta)

A es la **referencia histórica congelada**. Se levanta para leerla; nunca se
edita código, contenido, compose ni el snapshot.

## Cuándo usarla

- Consultar páginas, contenido, menús o datos del legacy.
- Exportar la BD o capturar el baseline visual 1:1.
- Comprobar por qué A no responde o detenerlo al terminar.

## Prerequisitos

- Docker Desktop corriendo, con Compose v2.
- Rosetta habilitado (PHP 7.2 corre como `linux/amd64` en Apple Silicon).
- Puertos libres: 8080 (web), 8081 (Adminer), 3307 (MariaDB).
- `napt-legacy/db/dumps/wordpress.napt-2026-12-08.sql` presente (para reimportar).

## Comando recomendado

```bash
./scripts/env-a-up.sh
```

Hace build + up, espera hasta 120 s y reporta URL y código HTTP. Flags:

| Flag | Efecto |
|---|---|
| `--no-build` | `up` con las imágenes existentes |
| `--rebuild` | reconstruye aunque el stack ya esté arriba |
| `--down` | detiene el stack y **conserva** el volumen de BD |
| `--url` / `--print` | imprime solo la URL |
| `--help` | uso y variables |

Variables: `NAPT_LEGACY_DIR`, `NAPT_LEGACY_COMPOSE`, `NAPT_LEGACY_URL`,
`WAIT_TIMEOUT`.

## Verificación

- Web: <http://napt-legacy.localhost:8080> → `200` (acepta `2xx`/`3xx`).
- Admin: `/app/wp-admin/` → `302` al login; `/app/wp-login.php` → `200`.
- Datos: `93` tablas en `wordpress_napt`.
- Smoke test: `./scripts/smoke-test.sh http://napt-legacy.localhost:8080`.

Si el nombre no resuelve, añadir `127.0.0.1 napt-legacy.localhost` a `/etc/hosts`.

## Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| `El daemon de Docker no responde` | Docker Desktop apagado | Abrir Docker Desktop y repetir |
| `No existe el compose de A` | Ruta distinta o rama equivocada | Ajustar `NAPT_LEGACY_COMPOSE` |
| HTTP `000` / no resuelve | `/etc/hosts` sin la entrada | Añadir `127.0.0.1 napt-legacy.localhost` |
| Timeout tras 120 s | MariaDB no llega a *healthy* | `docker compose -f napt-legacy/.docker/docker-compose.local.yml logs --tail=50 mariadb` |
| `exec format error` o build muy lento | amd64 sin Rosetta | Habilitar Rosetta en Docker Desktop |
| `Error establishing DB connection` | BD sin importar | `./scripts/db-import.sh legacy <dump.sql>` |
| Checkout/cuenta redirigen a `https://…:8080` | `woocommerce_force_ssl_checkout=yes` | Override local en `docs/07-entorno-a-legacy.md` |

## Advertencia

A es **inmutable**: no actualizar plugins, no editar contenido, no importar datos
nuevos. Cualquier cambio va en B. El script nunca usa `down -v`.
