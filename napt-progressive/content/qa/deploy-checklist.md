# Checklist de producción C-12 — VPS 2 GB multitenant

**Generado:** 2026-12-14T06:10:02.841Z · **Estado:** preparación, sin cambios aplicados · **Destino:** VPS DigitalOcean 2 GB / 50 GB, hasta 4 tenants.

**Referencias:** `docs/11-docker-sin-bind-mounts.md`, `docs/10-staging-y-despliegue.md`, `docs/04-seguridad-hallazgos.md`, `docs/09-mapa-urls-y-redirects.md`, `docs/19-plan-c.html` (C-12, presupuesto y límites) y `content/manifest/redirects-audit.json`.

**Modelo:** imágenes inmutables `prod-<sha>`, sin bind mounts de código, uploads y BD en volúmenes nombrados; `.env` fuera de la imagen; NGINX edge con TLS; PHP-FPM 8.4 con pools; MariaDB 11.4 con 128M de buffer pool. Backups y monitorización son de DigitalOcean.

## Bloqueantes de publish

| ID | Ref. | Bloqueante | Qué falta | Verificación |
|---|---|---|---|---|
| G-01 | D-46 (+D-06) | **sí** | PayPal: pasarela configurada en C y credenciales live fuera de git | Compra sandbox completa y, antes de publicar, credenciales live en .env/BD (nunca en git) con pago real validado. |
| G-02 | AUD-01 / D-47 | **sí** | Sitemap: decidir /sitemap.xml y verificar /wp-sitemap.xml 200 en producción | /wp-sitemap.xml 200 en prod e incluido en robots; /sitemap.xml con el comportamiento decidido. |
| G-03 | D-23 (PM-01/PM-02) | **sí** | Shop mapping: woocommerce_shop_page_id y terms page | /services/ renderiza el archivo de producto como A; terms enlazada en checkout. |
| G-04 | D-48 | **sí** | Checkout E2E con gateway de prueba | Compra sandbox completa: carrito -> checkout -> pago -> order-received -> correo. |
| G-05 | C-10-05 | no (gate de plan) | Formularios: envío y correo recibidos | Envío de Ninja Forms en staging y correo recibido por SMTP real. |

G-01..G-04 bloquean publicar. G-05 (C-10-05) es dependencia declarada de C-12-01 y debe cerrarse antes del smoke de formularios, pero no es un bloqueante de publish por sí solo.

## Variables y placeholders

| Placeholder | Uso |
|---|---|
| `{{DOMAIN}}` | dominio público del tenant 1 (no definido en el repo) |
| `{{WWW_DOMAIN}}` | www del dominio público, si aplica |
| `{{TENANT2_DOMAIN}}` | dominio del tenant 2 para C-12-07 |
| `{{SHA}}` | SHA corto (12) del commit desplegado; sufijo del tag |
| `{{REGISTRY}}` | registro de imágenes, si se usa uno (opcional) |
| `{{SSH_PORT}}` | puerto SSH configurado en el VPS (no asumir 22) |
| `{{DB_NAME}}` | base por tenant (tenant 1: napt_progressive_prod) |
| `{{DB_USER}}` | usuario MariaDB por tenant |
| `{{DB_PASSWORD}}` | contraseña por tenant; solo en .env.production, nunca en git |
| `{{MYSQL_ROOT_PASSWORD}}` | contraseña root de MariaDB; solo en .env.production |
| `{{ADMIN_EMAIL}}` | correo operativo para Certbot y avisos; validar con el cliente |
| `{{SMTP_HOST}}` | host SMTP de producción |
| `{{GA_ID}}` | ID de Google Analytics, solo si el cliente lo aprueba (D-09) |

Ningún dominio, correo ni contraseña real se incluye aquí. Los valores se definen al ejecutar C-12.

## Presupuesto y límites (plan C)

| Recurso | Valor |
|---|---|
| RAM OS/Docker | 250–400 MB |
| MariaDB | `innodb_buffer_pool_size=128M`, `performance_schema=OFF`, mem_limit ~450M |
| PHP-FPM | `pm=ondemand`, `pm.max_children` 3 (tenant 1) / 2 (resto), `memory_limit=256M`, mem_limit ~900M |
| OPcache | 64 MB fijo |
| NGINX | ~64 MB |
| Swap | 2 GB |
| Disco | 50 GB |
| Umbral | RAM sostenida >80% ⇒ evaluar D-10 (4 GB) |

## C-12-01 — Docker de producción e imágenes inmutables

Se construyen imágenes por commit y se despliegan por tag. No se usa `build:` en producción ni bind mounts de código.

### C1201-01 — Preflight del build (árbol limpio, plugins y lock)

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** G-05
- **Comandos:**

```bash
cd napt-progressive
git status --short   # debe estar limpio salvo artefactos ignorados
SHA=$(git rev-parse --short=12 HEAD) && echo "$SHA"
./scripts/prepare-plugins.sh
test -f web/app/plugins/polylang-pro/polylang.php && test -f web/app/plugins/layerslider/layerslider.php && echo plugins-ok
```

