# 07 — Entorno local A (legacy)

**Estado:** pendiente de ejecución (T-004).
**Objetivo:** levantar el respaldo heredado en local para consultarlo, exportar contenido y comparar contra B. **No se actualiza ni se modifica.**

---

## Requisitos

- Docker Desktop **corriendo** (versión instalada: 28.1.1).
- Apple Silicon (M4) con **Rosetta** habilitado para imágenes amd64.
- Puertos libres: 8080, 8081, 3307.
- ~10 GB de espacio libre (hay 81 GB).
- `napt-legacy/db/dumps/wordpress.napt-2026-12-08.sql` presente.

---

## Puertos y dominio

| Servicio | Host | Contenedor |
|---|---:|---:|
| NGINX | 8080 | 80 |
| phpMyAdmin | 8081 | 80 |
| MariaDB | 3307 | 3306 |

Dominio local: `napt-legacy.localhost`.

Si el navegador o `curl` no resuelven `*.localhost`, añadir a `/etc/hosts`:

```text
127.0.0.1 napt-legacy.localhost
```

---

## Cambios previstos en A

> A está congelado; estos cambios son solo para poder ejecutarlo localmente y se harán en una rama `local/docker` o en archivos no versionados, sin alterar el snapshot.

### 1. `config/.env` local

```dotenv
USE_MYSQL=true

DB_NAME="wordpress_napt"
DB_USER="wp_napt"
DB_PASSWORD="napt_local_dev"
DB_HOST="mariadb:3306"

DB_CHARSET="utf8mb4"
DB_COLLATE="utf8mb4_unicode_ci"

DB_PREFIX=wp_
WP_ENV=development
DISABLE_WP_CRON=true
```

> El `.env` real no se versiona (ya está en `.gitignore`).

### 2. `.docker/docker-compose-services.yml`

- Fijar `mariadb:10.6` (o `10.11` LTS) con `platform: linux/amd64` si no hay arm64.
- Añadir:
  ```yaml
  environment:
    MYSQL_ROOT_PASSWORD: root
    MYSQL_DATABASE: wordpress_napt
    MYSQL_USER: wp_napt
    MYSQL_PASSWORD: napt_local_dev
  ```
- Volumen nombrado para la BD:
  ```yaml
  volumes:
    - napt_legacy_db:/var/lib/mysql
  ```
- Healthcheck:
  ```yaml
  healthcheck:
    test: ["CMD", "mysqladmin", "ping", "-h", "localhost", "-proot"]
    interval: 5s
    timeout: 5s
    retries: 20
  ```
- Puertos: `8080:80`, `8081:80`, `3307:3306`.
- `php-fpm` con `platform: linux/amd64`.
- Contenedores renombrados a `napt-legacy-*`.

### 3. `.docker/php-fpm/Dockerfile`

- Repos Debian stretch a `archive.debian.org` (la imagen base es EOL).
- Añadir `gd` (con freetype/jpeg) y `exif`.
- Desactivar Xdebug por defecto (o dejar un perfil opcional).
- Mantener `mysqli`, `zip`, `intl`, `xsl`, `bz2`, `imap`, `yaml`.

Ejemplo de extensión gd:

```dockerfile
RUN apt-get update && apt-get install -y libfreetype6-dev libjpeg62-turbo-dev libpng-dev \
 && docker-php-ext-configure gd --with-freetype-dir=/usr/include/ --with-jpeg-dir=/usr/include/ \
 && docker-php-ext-install gd exif
```

### 4. NGINX local

- `server_name napt-legacy.localhost;`
- `root /application/public;`
- `fastcgi_pass php-fpm:9000;`
- Bloquear `/dev/` e `/info.php` (aunque sea local).

---

## Pasos de arranque

```bash
cd ~/Desktop/napt-workspace/napt-legacy

# 1. Levantar servicios
docker compose -f .docker/docker-compose-services.yml up -d --build

# 2. Esperar a que MariaDB esté healthy
docker compose -f .docker/docker-compose-services.yml ps

# 3. Importar el dump
docker compose -f .docker/docker-compose-services.yml exec -T mariadb \
  mysql -u root -proot wordpress_napt \
  < db/dumps/wordpress.napt-2026-12-08.sql

# 4. Verificar tablas
docker compose -f .docker/docker-compose-services.yml exec -T mariadb \
  mysql -u root -proot -e "SELECT COUNT(*) AS tablas FROM information_schema.tables WHERE table_schema='wordpress_napt';"

# 5. Abrir
open http://napt-legacy.localhost:8080/
```

### Notas sobre la importación

- El dump **no** incluye `CREATE DATABASE`; la base debe existir (el compose la crea con `MYSQL_DATABASE`).
- Si se usa `wordpress.napt` con punto, hay que citar el nombre con backticks en los comandos.
- Si el volumen ya existe y se quiere reimportar desde cero:
  ```bash
  docker compose -f .docker/docker-compose-services.yml down -v
  ```

---

## Smoke test

```bash
./scripts/smoke-test.sh http://napt-legacy.localhost:8080
```

Verificar manualmente:

- [ ] Home `200` y se ve el tema `napt`.
- [ ] `/es/` `200` y contenido en español.
- [ ] `/app/wp-login.php` carga.
- [ ] Login con un usuario de prueba.
- [ ] `/shop/` y un producto `200`.
- [ ] Imágenes de 2017 cargan (29 adjuntos).
- [ ] Menús EN/ES.
- [ ] Formulario de contacto (sin enviar correo real).
- [ ] Logs sin errores fatales:
  ```bash
  docker compose -f .docker/docker-compose-services.yml logs --tail=100 php-fpm
  ```

---

## Problemas esperados y soluciones

| Problema | Causa | Solución |
|---|---|---|
| `exec format error` o lentitud extrema | Imagen amd64 en M4 | Habilitar Rosetta en Docker Desktop; `platform: linux/amd64` |
| `apt-get update` falla | Debian stretch EOL | Cambiar `sources.list` a `archive.debian.org` |
| `Call to undefined function imagecreate()` | Falta gd | Añadir gd al Dockerfile |
| `Error establishing a database connection` | `DB_HOST=localhost` | Usar `mariadb:3306` |
| `Access denied for user 'wp.napt'` | Usuario no creado | Crear usuario/base o usar root |
| URLs a `dev.nutritionanpersonaltraining.com` | `siteurl`/`home` en BD | Las constantes los sobrescriben; si WP-CLI falla, actualizar opciones al host local |
| Página en blanco | PHP 7.2 + plugins antiguos | Revisar logs; no actualizar, es esperado en partes del legacy |
| `The server requested authentication method unknown` | Cliente MariaDB viejo | Usar la versión de MariaDB acordada; evitar MySQL 8 |

---

## Seguridad del entorno A

- Solo escuchar en `127.0.0.1` (Docker Desktop ya lo hace por defecto, pero verificar).
- Bloquear `/dev/` e `/info.php` en NGINX local.
- No exponer A a Internet ni a la red local.
- No reutilizar credenciales del dump.

---

## Criterios de aceptación

- [ ] MariaDB healthy y 93 tablas importadas.
- [ ] Home EN/ES responde 200.
- [ ] Admin accesible.
- [ ] 29 adjuntos cargan.
- [ ] Smoke test sin errores críticos.
- [ ] Snapshot post-importación generado con `scripts/db-export.sh legacy`.
- [ ] Documentado cualquier ajuste realizado.
