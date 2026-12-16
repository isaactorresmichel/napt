---
name: napt-env-progressive
description: Levanta, verifica o detiene el entorno local del Plan C (napt-progressive, Bedrock + GeneratePress) con Docker. Se usa cuando hay que arrancar el sitio en http://napt-progressive.localhost:8100, revisar servicios auxiliares (Adminer 8101, MariaDB 3309, Mailpit 8026/1026) o ejecutar el smoke del Plan C.
---

# Entorno Plan C — progressive

El Plan C vive en `napt-progressive/`: Bedrock + GeneratePress free + tema hijo,
con el código horneado en las imágenes (sin bind mounts). Toda la operación pasa
por `scripts/env-progressive.sh`; esta skill **no añade lógica propia**.

## Cuándo usarla

- Arrancar o detener el entorno del Plan C en local.
- Comprobar servicios, HTTP y publicación de puertos antes de un smoke.
- Ejecutar el smoke estándar del workspace sobre el Plan C.

No usarla para A (`napt-legacy`), que tiene su propia skill `napt-env-a`. B (`archived/napt-next`) está archivado y su entorno retirado (ADR-009).

## Prerequisitos

- Docker Desktop corriendo, con Compose v2.
- Puertos: **8100** web, **8101** Adminer, **3309** MariaDB, **8026/1026** Mailpit.
- `napt-progressive/.env` existente (creado desde `.env.example`). El script
  solo comprueba que exista: **no lo lee ni lo imprime**.
- `napt-progressive.localhost` resuelve a `127.0.0.1` (si no, añadir
  `127.0.0.1 napt-progressive.localhost` a `/etc/hosts`).

## Comandos

| Comando | Efecto |
|---|---|
| `./scripts/env-progressive.sh up` | `up -d` **sin build** (imágenes existentes) |
| `./scripts/env-progressive.sh up --build` | rebuild + up (solo si se pide) |
| `./scripts/env-progressive.sh down` | detiene sin `-v`; conserva volúmenes |
| `./scripts/env-progressive.sh status` | solo lectura: servicios, HTTP y binds |
| `./scripts/env-progressive.sh smoke` | delega en `scripts/smoke-test.sh` |
| `./scripts/env-progressive.sh url` | imprime la URL y sale |
| `./scripts/env-progressive.sh help` | uso y variables |

Variables: `NAPT_PROG_DIR`, `NAPT_PROG_COMPOSE`, `NAPT_PROG_URL`,
`WAIT_TIMEOUT` (default 120 s). El smoke hereda `MIN_BYTES`/`TIMEOUT`.

Códigos de salida: `0` ok · `1` prerequisito/daemon · `2` uso · `3` drift
(puertos no loopback, servicio ausente, A tocada) · `4` timeout/HTTP.

## Verificación

- Web: <http://napt-progressive.localhost:8100> → `200`.
- Login: `/wp/wp-login.php` → `200`; REST: `/wp-json/` → `200`.
- Adminer: <http://localhost:8101>; Mailpit: <http://localhost:8026>.
- Volúmenes tras `down`/`up`: `napt_progressive_dev_db` y
  `napt_progressive_dev_uploads` deben seguir existiendo
  (`docker volume ls | grep napt_progressive`).
- `status` marca **drift (exit 3)** si algún puerto publica fuera de loopback;
  solo advierte, no modifica el compose.

## Problemas comunes

| Síntoma | Causa | Solución |
|---|---|---|
| `Falta …/.env` | `.env` no creado | `cp .env.example .env` y ajustar `DB_*` y salts |
| `El daemon de Docker no responde` | Docker Desktop apagado | Abrir Docker Desktop y repetir |
| `El host … no resuelve` | `/etc/hosts` incompleto | Añadir `127.0.0.1 napt-progressive.localhost` |
| `up` falla por imagen ausente | No hay build previo | `up --build` (requiere que se pida) |
| `status` exit 3 con `0.0.0.0:…` | Puertos publicados sin loopback | Reportar; no cambiar el compose sin confirmación |
| `smoke` falla solo en `/es/` | `return 301` de nginx envía body (el smoke exige 0 B) | Reportar (config nginx/D-79); no editar `default.conf` aquí |

## Límites

- **No** hacer push, deploy ni cambios DNS.
- **No** tocar `napt-legacy/` (A es inmutable).
- **No** usar `down -v`, `prune`, ni borrar volúmenes.
- **No** ejecutar `--build` salvo que se pida explícitamente.
- **No** importar/exportar BD ni imprimir secretos.
- Si el pedido deriva en cambiar código, `docker-compose.yml`, `default.conf` u
  otra configuración, **detenerse y pedir confirmación**.

## Advertencia

No hay bind mounts: editar archivos del host no cambia los contenedores hasta
reconstruir. Los cambios de puertos y de nginx quedan fuera de esta skill.