- **Verificación:** SHA de 12 caracteres; los 4 plugins no-Composer presentes; composer.lock sin cambios pendientes.
- **Rollback:** Ninguno: solo lectura/verificación.
- **Nota:** Los ZIPs viven en ../plugins (fuera del contexto) y no se hornean.
- **Estado:** `pending`

### C1201-02 — Build de imágenes PHP y NGINX con tag prod-<sha>

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-01
- **Comandos:**

```bash
SHA=$(git rev-parse --short=12 HEAD)
docker build -f docker/app/Dockerfile --target php   -t napt-progressive/php:prod-$SHA .
docker build -f docker/app/Dockerfile --target nginx -t napt-progressive/nginx:prod-$SHA .
docker image inspect --format "{{.Id}} {{index .RepoDigests 0}}" napt-progressive/php:prod-$SHA
docker image inspect --format "{{.Id}} {{index .RepoDigests 0}}" napt-progressive/nginx:prod-$SHA
```

- **Verificación:** Dos imágenes con tag prod-$SHA; ID y digest registrados en la nota de release.
- **Rollback:** Borrar tags locales si el build falla: docker image rm napt-progressive/php:prod-$SHA.
- **Nota:** El plan C pide tag inmutable por release; prod-<sha> cumple. Se puede añadir un alias semver, nunca `latest` en producción.
- **Estado:** `pending`

### C1201-03 — Verificar que la imagen no lleva .env, secretos ni ZIPs

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
SHA=$(git rev-parse --short=12 HEAD)
docker run --rm --entrypoint sh napt-progressive/php:prod-$SHA -c "test ! -e /var/www/html/.env && echo no-env-ok"
docker run --rm --entrypoint sh napt-progressive/php:prod-$SHA -c "find /var/www/html -maxdepth 4 -name \"*.zip\" -o -name \".env*\" | head"
```

- **Verificación:** no-env-ok; sin coincidencias de .env/zip dentro de /var/www/html.
- **Rollback:** No aplica.
- **Nota:** .dockerignore excluye .env, .env.*, vendor, web/wp, uploads y auth.json.
- **Estado:** `pending`

### C1201-04 — Publicar imágenes (opcional) y fijar digests en la release

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
SHA=$(git rev-parse --short=12 HEAD)
docker tag napt-progressive/php:prod-$SHA   {{REGISTRY}}/napt-progressive/php:prod-$SHA
docker tag napt-progressive/nginx:prod-$SHA {{REGISTRY}}/napt-progressive/nginx:prod-$SHA
docker push {{REGISTRY}}/napt-progressive/php:prod-$SHA
docker push {{REGISTRY}}/napt-progressive/nginx:prod-$SHA
```

- **Verificación:** Digests publicados en la nota de release (tag + digest + commit).
- **Rollback:** Mantener el tag anterior en el registro hasta cerrar el smoke.
- **Nota:** Registro opcional; sin credenciales en el repo. `docker login` es interactivo.
- **Estado:** `pending`

### C1201-05 — Verificar política read-only del código en la imagen

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
SHA=$(git rev-parse --short=12 HEAD)
docker run --rm --entrypoint sh napt-progressive/php:prod-$SHA -c "ls -ld /var/www/html /var/www/html/web/app /var/www/html/web/app/uploads"
```

- **Verificación:** /var/www/html y web/app root:root sin escritura de grupo/otros; uploads www-data.
- **Rollback:** No aplica.
- **Nota:** Coherente con docs/11: solo uploads/cachés pre-provisionados son escribibles.
- **Estado:** `pending`

## C-12-02 — NGINX edge, TLS y headers

Un NGINX edge termina TLS, enruta por dominio y sirve estáticos. Certbot para certificados; HSTS solo tras validar HTTPS.

### C1202-01 — Crear vhosts del edge (HTTP) y redirección a HTTPS

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
# archivo a crear en la tarea C-12-02: docker/nginx/edge/{{DOMAIN}}.conf
# server { listen 80; server_name {{DOMAIN}} {{WWW_DOMAIN}}; return 301 https://{{DOMAIN}}$request_uri; }
docker compose -f docker-compose.prod.yml exec edge nginx -t
```

- **Verificación:** HTTP 80 responde 301 a https://{{DOMAIN}}; nginx -t OK.
- **Rollback:** Restaurar el vhost anterior y nginx -t + reload del edge.
- **Nota:** El edge no se incluye todavía en el repo; se crea en C-12-02.
- **Estado:** `pending`

### C1202-02 — Emitir certificado para apex y www

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1202-01
- **Comandos:**

```bash
sudo apt-get install -y certbot
sudo certbot certonly --standalone -d {{DOMAIN}} -d {{WWW_DOMAIN}} --agree-tos -m {{ADMIN_EMAIL}} --no-eff-email
sudo certbot renew --dry-run
```

