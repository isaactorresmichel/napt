# 02 — Arquitectura del legacy

## Patrón general

El proyecto es un WordPress tipo **Bedrock** (sin usar Bedrock formalmente) con separación de responsabilidades:

```text
config/          configuración y secretos (fuera del docroot)
public/          único directorio expuesto por NGINX
├── app/         WordPress core (instalado por Composer)
├── content/     wp-content: temas, plugins, uploads, languages
├── dev/         scripts de desarrollo heredados (peligrosos)
├── index.php    front controller
├── info.php     phpinfo() (peligroso)
└── wp-config.php
src/             código PHP propio (PSR-4)
vendor/          dependencias Composer
```

### Constantes y rutas

`public/wp-config.php` carga:

1. `vendor/autoload.php`
2. `config/application.php`
3. `ABSPATH . 'wp-settings.php'`

`config/application.php` define:

- `WP_CONTENT_DIR` → `public/content`
- `WP_CONTENT_URL` → `{base}/content`
- `WP_SITEURL` → `{base}/app`
- `WP_HOME` → `{base}` (sin `/app`)
- `ABSPATH` → `public/app/`
- `REAL_ABSPATH` → raíz del proyecto

`WP_HOME` y `WP_SITEURL` **no** se leen de la BD: se calculan con `ServerPathDefinitions` a partir de `$_SERVER['DOCUMENT_ROOT']`, `$_SERVER['SERVER_NAME']`, `HTTPS` y `SERVER_PORT`. Por eso los valores `siteurl`/`home` del dump (`http://dev.nutritionanpersonaltraining.com/app`) no afectan a producción ni al entorno local.

### Carga de `.env`

`Env::init()` de `oscarotero/env` lee variables del proceso. Si `USE_MYSQL` no está definida, se carga `config/.env` con Dotenv y se validan las variables requeridas.

Implicación para Docker: el `.env` actual tiene `DB_HOST="localhost:3306"` y `DB_USER="wp.napt"`, que **no funcionan** dentro de la red de contenedores. En A hay que usar `mariadb:3306` y crear el usuario/base.

### Entorno y debug

- `WP_ENV=production` en `config/.env`.
- `WP_DEBUG` se activa si `WP_ENV=development`, si es CLI o si `REMOTE_ADDR` es `127.0.0.1`/`::1`.
- `config/env/production.php` desactiva `display_errors` y define `DISALLOW_FILE_MODS=true`.
- `DISALLOW_FILE_EDIT=true` y `AUTOMATIC_UPDATER_DISABLED=true`.
- `WP_CACHE` y `WPCACHEHOME` están comentados, aunque WP Super Cache está activo.

---

## Docker legacy (`.docker/`)

### Servicios

| Servicio | Imagen / build | Puertos host | Notas |
|---|---|---|---|
| `mariadb` | `mariadb` (sin pin) | `3306` | Solo define `MYSQL_ROOT_PASSWORD=<redactado>`; no crea base ni usuario |
| `phpmyadmin` | `phpmyadmin/phpmyadmin` | `8080` | <redactado> |
| `nginx` | `nginx:alpine` | `80` | root `/application/public`, `fastcgi_pass php-fpm:9000` |
| `php-fpm` | build `php:7.2-fpm` | — | Extensiones: mysqli, zip, xmlrpc, xsl, opcache, xdebug, bz2, imap, intl, yaml. **Falta gd** |

Volúmenes: el proyecto completo se monta en `/application`; MariaDB en `./mariadb` (hoy ausente).

### Desajustes conocidos

1. `DB_HOST=localhost` en `.env` → debe ser `mariadb` en Docker.
2. `DB_USER=wp.napt` no existe; el compose solo crea `root`.
3. No se crea la base `wordpress.napt` automáticamente.
4. `php:7.2-fpm` es **amd64**; en Apple Silicon (M4) requiere emulación.
5. El `Dockerfile` usa Debian stretch (EOL); `apt update` puede fallar sin repos de archivo.
6. Falta `gd`, necesaria para operaciones de imagen de WordPress.
7. Xdebug está siempre activo y con configuración de la versión 2.
8. `composer.json` fija `platform.php 7.3.3`, pero el contenedor usa PHP 7.2.

---

## Producción (verificada el 2026-12-08)

| Aspecto | Valor |
|---|---|
| Servidor | NGINX |
| PHP | 7.2.34-18+ubuntu16.04 (FPM/FastCGI) |
| Docroot | `/var/www/nutritionandpersonaltraining.com-dockerized/public` |
| Core | WordPress 5.2.1 |
| WooCommerce | 3.6.4 |
| SSL | Let's Encrypt para el dominio sin `www` |
| HTTP | 301 → HTTPS |
| `www` | Falla TLS (certificado no cubre `www`) |
| Admin | `/app/wp-login.php` (el `/wp-login.php` da 404) |
| REST API | `/wp-json/` activo |
| XML-RPC | `/app/xmlrpc.php` activo |
| `robots.txt` | Responde 404 (NGINX intenta servirlo como archivo y no existe) |

### Flujo de una petición

```text
Cliente
  → NGINX :443
  → try_files $uri $uri/ /index.php?$args
  → PHP-FPM 7.2
  → public/index.php
  → public/app/wp-blog-header.php
  → config/application.php (calcula WP_HOME/WP_SITEURL)
  → MySQL/MariaDB
  → Tema napt (Sage 9 + Twig)
```

---

## Tema `napt`

- Tema propio basado en **Sage 9** (Blade/Twig, pero aquí usa Twig).
- `functions.php` carga `lib/*` y el autoloader de Composer.
- `lib/setup.php` registra menús, thumbnails, WooCommerce y Twig.
- `dist/css/main.css` (2.2 MB) y `dist/js/main.js` (1.6 MB) son los assets compilados.
- Plantillas PHP + `twig_templates/`.
- Incluye integración WooCommerce y plantillas de checkout.

---

## Entorno local actual (sin bind mounts)

El compose original del legacy usa bind mounts. Para el entorno local A se creó un compose nuevo:

- `.docker/docker-compose.local.yml`
- `.docker/local/php.Dockerfile` (PHP 7.2 amd64)
- `.docker/local/nginx.Dockerfile`
- `.docker/local/nginx.conf`
- `.dockerignore`

El código se copia a las imágenes; la BD usa un volumen nombrado; el dump se importa por `stdin`. Los archivos originales no se modifican. Ver [`11-docker-sin-bind-mounts.md`](11-docker-sin-bind-mounts.md).

---

## Riesgos arquitectónicos

- El proyecto depende de `public/app` (ignorado por git) y `vendor/` (ignorado por git): un clon limpio no funciona sin `composer install`.
- El core está fijado por `^5.1` en Composer, no por una versión exacta.
- Las rutas y URLs se calculan en runtime; mover el proyecto de carpeta no rompe la app, pero cambia las URLs.
- La configuración de producción vive fuera del repo (`.env`, salts), así que el respaldo no es “clonar y correr” sin reconstruir secretos.
