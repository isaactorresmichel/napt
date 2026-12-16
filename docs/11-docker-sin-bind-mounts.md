# 11 — Docker sin bind mounts

> **Nota (2026-12-16):** B (`napt-next`) está archivado (`docs/adr/009-archivo-b.md`); código en `archived/napt-next/` (fuera de git) y volúmenes `napt_next_db` / `napt_next_uploads` retirados. El proyecto principal es C (`napt-progressive`, ver `docs/19-plan-c.html`). Las secciones de B se conservan como referencia histórica.

## Decisión

**No se monta el código desde el host.** En macOS, los bind mounts (`.:/app`) son lentos y afectan especialmente a WordPress/Elementor (muchos archivos pequeños). El código se **hornea en las imágenes** durante el build.

Solo se usan **volúmenes nombrados** para datos que deben persistir:

- MariaDB (`napt_legacy_db`; `napt_next_db` histórico, retirado).
- Uploads de C (`napt_progressive_dev_uploads`; `napt_next_uploads` histórico, retirado).
- Opcional: datos de Mailpit.

---

## Arquitectura

### A — legacy

```text
napt-legacy/  ──build──▶  php-fpm (amd64, PHP 7.2)  /var/www/html
                       └─  nginx (arm64)             /var/www/html/public
mariadb:10.11  ──────▶  volumen napt_legacy_db
db/dumps/*.sql ──stdin─▶  importación manual
```

- PHP 7.2 se ejecuta como `linux/amd64` (Rosetta) porque no hay imagen arm64.
- NGINX es arm64 y sirve los estáticos copiados a su imagen.
- El dump se importa con `mysql < dump.sql` desde el host; no se monta.
- `.dockerignore` excluye `config/.env`, `config/password.php`, `public/dev`, `public/info.php` y logs operativos.

### B — next (histórico, archivado 2026-12-16)

```text
archived/napt-next/  ──build──▶  builder (Composer) ──▶ php-fpm (PHP 8.4) /var/www/html
                                          └─▶ nginx (alpine)    /var/www/html/web
mariadb:11.4  ──────▶  volumen napt_next_db
uploads       ──────▶  volumen napt_next_uploads
```

- El stage `builder` ejecuta `composer install` y genera `vendor/` + `web/wp`.
- `php-fpm` y `nginx` copian el resultado del builder.
- Los plugins/temas descargados se incluyen en `web/` antes del build.
- `.env` no se copia a la imagen; se inyecta con `env_file` en runtime.
- El volumen de uploads se monta en **php-fpm y nginx** para que ambos vean los medios.

---

## Por qué

| Bind mounts | Imágenes |
|---|---|
| Lentos en macOS (I/O) | Rápidos en runtime |
| Dependen del estado del host | Reproducibles |
| Riesgo de mezclar archivos locales | Imagen inmutable y versionable |
| Fácil hot reload | Requiere rebuild |

Como el contenido se edita en WordPress/Elementor (BD), el hot reload de código no es crítico. Los cambios de tema/plugins se hacen en el host y se reconstruye.

---

## Flujo de desarrollo

### Cambio de tema/plugin/código

```bash
# C (vigente)
./scripts/env-progressive.sh up --build

# B (histórico, archivado): cd archived/napt-next && make build && make up
```

### Cambio de contenido (Elementor/WooCommerce)

No requiere rebuild; se guarda en la BD.

### Cambio de configuración

- `.env`: reiniciar contenedores (`make down && make up`).
- `docker-compose.yml` o Dockerfile: rebuild.

### Dependencias Composer

Se resuelven en build. **`composer.lock` está versionado** en B: `composer install`
en el stage `builder` falla si el lock no corresponde a `composer.json`, así que
un build roto detecta el desajuste. Para actualizar:

1. Cambiar `composer.json`.
2. Regenerar el lock con Composer y **versionarlo** en el mismo commit.
3. `make build` (valida el lock) y `make up`.
4. Probar.

No se actualiza `composer.lock` sin tarea y sin rebuild de validación.

---

## Volúmenes y persistencia

| Volumen | Contenido | Borrar con |
|---|---|---|
| `napt_legacy_db` | BD legacy | `down -v` |
| `napt_next_db` | BD de B (histórico; retirado 2026-12-16) | — |
| `napt_next_uploads` | Medios de B (histórico; retirado 2026-12-16) | — |

Los uploads de A viven en la imagen (referencia de solo lectura). Si A necesita escribir, se pierde al reconstruir; es aceptable.