- **Verificación:** Certificado válido para ambos nombres; renovación dry-run OK.
- **Rollback:** Conservar el certificado anterior; certbot mantiene el último válido.
- **Nota:** Si el edge ocupa el puerto 80, usar --webroot o detener el edge durante la emisión.
- **Estado:** `pending`

### C1202-03 — TLS 1.2/1.3 y cadena completa en el vhost 443

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1202-02
- **Comandos:**

```bash
openssl s_client -connect {{DOMAIN}}:443 -servername {{DOMAIN}} </dev/null | openssl x509 -noout -subject -issuer -dates
curl -sI https://{{DOMAIN}}/ | head -n 1
```

- **Verificación:** TLS 1.2/1.3, cadena válida, 200 en la home.
- **Rollback:** Volver al vhost TLS anterior.
- **Nota:** Incluir www en el certificado (hallazgo de docs/04).
- **Estado:** `pending`

### C1202-04 — Headers de seguridad

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1202-03
- **Comandos:**

```bash
# en el vhost 443: add_header X-Content-Type-Options "nosniff" always;
# add_header Referrer-Policy "strict-origin-when-cross-origin" always;
# add_header X-Frame-Options "SAMEORIGIN" always;
# add_header Permissions-Policy "geolocation=(), microphone=(), camera=()" always;
curl -sI https://{{DOMAIN}}/ | grep -Ei "x-content-type-options|referrer-policy|x-frame-options|permissions-policy"
```

- **Verificación:** Los 4 headers presentes en la respuesta.
- **Rollback:** Quitar los add_header y recargar el edge.
- **Nota:** CSP se deja fuera (requiere inventario de orígenes; deferred).
- **Estado:** `pending`

### C1202-05 — HSTS condicional

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1202-03, C1202-04
- **Comandos:**

```bash
# tras validar HTTPS en apex y www: add_header Strict-Transport-Security "max-age=300" always;
# subir a max-age=15552000; includeSubDomains solo si todos los subdominios son HTTPS
curl -sI https://{{DOMAIN}}/ | grep -i strict-transport-security
```

- **Verificación:** HSTS presente; sin `preload`; sin includeSubDomains si hay subdominios HTTP.
- **Rollback:** Retirar el header y recargar el edge.
- **Nota:** No aplicar HSTS antes de que el certificado cubra www (docs/04).
- **Estado:** `pending`

