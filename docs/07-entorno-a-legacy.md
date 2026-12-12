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

El compose fue validado con `docker compose config` (sin errores de sintaxis) y el
build/up **ya se completó**: las imágenes están construidas y la BD importada
(ver el estado al inicio del runbook y “Build y arranque”).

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

**Atajo:** `./scripts/env-a-up.sh` hace build + up, espera hasta 120 s y reporta
la URL con su código HTTP; `--down` detiene el stack sin borrar la BD. Skill de
OpenCode: `napt-env-a`. El script no modifica A.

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

> **Credenciales fuera de la documentación.** `MYSQL_ROOT_PASSWORD`, `DB_USER` y
> `DB_PASSWORD` se definen en la configuración local no versionada de A
> (`config/.env` y el compose local); este documento no reproduce sus valores.
> Exporta las variables en la shell antes de ejecutar los comandos.

El dump no está dentro de la imagen (`.dockerignore` excluye `db/`). Se importa desde el host:

```bash
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress_napt \
  < db/dumps/wordpress.napt-2026-12-08.sql
```

Verificar:

```bash
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -p"$MYSQL_ROOT_PASSWORD" -N -e \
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
DB_USER: <usuario local>
DB_PASSWORD: <clave local>
DB_HOST: mariadb:3306
DB_CHARSET: utf8mb4
DB_COLLATE: utf8mb4_unicode_ci
DB_PREFIX: wp_
WP_ENV: development
DISABLE_WP_CRON: "true"
```

Los valores reales de `DB_USER` y `DB_PASSWORD` están en la configuración local no
versionada; no se documentan.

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

## Override local de force SSL (solo BD local)

A local **no sirve HTTPS**; el snapshot de A mantiene
`woocommerce_force_ssl_checkout=yes` en su opción de BD. Eso manda
`/checkout/`, `/es/caja/`, `/my-account/` y `/es/mi-cuenta/` a `https://…:8080`,
que el entorno local no atiende, así que esas rutas quedarían sin capturar.

**El override es solo de la BD local importada**, no del código ni del snapshot
de A (que sigue intacto en `2f28bb2`). Nunca se copia a otra base.

```bash
cd napt-legacy
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress_napt \
  -e "UPDATE wp_options SET option_value='no' \
      WHERE option_name='woocommerce_force_ssl_checkout' AND option_value='yes'; \
      SELECT ROW_COUNT() AS changed;"
```

Debe devolver `changed = 1`. `woocommerce_unforce_ssl_checkout` se deja en `no`;
no se tocan `home` ni `siteurl`.

Verificación:

```bash
docker compose -f .docker/docker-compose.local.yml exec -T mariadb \
  mysql -u root -p"$MYSQL_ROOT_PASSWORD" wordpress_napt \
  -e "SELECT option_name, option_value FROM wp_options \
      WHERE option_name IN ('woocommerce_force_ssl_checkout','woocommerce_unforce_ssl_checkout');"
```

Esperado:

```text
woocommerce_force_ssl_checkout  no
woocommerce_unforce_ssl_checkout  no
```

Comprobación funcional (checkout requiere producto en carrito, si no redirige a
`/cart/`):

```bash
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' \
  -c cj.txt -b cj.txt 'http://napt-legacy.localhost:8080/?add-to-cart=137'
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' \
  -c cj.txt -b cj.txt http://napt-legacy.localhost:8080/checkout/
curl -s -o /dev/null -w '%{http_code} %{redirect_url}\n' \
  http://napt-legacy.localhost:8080/my-account/
```

Esperado: `200` en checkout EN y cuenta EN; mismos resultados en `/es/caja/` y
`/es/mi-cuenta/`.

Si se reimporta el dump, el flag vuelve a `yes`: repetir el override y el
baseline. Cualquier página que siga redirigiendo a HTTPS, al carrito o a login
es **fallo de aceptación** del baseline (el script termina con `exit 1`).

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

Con A corriendo **y el override local de force SSL aplicado**, capturar
screenshots de:

- Home EN/ES, About, Services, Videos, Contact, Terms, Blog.
- Shop (solo EN), producto, carrito, checkout y mi cuenta.
- Breakpoints 1440, 1024, 768, 390.

**Excepciones de A:**

- **Shop ES:** la página ES del Shop (ID 480) está en borrador y sin slug;
  `/es/tienda/` responde `404`. No se captura `shop-es`: `/es/tienda/` es un
  objetivo de B, no una URL publicada de A. Se documenta la excepción y se
  compara solo `/shop/`.
- **Checkout y cuenta:** se capturan con estado controlado. Cuenta en contexto
  anónimo; checkout con el producto 137 en el carrito. El script exige que la
  URL final sea la ruta canónica de cada página (`/checkout/` y `/my-account/`
  en EN; `/es/caja/` y `/es/mi-cuenta/` en ES) con status `200`. Con
  `woocommerce_force_ssl_checkout=yes` esas rutas redirigen a
  `https://…:8080`, que el entorno local no sirve; por eso el baseline se
  ejecuta con el override local descrito arriba.

Baseline aceptado (2026-12-08, A en `2f28bb2` + override local):
**92 entradas = 92 capturadas, 0 no capturadas, 0 fallos, 0 force SSL**
(23 páginas × 4 breakpoints).

```bash
OUT="$(mktemp -d "$TMPDIR/napt-baseline-a.XXXXXX")"
node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 "$OUT"
jq -e '(.entries|length)==92 and .summary.captured==92
       and .summary.notCaptured==0 and .summary.failures==0
       and .summary.notCapturedByForceSsl==0
       and all(.entries[]; .captured==true and .status==200)' "$OUT/manifest.json"
```

Cada ejecución escribe `manifest.json` (página, breakpoint, URL solicitada, URL
final, status, capturada, causa y razón). Las capturas se guardan en
`docs/visual-baseline/{1440,1024,768,390}/`; **no se versionan** (contienen
datos de contacto visibles) y solo se versiona el manifiesto. Ver
[`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md).

---

## Snapshot post-importación (2026-12-11)

```bash
./scripts/db-export.sh legacy
```

| Campo | Valor |
|---|---|
| Fecha | 2026-12-11, 18:25 (hora local) |
| Ruta | `napt-legacy/db/dumps/legacy-20261211-182524.sql` |
| Tamaño | 4 769 357 bytes (4.6M; 4660 KiB) |
| SHA-256 | `f8d1e9c03254128f59c0abed2a0dc6b5aabe3969e1ac7ede2708aa8d73bf3fc3` |
| Tablas | 93 (`CREATE TABLE`) |
| Git | fuera de Git (`*.sql` en `.gitignore`) |

El dump contiene PII y credenciales: no se versiona, no se commitea y no se comparte.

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
| Checkout/cuenta redirigen a `https://…:8080` | `woocommerce_force_ssl_checkout=yes` en la BD local | Override local a `no` (ver “Override local de force SSL”) y repetir baseline |

---

## Seguridad

- A solo en localhost; no exponer a Internet.
- `/dev/` e `/info.php` bloqueados en NGINX local (404).
- `.dockerignore` excluye `config/.env`, `config/password.php`, `public/dev`, `public/info.php` y logs operativos: no van dentro de la imagen.
- No reutilizar credenciales del dump.
- No commitear `db/dumps`.

---

## Criterios de aceptación

- [x] Build de PHP 7.2 y NGINX sin errores.
- [x] MariaDB healthy.
- [x] 93 tablas importadas.
- [x] Home EN/ES responde 200 (`/es/` hace `301` a `/es/inicio/`).
- [x] HTML sin avisos PHP; avisos visibles en `logs php-fpm`.
- [x] Admin accesible (`/app/wp-admin/` → `302` al login).
- [x] 29 adjuntos cargan.
- [x] Baseline visual capturado.
- [x] Snapshot post-importación con `scripts/db-export.sh legacy` (2026-12-11).
