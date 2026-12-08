# 07 — Entorno local A (legacy)

**Estado:** compose validado, imágenes construidas y BD importada (93 tablas). Avisos PHP silenciados en el HTML y enviados a logs (ver “Errores PHP, avisos y logs”).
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

### Rebuild solo de PHP

Si solo cambia el Dockerfile de PHP (por ejemplo el pool), no hace falta rebuild de NGINX:

```bash
docker compose -f .docker/docker-compose.local.yml build php-fpm
docker compose -f .docker/docker-compose.local.yml up -d php-fpm

# Comprobar la configuración efectiva del pool (clear_env, php_admin_*)
docker exec napt-legacy-php-fpm php-fpm -tt

# Logs (stderr del contenedor: avisos PHP incluidos)
docker compose -f .docker/docker-compose.local.yml logs --tail=200 php-fpm
```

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

## Errores PHP, avisos y logs

El legacy corre sobre PHP 7.2 con plugins de 2019. LayerSlider llama a
`create_function()` en `public/content/plugins/layerslider/wp/widgets.php:4`, que
en PHP 7.2 emite un `Deprecated`. Al imprimirse en el HTML **antes** de las
cabeceras, rompía redirects: `/es/` y `/app/wp-admin/` devolvían `200` con un
cuerpo de avisos en lugar de `301`/`302`.

Solución (solo capa Docker local, sin tocar `config/` ni el código legacy): el
pool de PHP-FPM fija directivas **inmutables** con `php_admin_flag`/`php_admin_value`:

```ini
php_admin_flag[display_errors] = off
php_admin_flag[log_errors] = on
php_admin_value[error_log] = /proc/self/fd/2
clear_env = no
```

- `php_admin_*` no se puede sobrescribir con `ini_set()`, así que `WP_DEBUG`
  (`true` en `WP_ENV=development`) no vuelve a activar `display_errors`.
- `WP_DEBUG` y `WP_ENV` **no** se modifican.
- Los avisos no se pierden: `error_log` apunta al stderr del worker
  (`/proc/self/fd/2`) y `catch_workers_output = yes` los publica en los logs del
  contenedor:

```bash
docker compose -f .docker/docker-compose.local.yml logs -f php-fpm | \
  grep -E "Deprecated|Warning|Fatal"
```

Ejemplo real:

```text
napt-legacy-php-fpm | [..] WARNING: [pool www] child 7 said into stderr:
"NOTICE: PHP message: PHP Deprecated: Function create_function() is deprecated
in /var/www/html/public/content/plugins/layerslider/wp/widgets.php on line 4"
```

Verificar que la configuración efectiva es la esperada:

```bash
docker exec napt-legacy-php-fpm php-fpm -tt 2>&1 | \
  grep -E "clear_env|php_admin_(flag|value)\[(display_errors|log_errors|error_log)\]"
```

Debe mostrar `clear_env = no`, `display_errors = 0`, `log_errors = 1` y
`error_log = /proc/self/fd/2`, y terminar con
`configuration file /usr/local/etc/php-fpm.conf test is successful`.

---

## Smoke test

```bash
./scripts/smoke-test.sh http://napt-legacy.localhost:8080
```

El script valida, no solo el status:

- `/` `200`, HTML ≥ 5 KiB, con `<title>` y sin avisos PHP.
- `/es/` `301` a `/es/inicio/` (alias) y `/es/inicio/` `200` con HTML válido.
- `/app/wp-admin/` `302` al login y `/app/wp-login.php` `200`.
- `/wp-json/` y `/feed/` `200` (sin exigir `<title>`).
- Falla si el cuerpo contiene HTML de avisos
  (`Deprecated|Notice|Warning|Fatal error|Cannot modify header information`).

Verificar manualmente:

- [ ] Home EN `200` y tema `napt`.
- [ ] `/es/` `301` → `/es/inicio/` y `/es/inicio/` `200`.
- [ ] `/app/wp-login.php` carga.
- [ ] Login con usuario de prueba.
- [ ] `/shop/` y un producto `200`.
- [ ] Las 29 imágenes de 2017 cargan.
- [ ] Menús EN/ES.
- [ ] Formulario de contacto (sin enviar correo real).
- [ ] Logs sin errores fatales (los avisos sí aparecen en logs, no en HTML).

---

## Baseline visual 1:1

Con A corriendo, capturar screenshots de:

- Home EN/ES, About, Services, Videos, Contact, Terms, Blog.
- Shop (solo EN), producto, carrito, checkout y mi cuenta.
- Breakpoints 1440, 1024, 768, 390.

**Excepciones de A:**

- **Shop ES:** la página ES del Shop (ID 480) está en borrador y sin slug;
  `/es/tienda/` responde `404`. No se captura `shop-es`: `/es/tienda/` es un
  objetivo de B, no una URL publicada de A. Se documenta la excepción y se
  compara solo `/shop/`.
- **Checkout y cuenta:** se capturan con estado controlado. Cuenta en contexto
  anónimo (destino final tras redirects); checkout con el producto 137 en el
  carrito y solo si la URL final es `/checkout/` con `200`. Si redirige al
  carrito u otra ruta, se registra el redirect y no se guarda como checkout.
  En A `woocommerce_force_ssl_checkout=yes` manda `/checkout/` y `/my-account/`
  a `https://…:8080`, que el entorno local no sirve: el script lo registra como
  no capturado con la razón.

Cada ejecución escribe `manifest.json` (página, breakpoint, URL solicitada, URL
final, status, capturada y razón). Guardar las capturas en
`docs/visual-baseline/` (o fuera de git si pesa demasiado) y usar como
referencia para B. Ver [`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md).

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
| `/es/` o admin devuelven `200` con avisos en el body | `Deprecated` de LayerSlider sale antes de las cabeceras | `php_admin_flag[display_errors]=off` en el pool; rebuild de `php-fpm` |
| No se ven los avisos en ningún sitio | `display_errors` off sin `log_errors` | El pool ya fija `log_errors=on` y `error_log=/proc/self/fd/2` |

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
- [ ] Home EN/ES responde 200 (`/es/` hace `301` a `/es/inicio/`).
- [ ] HTML sin avisos PHP; avisos visibles en `logs php-fpm`.
- [ ] Admin accesible (`/app/wp-admin/` → `302` al login).
- [ ] 29 adjuntos cargan.
- [ ] Baseline visual capturado.
- [ ] Snapshot post-importación con `scripts/db-export.sh legacy`.