### C1202-06 — Robots y noindex de producción

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
curl -s https://{{DOMAIN}}/robots.txt
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp option get blog_public
```

- **Verificación:** robots.txt 200 con Allow y sitemap; blog_public=1; sin DISALLOW_INDEXING en producción.
- **Rollback:** No aplica.
- **Nota:** El noindex de staging se queda en staging (C-09-07).
- **Estado:** `pending`

## C-12-03 — Base del VPS: swap, firewall, SSH, MariaDB y PHP-FPM

Endurecimiento y límites del VPS de 2 GB según el presupuesto del plan C.

### C1203-01 — Acceso SSH endurecido

- **Responsable:** Infra/Developer · **Bloqueante publish:** no
- **Comandos:**

```bash
# /etc/ssh/sshd_config.d/99-napt.conf:
#   PermitRootLogin no
#   PasswordAuthentication no
#   Port {{SSH_PORT}}
sudo sshd -t && sudo systemctl reload ssh
```

- **Verificación:** Solo clave pública; root sin login; puerto {{SSH_PORT}} accesible.
- **Rollback:** Restaurar la config SSH anterior y recargar; mantener sesión abierta durante el cambio.
- **Nota:** No cerrar la sesión activa hasta validar el nuevo acceso.
- **Estado:** `pending`

### C1203-02 — Firewall: solo SSH, 80 y 443

- **Responsable:** Infra/Developer · **Bloqueante publish:** no · **Depende de:** C1203-01
- **Comandos:**

```bash
sudo ufw default deny incoming && sudo ufw default allow outgoing
sudo ufw allow {{SSH_PORT}}/tcp && sudo ufw allow 80/tcp && sudo ufw allow 443/tcp
sudo ufw enable
ss -lntp | grep -E ":(80|443|{{SSH_PORT}})\b"
```

- **Verificación:** UFW activo; expuestos solo 80/443/SSH; 3306 y 9000 sin publicar.
- **Rollback:** sudo ufw disable y revisar reglas.
- **Nota:** Docker puede saltarse UFW: publicar únicamente 80/443 en el edge y verificar con ss.
- **Estado:** `pending`

### C1203-03 — Swap de 2 GB

- **Responsable:** Infra/Developer · **Bloqueante publish:** no
- **Comandos:**

```bash
sudo fallocate -l 2G /swapfile && sudo chmod 600 /swapfile && sudo mkswap /swapfile && sudo swapon /swapfile
echo '/swapfile none swap sw 0 0' | sudo tee -a /etc/fstab
echo 'vm.swappiness=10' | sudo tee /etc/sysctl.d/99-napt.conf
sudo sysctl --system
swapon --show && free -h
```

- **Verificación:** Swap 2G activa y persistente tras reboot; swappiness=10.
- **Rollback:** swapoff /swapfile y quitar la línea de fstab.
- **Nota:** Colchón ante picos; no sustituye RAM.
- **Estado:** `pending`

### C1203-04 — MariaDB 11.4 con límites

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1203-03
- **Comandos:**

```bash
# my.cnf del servicio mariadb:
#   innodb_buffer_pool_size = 128M
#   performance_schema = OFF
# mem_limit: 450M en docker-compose.prod.yml
docker compose -f docker-compose.prod.yml exec mariadb sh -c 'mariadb -u root -p"$MYSQL_ROOT_PASSWORD" -e "SELECT @@innodb_buffer_pool_size, @@performance_schema"'
```

- **Verificación:** 134217728 y 0; sin puerto 3306 publicado; memoria del contenedor bajo 300 MB en reposo.
- **Rollback:** Restaurar my.cnf anterior y reiniciar mariadb.
- **Nota:** Base y usuario por tenant; sin credenciales compartidas.
- **Estado:** `pending`

### C1203-05 — PHP-FPM: pool ondemand y límites por tenant

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1203-04
- **Comandos:**

```bash
# docker/php/pools/{{DB_NAME}}.conf:
#   pm = ondemand
#   pm.max_children = 3        (tenant 1; 2 para el resto)
#   pm.process_idle_timeout = 10s
#   pm.max_requests = 500
#   php_admin_value[memory_limit] = 256M
docker compose -f docker-compose.prod.yml exec php-fpm php-fpm -tt
```

- **Verificación:** Pool válido; max_children 2-3; memory_limit 256M; php-fpm -t OK.
- **Rollback:** Restaurar el pool anterior y recargar php-fpm.
- **Nota:** opcache.memory_consumption=64M fijo en la imagen; mem_limit ~900M para el servicio.
- **Estado:** `pending`

### C1203-06 — OPcache y flags de producción

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1203-05
- **Comandos:**

```bash
# docker/php/php.ini (prod): opcache.validate_timestamps=0, opcache.revalidate_freq=0
# WP_DEBUG=false, WP_DEBUG_LOG=false, SCRIPT_DEBUG=false, WP_ENV=production
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'echo WP_ENV, " ", (defined("WP_DEBUG") && WP_DEBUG ? "debug" : "nodebug"), PHP_EOL;'
```

- **Verificación:** production nodebug; opcache sin validación de timestamps.
- **Rollback:** Reconstruir imagen con los valores anteriores.
- **Nota:** Cierra D-51 (jQuery Migrate en logging por WP_DEBUG/SCRIPT_DEBUG).
- **Estado:** `pending`

### C1203-07 — fail2ban y higiene de logs

- **Responsable:** Infra/Developer · **Bloqueante publish:** no · **Depende de:** C1203-01
- **Comandos:**

```bash
sudo apt-get install -y fail2ban && sudo systemctl enable --now fail2ban
sudo fail2ban-client status sshd
# docker-compose.prod.yml: logging driver json-file con max-size=10m y max-file=3
```

- **Verificación:** Jail sshd activa; logs de contenedor rotados (sin agente de monitorización).
- **Rollback:** systemctl disable --now fail2ban.
- **Nota:** Monitorización real y backups son de DigitalOcean, no locales.
- **Estado:** `pending`

### C1203-08 — Verificar presupuesto de memoria y CPU del VPS

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1203-05
- **Comandos:**

```bash
free -m
docker stats --no-stream
dmesg | grep -i "out of memory" || echo no-oom
```

- **Verificación:** RAM total usada <80% con tenant 1; sin OOM; MariaDB <300 MB, PHP-FPM <350 MB, NGINX <20 MB en reposo.
- **Rollback:** Bajar max_children o aplicar D-10 (4 GB).
- **Nota:** Trigger de D-10: RAM sostenida por encima del 80%.
- **Estado:** `pending`

## C-12-04 — Deploy por imagen y runbook

Sin bind mounts ni edición en caliente: imágenes taggeadas, env en runtime y volúmenes nombrados.

### C1204-01 — Crear .env.production fuera de la imagen

- **Responsable:** Developer + cliente · **Bloqueante publish:** no · **Depende de:** C1201-02
- **Comandos:**

```bash
# /srv/napt/.env.production (chmod 600, fuera de git)
# WP_ENV=production
# WP_HOME=https://{{DOMAIN}}
# WP_SITEURL=https://{{DOMAIN}}/wp
# DB_NAME={{DB_NAME}} DB_USER={{DB_USER}} DB_PASSWORD={{DB_PASSWORD}} DB_HOST=mariadb
# AUTH_KEY..NONCE_SALT regenerados (https://roots.io/salts.html)
stat -c "%a %U:%G" /srv/napt/.env.production
```

- **Verificación:** Permisos 600, propietario del deploy; WP_HOME/WP_SITEURL https; salts nuevas; sin secretos en git.
- **Rollback:** Conservar copia del env anterior fuera del repo; restaurar y recrear contenedores.
- **Nota:** No se define DISALLOW_INDEXING en producción.
- **Estado:** `pending`

### C1204-02 — Crear config/environments/production.php (no existe hoy)

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-01
- **Comandos:**

```bash
# config/environments/production.php: sin DISALLOW_INDEXING; WP_DEBUG false por env
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'var_dump(WP_ENV, defined("DISALLOW_INDEXING"));'
```

- **Verificación:** string(10) "production"; bool(false) en DISALLOW_INDEXING.
- **Rollback:** Retirar el archivo y reconstruir la imagen del commit anterior.
- **Nota:** Hoy solo existen development.php y staging.php; staging define DISALLOW_INDEXING=true.
- **Estado:** `pending`

### C1204-03 — Crear docker-compose.prod.yml sin build ni bind mounts

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-01
- **Comandos:**

```bash
# servicios: edge, php-fpm, mariadb (+ tenant2 en C-12-07)
# image: napt-progressive/php:${IMAGE_TAG} y napt-progressive/nginx:${IMAGE_TAG}
# sin `build:`; sin volúmenes de código; uploads/db con volúmenes nombrados por tenant
# solo el edge publica 80/443; mariadb y php-fpm en red interna
IMAGE_TAG=prod-{{SHA}} docker compose -f docker-compose.prod.yml config | grep -n "source: /" || echo no-bind-mounts
```

- **Verificación:** Sin `source: /` (ningún bind mount); IMAGE_TAG obligatorio; puertos solo en edge.
- **Rollback:** Restaurar el compose anterior y recrear.
- **Nota:** No reutilizar el compose de desarrollo: publica 8100/8101/3309/8026 y Adminer/Mailpit.
- **Estado:** `pending`

### C1204-04 — Migrar la BD final al VPS

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1203-04, C1204-03
- **Comandos:**

```bash
# origen (staging/QA): mysqldump --single-transaction --routines --triggers {{DB_NAME}} > napt-{{SHA}}.sql
# guardar sha256 del dump y registrarlo
# /srv/napt/db-init.sql (chmod 600; borrar tras usarlo): CREATE DATABASE {{DB_NAME}}; CREATE USER {{DB_USER}}; GRANT ALL ON {{DB_NAME}}.*;
docker compose -f docker-compose.prod.yml exec -T mariadb sh -c 'mariadb -u root -p"$MYSQL_ROOT_PASSWORD"' < /srv/napt/db-init.sql
docker compose -f docker-compose.prod.yml exec -T mariadb sh -c 'mariadb -u root -p"$MYSQL_ROOT_PASSWORD" {{DB_NAME}}' < napt-{{SHA}}.sql
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp core is-installed && echo db-ok
```

- **Verificación:** BD importada; core is-installed OK; dump con SHA-256 registrado.
- **Rollback:** Restaurar el dump anterior verificado o el snapshot de DO; nunca improvisar datos.
- **Nota:** La BD de C no tiene pedidos, clientes ni PII legacy; verificar 0 filas en wc_orders y 0 clientes.
- **Estado:** `pending`

### C1204-05 — Arrancar el stack de producción

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-03, C1204-04
- **Comandos:**

```bash
IMAGE_TAG=prod-{{SHA}} docker compose -f docker-compose.prod.yml --env-file /srv/napt/.env.production up -d
docker compose -f docker-compose.prod.yml ps
docker compose -f docker-compose.prod.yml logs --tail=100 php-fpm | grep -iE "error|fatal" || echo logs-ok
```

- **Verificación:** Contenedores up; healthchecks OK; sin fatales en php-fpm.
- **Rollback:** IMAGE_TAG=prod-<sha-anterior> ... up -d.
- **Nota:** Sin `down -v`: los volúmenes son datos.
- **Estado:** `pending`

### C1204-06 — Post-deploy de WordPress

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp rewrite flush --hard
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp cache flush
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp option get home
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp option get siteurl
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp plugin list --status=active --fields=name,version
```

