# 11 — Docker sin bind mounts

## Decisión

**No se monta el código desde el host.** En macOS, los bind mounts (`.:/app`) son lentos y afectan especialmente a WordPress/Elementor (muchos archivos pequeños). El código se **hornea en las imágenes** durante el build.

Solo se usan **volúmenes nombrados** para datos que deben persistir:

- MariaDB (`napt_legacy_db`, `napt_next_db`).
- Uploads de B (`napt_next_uploads`).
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

### B — next

```text
napt-next/  ──build──▶  builder (Composer) ──▶ php-fpm (PHP 8.4) /var/www/html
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
cd napt-next
make build
make up
```

### Cambio de contenido (Elementor/WooCommerce)

No requiere rebuild; se guarda en la BD.

### Cambio de configuración

- `.env`: reiniciar contenedores (`make down && make up`).
- `docker-compose.yml` o Dockerfile: rebuild.

### Dependencias Composer

Se resuelven en build. Para actualizar:

1. Cambiar `composer.json`.
2. `make build`.
3. Extraer `composer.lock` si cambió.
4. Probar.

---

## Volúmenes y persistencia

| Volumen | Contenido | Borrar con |
|---|---|---|
| `napt_legacy_db` | BD legacy | `down -v` |
| `napt_next_db` | BD nueva | `down -v` |
| `napt_next_uploads` | Medios de B | `down -v` |

Los uploads de A viven en la imagen (referencia de solo lectura). Si A necesita escribir, se pierde al reconstruir; es aceptable.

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
- [ ] Build reproducible (con `composer.lock` en B).
- [ ] `docker compose config` válido.
- [ ] Documentación de rebuild clara.