---

## Permisos runtime (B)

El código **no es escribible por PHP**. En el build de `php-fpm`:

- `/var/www/html` y todo su contenido pertenece a `root:root` con `a+rX` y sin
  escritura para grupo/otros.
- **`web/app` es `root:root` 755**: PHP no puede crear archivos en la raíz del
  content dir. El core (`web/wp`), `vendor`, `plugins`, `themes` y `mu-plugins`
  quedan **solo lectura** para `www-data`.
- Solo se pre-provisionan (en build) los artefactos mutables concretos, con
  dueño `www-data`:
  - `web/app/uploads` (medios y CSS de Elementor; es volumen).
  - `web/app/cache` y `web/app/cache/wp-rocket` (WP Rocket).
  - `web/app/wflogs` (Wordfence).
  - `web/app/wp-rocket-config` (config de WP Rocket).
  - `web/app/updraft` (UpdraftPlus).
  - `web/app/advanced-cache.php` (drop-in de WP Rocket).
  - `web/app/debug.log`.
- El directorio raíz `/var/www/html` ya no es `1777`.

Verificación (dentro del contenedor, como `www-data`):

```bash
docker compose exec --user www-data php-fpm sh -c '
  echo x > /var/www/html/web/app/plugins/probe.php || echo "plugins read-only OK"
  echo x > /var/www/html/web/app/probe.php || echo "web/app read-only OK"
  echo x > /var/www/html/web/app/uploads/probe.txt && echo "uploads writable OK"
'
```

### NGINX y uploads

- `web/app/uploads` se monta **read-only en NGINX**; solo `php-fpm` escribe.
- NGINX bloquea `/app/wflogs`, `/app/cache`, `/app/wp-rocket-config`,
  `/app/updraft`, `wp-config.php`, `.local-admin`, `.env` y extensiones
  sensibles (`.log`, `.sql`, `.bak`, `.old`, `.zip`, `.ini`, `.conf`, etc.).
- La regla de denegación va **antes** de `location ~ \.php$` para que no se
  ejecuten PHP de configuración/caché/logs.

### Dev vs producción

| Entorno | Código | Cambios de código |
|---|---|---|
| Dev/local | read-only en runtime | editar en host + `make build && make up` |
| Staging | read-only | imagen taggeada + redeploy |
| Producción | **read-only** | imagen taggeada + redeploy |

Consecuencias en dev (esperadas, no bugs):

- No se actualizan plugins/temas desde el admin: se reemplazan en el host y se
  reconstruye la imagen.
- WordPress no puede escribir `.user.ini` ni `wordfence-waf.php` en la raíz.
  Por decisión del arquitecto, Wordfence se **desactiva en local** y se valida
  en staging/producción (ver [`13-actualizaciones-mensuales.md`](13-actualizaciones-mensuales.md)).
- WP Rocket no puede escribir la raíz de `web/`; sus artefactos viven en
  `web/app` y se regeneran con `make rocket-init` tras recrear el contenedor.
- Los comandos WP-CLI corren como `www-data`
  (`docker compose exec -u www-data ...`; `make wp` ya lo hace así) y sin
  `--allow-root`, para no dejar archivos de `root` en directorios mutables.

---

## Secretos

- `.env` no se copia a la imagen (`.dockerignore`).
- `env_file` inyecta variables en runtime.
- No hay license keys en la imagen.
- No commitear `.env`, ZIPs ni dumps.

---

## Validación

```bash
# Sintaxis del compose (no requiere daemon)
docker compose config

# Build y arranque
docker compose build
docker compose up -d

# Estado
docker compose ps
```

En A:

```bash
docker compose -f .docker/docker-compose.local.yml config
```

---

## Trade-offs

- **Rebuild** tras cambios de código; puede tardar.
- **No hot reload** de PHP/CSS.
- **Imágenes más grandes** (código + plugins).
- **Mayor reproducibilidad** y **mejor performance** en macOS.

---

## Criterios de aceptación

- [ ] Ningún servicio usa bind mount del código.
- [ ] Solo volúmenes nombrados para BD/uploads.
- [ ] `.env` fuera de la imagen.
- [x] Build reproducible (con `composer.lock` en B, versionado en `b965c05`).
- [ ] Código read-only para PHP; solo uploads/cache/wflogs (y el mínimo de WP
      Rocket) escribibles.
- [ ] `docker compose config` válido.
- [ ] Documentación de rebuild clara.