- **Verificación:** home/siteurl = https://{{DOMAIN}} (/wp); plugins activos esperados: LayerSlider, napt-core, ninja-forms, polylang-pro, polylang-wc, woocommerce.
- **Rollback:** Re-desplegar el tag anterior.
- **Nota:** home/siteurl se leen de env (WP_HOME/WP_SITEURL); la BD puede conservar valores locales y se ignoran.
- **Estado:** `pending`

### C1204-07 — Limpiar URLs y correos locales del contenido migrado

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-06
- **Comandos:**

```bash
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp db query "SELECT COUNT(*) FROM wp_posts WHERE post_content LIKE '%localhost%'"
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp db query "SELECT option_name FROM wp_options WHERE option_value LIKE '%localhost%'"
# definir admin_email y correos Woo con direcciones reales aprobadas (sin PII en este checklist)
```

- **Verificación:** Sin URLs locales productivas; siteurl/home transitorios ignorados; correos operativos definidos.
- **Rollback:** Restaurar la BD del dump previo.
- **Nota:** En QA hay 2 páginas default (Sample/Privacy) y opciones transitorias con localhost; no migrar defaults como contenido publicable.
- **Estado:** `pending`

### C1204-08 — Registrar la release

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
# nota de release: commit, tag prod-{{SHA}}, digests de php/nginx, versión WP/PHP/MariaDB, fecha, responsable (rol)
```

- **Verificación:** Release reproducible: mismo tag + digests + env (sin secretos).
- **Rollback:** Usar la nota para volver al tag anterior.
- **Nota:** Sin PII ni credenciales en la nota.
- **Estado:** `pending`

## C-12-05 — Smoke de producción

Matriz mínima sobre el dominio real. Registrar pass/fail y evidencia; no sustituye C-10.

### C1205-01 — Home EN/ES y 7 páginas ES editoriales

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
for p in / /es/inicio/ /es/nosotros/ /es/servicios/ /es/blog-es/ /es/videos-es/ /es/contacto/ /es/terminos-y-condiciones/; do curl -s -o /dev/null -w "%{http_code} $p\n" https://{{DOMAIN}}$p; done
curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" https://{{DOMAIN}}/es/
```

