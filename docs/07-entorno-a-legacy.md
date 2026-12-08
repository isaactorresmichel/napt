# 07 — Entorno local A (legacy)

**Estado:** compose creado, pendiente de build/up e importación (T-004).
**Objetivo:** levantar el respaldo heredado en local para consultarlo, exportar contenido y capturar baseline visual. **No se actualiza ni se modifica.**

---

## Requisitos

- Docker Desktop **corriendo** (28.1.1 instalado).
- Apple Silicon (M4) con **Rosetta** habilitado para imágenes amd64.
- Puertos libres: 8080, 8081, 3307.
- ~15 GB de espacio libre.
- `napt-legacy/db/dumps/wordpress.napt-2026-12-08.sql` presente.

---

## Puertos y dominio

| Servicio | Host | Contenedor |
|---|---:|---:|
| NGINX | 8080 | 80 |
| Adminer | 8081 | 8080 |
| MariaDB | 3307 | 3306 |

Dominio local: `napt-legacy.localhost`.

Si no resuelve, añadir a `/etc/hosts`:

```text
127.0.0.1 napt-legacy.localhost
```

---

## Arquitectura sin bind mounts

```text
Host                         Docker
────────────────────────────────────────────────────────
napt-legacy/  ──build──▶  php-fpm (amd64)  /var/www/html
                       └─  nginx (arm64)   /var/www/html/public
mariadb:10.11  ──────▶  volumen nombrado napt_legacy_db
db/dumps/*.sql ──stdin─▶  importación manual
```

- **No** se monta el código desde el host.
- El código se copia a las imágenes en build.
- La BD usa un volumen nombrado.
- El dump se importa desde el host vía `stdin`, sin bind mount.

### Archivos creados

```text
napt-legacy/
├── .docker/
│   ├── docker-compose.local.yml
│   └── local/
│       ├── php.Dockerfile
│       ├── nginx.Dockerfile
│       └── nginx.conf
└── .dockerignore
```

Los archivos originales del legacy (`.docker/docker-compose-services.yml`, `Dockerfile`, etc.) se conservan intactos.

Estos archivos viven en la rama **`local/docker`** de A. El snapshot congelado sigue en `legacy/frozen` y en el tag `legacy-snapshot-2026-12-08`.

El compose fue validado con `docker compose config` (sin errores de sintaxis). El build/up queda pendiente de Docker Desktop.

---

## Build y arranque

```bash
cd ~/Desktop/napt-workspace/napt-legacy

# 1. Build de imágenes (PHP 7.2 amd64 + NGINX)
docker compose -f .docker/docker-compose.local.yml build

# 2. Levantar
docker compose -f .docker/docker-compose.local.yml up -d

# 3. Ver estado
docker compose -f .docker/docker-compose.local.yml ps
```

El primer build de PHP 7.2 puede tardar por Rosetta y por el patch de repos Debian EOL.

---

## Importación del dump

El dump no está dentro de la imagen (`.dockerignore` excluye `db/`). Se importa desde el host:

```bash
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -proot wordpress_napt \
  < db/dumps/wordpress.napt-2026-12-08.sql
```

Verificar:

```bash
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -proot -N -e \
  "SELECT COUNT(*) FROM information_schema.tables WHERE table_schema='wordpress_napt';"
```

Debe devolver **93**.

Si hay que reimportar desde cero:

```bash
docker compose -f .docker/docker-compose.local.yml down -v
docker compose -f .docker/docker-compose.local.yml up -d
# repetir importación
```

---

## Variables de entorno

El compose pasa las variables al contenedor PHP:

```yaml
USE_MYSQL: "true"
DB_NAME: wordpress_napt
DB_USER: wp_napt
DB_PASSWORD: napt_local_dev
DB_HOST: mariadb:3306
DB_CHARSET: utf8mb4
DB_COLLATE: utf8mb4_unicode_ci
DB_PREFIX: wp_
WP_ENV: development
DISABLE_WP_CRON: "true"
```

`config/application.php` calcula `WP_HOME`/`WP_SITEURL` con `SERVER_NAME` y `SERVER_PORT`. NGINX fuerza `SERVER_PORT 8080` para que las URLs incluyan el puerto correcto.

> Si cambias el puerto publicado (por ejemplo de `8080` a `8082`), actualiza también `fastcgi_param SERVER_PORT` en `.docker/local/nginx.conf` y el `ports` del compose.

---

## Smoke test

```bash
./scripts/smoke-test.sh http://napt-legacy.localhost:8080
```

Verificar manualmente:

- [ ] Home EN `200` y tema `napt`.
- [ ] `/es/` `200`.
- [ ] `/app/wp-login.php` carga.
- [ ] Login con usuario de prueba.
- [ ] `/shop/` y un producto `200`.
- [ ] Las 29 imágenes de 2017 cargan.
- [ ] Menús EN/ES.
- [ ] Formulario de contacto (sin enviar correo real).
- [ ] Logs sin errores fatales.

---

## Baseline visual 1:1

Con A corriendo, capturar screenshots de:

- Home EN/ES, About, Services, Videos, Contact, Terms, Blog.
- Shop, producto, carrito, checkout, mi cuenta.
- Breakpoints 1440, 1024, 768, 390.

Guardar en `docs/visual-baseline/` (o fuera de git si pesa demasiado) y usar como referencia para B. Ver [`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md).

---

## Problemas esperados

| Problema | Causa | Solución |
|---|---|---|
| `exec format error` o lentitud | PHP 7.2 amd64 en M4 | Habilitar Rosetta; `platform: linux/amd64` |
| `apt-get update` falla | Debian EOL | El Dockerfile ya apunta a `archive.debian.org`; revisar si el base usa otra ruta |
| `imagecreate()` undefined | Falta gd | Ya incluido en `php.Dockerfile` |
| `Error establishing DB connection` | Host/puerto | `DB_HOST=mariadb:3306`; revisar healthcheck |
| URLs sin `:8080` | `SERVER_PORT` | Ya forzado en `nginx.conf` |
| `Access denied` | Usuario/DB | Revisar `MYSQL_*` y variables del compose |
| Página en blanco | PHP 7.2 + plugin viejo | Revisar logs; es esperado en partes del legacy |

---

## Seguridad

- A solo en localhost; no exponer a Internet.
- `/dev/` e `/info.php` bloqueados en NGINX local (404).
- `.dockerignore` excluye `config/.env`, `config/password.php`, `public/dev`, `public/info.php` y logs operativos: no van dentro de la imagen.
- No reutilizar credenciales del dump.
- No commitear `db/dumps`.

---

## Criterios de aceptación

- [ ] Build de PHP 7.2 y NGINX sin errores.
- [ ] MariaDB healthy.
- [ ] 93 tablas importadas.
- [ ] Home EN/ES responde 200.
- [ ] Admin accesible.
- [ ] 29 adjuntos cargan.
- [ ] Baseline visual capturado.
- [ ] Snapshot post-importación con `scripts/db-export.sh legacy`.