- **Verificación:** Home EN 200, /es/inicio/ 200 y las 6 páginas ES 200; /es/ 301 -> /es/inicio/ (1 salto).
- **Rollback:** No aplica; reportar fallo y activar rollback si es sistémico.
- **Nota:** No se incluyen aquí las páginas Woo ES (carrito/caja/mi-cuenta), que van en C1205-03.
- **Estado:** `pending`

### C1205-02 — Páginas EN y archivos de tienda

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** G-03
- **Comandos:**

```bash
for p in /about-us/ /services/ /blog/ /videos/ /contact/ /terms-and-conditions/ /shop/; do curl -s -o /dev/null -w "%{http_code} $p\n" https://{{DOMAIN}}$p; done
```

- **Verificación:** /services/ 200 como archivo de producto (shop archive); /shop/ 200 separada; sin redirect entre ellas.
- **Rollback:** No aplica.
- **Nota:** Depende de G-03: con shop_page_id=5 el archivo cae en /shop/ y /services/ no reproduce A.
- **Estado:** `pending`

### C1205-03 — Woo: shop, cart, checkout y account EN/ES

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** G-03
- **Comandos:**

```bash
for p in /cart/ /checkout/ /my-account/ /es/carrito-de-compras/ /es/caja/ /es/mi-cuenta/ /es/tienda/; do curl -s -o /dev/null -w "%{http_code} $p\n" https://{{DOMAIN}}$p; done
```

- **Verificación:** Todas 200 (checkout/account pueden redirigir a login si la sesión no existe: validar en navegador).
- **Rollback:** No aplica.
- **Nota:** Terms page enlazada en checkout depende de G-03/PM-02.
- **Estado:** `pending`

### C1205-04 — Productos y precios EN/ES

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-06
- **Comandos:**

```bash
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp post list --post_type=product --format=count
curl -s -o /dev/null -w "%{http_code} EN-product\n" https://{{DOMAIN}}/product/personal-training-one-on-one-10-sessions/
curl -s -o /dev/null -w "%{http_code} ES-product\n" https://{{DOMAIN}}/es/product/una-persona/
curl -s https://{{DOMAIN}}/product/personal-training-one-on-one-10-sessions/ | grep -o "GST[^<]*" | head -n 1
```

- **Verificación:** 33 productos; páginas EN/ES 200; precio en USD con sufijo GST visible.
- **Rollback:** No aplica.
- **Nota:** Spot-check adicional en 249/499 (paquetes mensuales).
- **Estado:** `pending`

### C1205-05 — Login, logout y cuenta

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" https://{{DOMAIN}}/wp/wp-login.php
curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" https://{{DOMAIN}}/wp-login.php
curl -s -o /dev/null -w "%{http_code} %{redirect_url}\n" https://{{DOMAIN}}/app/wp-login.php
```

- **Verificación:** /wp/wp-login.php 200; /wp-login.php y /app/wp-login.php 301 al login (1 salto).
- **Rollback:** No aplica.
- **Nota:** Login/logout real en navegador con la cuenta admin; no usar credenciales en la evidencia.
- **Estado:** `pending`

### C1205-06 — 404 y redirects legacy

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
for p in /no-existe-{{SHA}}/ /es/no-existe-{{SHA}}/; do curl -s -o /dev/null -w "%{http_code} $p\n" https://{{DOMAIN}}$p; done
for p in /content/uploads/2017/02/20160206_135722.jpg /app/wp-admin/ /info.php /dev/password_reset.php /app/xmlrpc.php /xmlrpc.php; do curl -s -o /dev/null -w "%{http_code} %{redirect_url} $p\n" https://{{DOMAIN}}$p; done
```

- **Verificación:** 404 en rutas inexistentes; /content/* 301 -> /app/*; /app/wp-admin/ 301 -> /wp/wp-admin/; /info.php, /dev/*, /app/xmlrpc.php y /xmlrpc.php 404.
- **Rollback:** No aplica.
- **Nota:** Mismas reglas verificadas en C-09-04; en producción cambia el host, no la regla.
- **Estado:** `pending`

### C1205-07 — Sitemap, robots y feed

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** G-02
- **Comandos:**

```bash
curl -s -o /dev/null -w "%{http_code} wp-sitemap\n" https://{{DOMAIN}}/wp-sitemap.xml
curl -s -o /dev/null -w "%{http_code} sitemap\n" https://{{DOMAIN}}/sitemap.xml
curl -s -o /dev/null -w "%{http_code} robots\n" https://{{DOMAIN}}/robots.txt
curl -s -o /dev/null -w "%{http_code} feed\n" https://{{DOMAIN}}/feed/
```

- **Verificación:** /wp-sitemap.xml 200 (D-47); /sitemap.xml según decisión AUD-01; robots 200 con sitemap; feed 200.
- **Rollback:** No aplica.
- **Nota:** Con DISALLOW_INDEXING fuera de producción, el sitemap core debe responder 200.
- **Estado:** `pending`

### C1205-08 — Formularios y compra sandbox E2E

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** G-01, G-04, G-05
- **Comandos:**

```bash
# navegador: enviar formulario de contacto -> correo recibido por SMTP real
# navegador: añadir producto -> checkout -> PayPal sandbox -> order-received -> correo de pedido
docker compose -f docker-compose.prod.yml exec -u www-data php-fpm wp --path=/var/www/html/web/wp db query "SELECT COUNT(*) FROM wp_wc_orders"
```

- **Verificación:** Formulario y compra sandbox completos; correos recibidos; pedido de prueba identificado y limpiado después.
- **Rollback:** No aplica; si falla, no publicar (G-01/G-04).
- **Nota:** Bloqueado por D-46/D-48 hasta configurar pasarela.
- **Estado:** `pending`

## C-12-06 — Rollback por tag

Rollback de código por imagen inmutable; los datos dependen de DigitalOcean (snapshot/backup). Objetivo <10 min.

### C1206-01 — Preparar y ensayar rollback de imagen

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1204-05
- **Comandos:**

```bash
PREV=$(cat /srv/napt/previous_tag)   # tag prod-<sha> del último estado saludable
time IMAGE_TAG=$PREV docker compose -f docker-compose.prod.yml --env-file /srv/napt/.env.production up -d
docker compose -f docker-compose.prod.yml ps
```

- **Verificación:** Stack vuelve al tag previo en <10 min; home 200; login operativo.
- **Rollback:** Volver a IMAGE_TAG=prod-{{SHA}} si el ensayo falla.
- **Nota:** No usar `down -v`; el rollback no toca volúmenes.
- **Estado:** `pending`

### C1206-02 — Rollback de datos (responsabilidad DO)

- **Responsable:** Infra/DO · **Bloqueante publish:** no · **Depende de:** C1206-01
- **Comandos:**

```bash
# DO: restaurar snapshot/backup diario a una instancia o volumen; registrar hora y RPO
# si se restaura BD: verificar dump SHA-256 y repetir smoke mínimo
```

- **Verificación:** Procedimiento documentado con RPO/RTO de DO; sin backups locales propios.
- **Rollback:** No aplica (es el propio rollback).
- **Nota:** El proyecto no implementa backup/restore propio; DO es el responsable.
- **Estado:** `pending`

### C1206-03 — Criterios de rollback y decisión

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1206-01
- **Comandos:**

```bash
# disparadores: 5xx sostenidos, checkout/TLS roto, error fatal PHP, regresión visual grave
# DNS solo se revierte si el cutover DNS ya ocurrió
```

- **Verificación:** Decisión registrada con hora, causa y tag aplicado.
- **Rollback:** No aplica.
- **Nota:** A no se expone como rollback (decisión cerrada docs/10).
- **Estado:** `pending`

### C1206-04 — Verificación post-rollback

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1206-01
- **Comandos:**

```bash
for p in / /es/inicio/ /wp/wp-login.php /cart/ /checkout/; do curl -s -o /dev/null -w "%{http_code} $p\n" https://{{DOMAIN}}$p; done
curl -s -o /dev/null -w "%{http_code} wp-sitemap\n" https://{{DOMAIN}}/wp-sitemap.xml
```

- **Verificación:** Home/login/carrito/checkout 200; sitemap según G-02.
- **Rollback:** No aplica.
- **Nota:** Registrar evidencia en la nota de release.
- **Estado:** `pending`

## C-12-07 — Capacidad multitenant

Tenant 2 aislado (BD, usuario, uploads y pool propios) sin degradar al tenant 1; RAM bajo el 80%.

### C1207-01 — Alta de tenant 2 con aislamiento

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1206-04
- **Comandos:**

```bash
# base/usuario MariaDB propios, volumen de uploads propio, pool propio y vhost propio ({{TENANT2_DOMAIN}})
docker compose -f docker-compose.prod.yml exec mariadb sh -c 'mariadb -u root -p"$MYSQL_ROOT_PASSWORD" -e "SHOW DATABASES"'
```

- **Verificación:** BD/usuario/upload volumen no compartidos; tenant 2 responde 200 en su dominio.
- **Rollback:** Bajar el tenant 2 y conservar sus volúmenes.
- **Nota:** Hasta 4 tenants; el plan C define pool y límites por sitio.
- **Estado:** `pending`

### C1207-02 — Prueba de carga ligera y aislamiento

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1207-01
- **Comandos:**

```bash
for i in $(seq 1 50); do curl -s -o /dev/null -w "%{http_code} %{time_total}\n" https://{{DOMAIN}}/; done
for i in $(seq 1 50); do curl -s -o /dev/null -w "%{http_code} %{time_total}\n" https://{{TENANT2_DOMAIN}}/; done
docker stats --no-stream
```

- **Verificación:** Tenant 1 sin degradación perceptible; RAM total <80%; sin OOM.
- **Rollback:** Bajar tenant 2 y verificar tenant 1.
- **Nota:** No es un benchmark; es una prueba de no interferencia.
- **Estado:** `pending`

### C1207-03 — Presupuesto de memoria con 2 tenants

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1207-02
- **Comandos:**

```bash
free -m
docker stats --no-stream
swapon --show
```

- **Verificación:** MariaDB <300 MB, PHP-FPM <350 MB total, NGINX <20 MB; swap usado bajo.
- **Rollback:** Reducir max_children del tenant 2 a 2.
- **Nota:** Si la RAM se sostiene >80%, activar D-10 (4 GB).
- **Estado:** `pending`

### C1207-04 — Informe de capacidad y decisión

- **Responsable:** Developer · **Bloqueante publish:** no · **Depende de:** C1207-03
- **Comandos:**

```bash
# registrar en el informe: tenants activos, RAM/CPU, latencia, incidencias
```

- **Verificación:** Informe con evidencia y recomendación (mantener 2 GB o D-10).
- **Rollback:** No aplica.
- **Nota:** Cierra C-12-07 con tenant 2 sin afectar al 1.
- **Estado:** `pending`

## Rollback

**Principio:** Código por tag inmutable; datos por DigitalOcean; A nunca se expone.

**Objetivo:** <10 minutos para código; datos según RTO de DO

Pasos:

1. Fijar el tag del último estado saludable en /srv/napt/previous_tag.
2. IMAGE_TAG=prod-<sha-anterior> docker compose -f docker-compose.prod.yml --env-file /srv/napt/.env.production up -d
3. Verificar home, login, carrito y checkout; revisar logs php-fpm.
4. Si hay corrupción de datos, restaurar snapshot/backup de DO y repetir el smoke mínimo.
5. Registrar causa, hora, ventana de impacto, tag aplicado y evidencias.

Prohibido:

- down -v
- editar archivos dentro del contenedor
- exponer A como rollback
- restaurar dumps sin SHA-256 verificado

## Fuera de alcance / Deferred

| ID | Tema | Decisión | Bloqueante |
|---|---|---|---|
| DF-01 | Backups propios (plugins/cron locales) | No se implementan; DO backups diarios + snapshots | no |
| DF-02 | Monitorización local (Prometheus/Netdata/Uptime) | No se implementa; monitorización externa de DO | no |
| DF-03 | Google Analytics + consentimiento (D-09) | Opcional, externo y con consentimiento; no bloquea | no |
| DF-04 | Upgrade a 4 GB (D-10) | Solo si RAM sostenida >80% u OOM | no |
| DF-05 | WebP/CDN (D-07) | Posterior; sin regresión visual | no |
| DF-06 | CSP estricta | Requiere inventario de orígenes; fuera de este checklist | no |
| DF-07 | Self-host de Google Fonts (D-49) y emojis del core (D-50) | Opcional; evaluar tras estabilizar | no |
| DF-08 | Contenido legal de Terms (D-05) | Cliente debe aprobar texto antes de publicar; no bloquea deploy técnico | no |

## Evidencia a registrar

- Nota de release: commit, tag prod-<sha>, digests, versiones (WP/PHP/MariaDB), fecha y rol del responsable.
- Salida de nginx -t, docker compose ps, free -m, docker stats --no-stream.
- Matriz de smoke con código HTTP por URL y capturas 1440/1024/768/390 si aplica.
- Resultado del ensayo de rollback con tiempos.
- SHA-256 del dump de BD importado (sin datos sensibles).

## Orden de ejecución

1. Cerrar G-01..G-04 (publish) y G-05 (gate de formularios).
2. C-12-01 build y tags; C-12-02 edge/TLS; C-12-03 VPS.
3. C-12-04 deploy con `.env.production` y BD final.
4. C-12-05 smoke completo; no publicar si falla checkout o sitemap.
5. C-12-06 ensayo de rollback cronometrado.
6. C-12-07 tenant 2 e informe de capacidad.
