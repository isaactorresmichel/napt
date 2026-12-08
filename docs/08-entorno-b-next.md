# 08 — Entorno local B (next)

**Estado:** pendiente y **bloqueado por la decisión de plugins**.
**Objetivo:** crear un WordPress moderno tipo Bedrock con Elementor Free, vacío de contenido, listo para la migración.

---

## Stack propuesto

| Componente | Versión / decisión | Notas |
|---|---|---|
| CMS | WordPress última estable, fijada en `composer.lock` | Bedrock |
| PHP | `8.4-fpm` (arm64 nativo) | Evaluar 8.5 después |
| Servidor | NGINX alpine | |
| Base de datos | MariaDB 11.4 LTS | Volumen nombrado |
| Composer | 2.8 | `composer.lock` versionado |
| WP-CLI | Servicio dedicado | |
| Mail | Mailpit | Captura de correos |
| DB UI | Adminer | Alternativa ligera a phpMyAdmin |
| Node | 22 LTS | Solo si el tema hijo usa SCSS/JS |
| Tema | Hello Elementor + tema hijo `hello-elementor-napt` | |
| Page builder | Elementor Free | |
| Multilenguaje | Polylang Free + Connect Polylang for Elementor | |
| Formularios | Fluent Forms Free (recomendado) | Pendiente de confirmar |
| E-commerce | WooCommerce (si se confirma) | Pendiente |
| SEO | Rank Math o Yoast | Fase posterior |
| Seguridad | Wordfence o Sucuri | Fase staging/producción |

> Las versiones exactas se fijan al crear el proyecto; no usar `latest` en producción.

---

## Estructura propuesta

```text
napt-next/
├── composer.json
├── composer.lock
├── config/
│   ├── application.php
│   └── environments/
│       ├── development.php
│       ├── staging.php
│       └── production.php
├── web/
│   ├── index.php
│   ├── wp/                      # core vía Composer (gitignored)
│   └── app/
│       ├── themes/
│       │   └── hello-elementor-napt/
│       ├── plugins/             # vía Composer (gitignored)
│       ├── mu-plugins/
│       └── uploads/             # bind mount en desarrollo
├── docker/
│   ├── nginx/default.conf
│   ├── php/Dockerfile
│   └── mariadb/init/01-database.sql
├── docker-compose.yml
├── .env.example
├── Makefile
└── README.md
```

---

## Puertos y dominio

| Servicio | Host | Contenedor |
|---|---:|---:|
| NGINX | 8090 | 80 |
| Adminer | 8091 | 8080 |
| MariaDB | 3308 | 3306 |
| Mailpit (SMTP) | 1025 | 1025 |
| Mailpit (UI) | 8025 | 8025 |

Dominio local: `napt-next.localhost`.

---

## Plugins iniciales (propuesta, pendiente de decisión)

### Núcleo

- `wpackagist-plugin/elementor`
- `wpackagist-plugin/hello-elementor`
- `wpackagist-plugin/polylang`
- `wpackagist-plugin/connect-polylang-elementor`
- `wpackagist-plugin/fluentform` (o `contact-form-7` / `wpforms-lite`)

### Si la tienda continúa

- `wpackagist-plugin/woocommerce`
- `wpackagist-plugin/woocommerce-paypal-payments` (reemplazo de PPEC)
- `wpackagist-plugin/woocommerce-pdf-invoices-packing-slips` (si se necesitan facturas)

### Operación (fase staging/producción)

- SMTP: `wp-mail-smtp` o `easy-wp-smtp`.
- SEO: `seo-by-rank-math` o `wordpress-seo`.
- Seguridad: `wordfence` o `sucuri-scanner` (solo uno).
- Backups: `updraftplus`.
- Cache: según hosting (no instalar en local por ahora).

### Descartados explícitamente

- WPBakery / js_composer.
- LayerSlider, MasterSlider, Nextend Smart Slider.
- Ninja Forms.
- WP ERP / CRM.
- Los dos plugins duplicados de limit-login (`limit-login-attempts-reloaded` y `wps-limit-login`).
- Sucuri legacy (se evalúa uno moderno).

---

## Pasos de creación

### 1. Scaffolding Bedrock

```bash
cd ~/Desktop/napt-workspace
composer create-project roots/bedrock napt-next
```

> Requiere Composer local o usar el contenedor `composer`.

### 2. Docker

- `docker/php/Dockerfile` con PHP 8.4 y extensiones: `mysqli`, `pdo_mysql`, `gd`, `intl`, `zip`, `exif`, `opcache`, `bcmath`.
- `docker/nginx/default.conf` con root `/application/web` y `try_files`.
- `docker-compose.yml` con:
  - `mariadb:11.4` (healthcheck)
  - `php-fpm` (build)
  - `nginx` (8090)
  - `wp-cli`
  - `adminer` (8091)
  - `mailpit` (1025/8025)
- Volumen nombrado para la BD y bind mount para `web/app/uploads`.

### 3. `.env`

```dotenv
WP_ENV=development
WP_HOME=http://napt-next.localhost:8090
WP_SITEURL=${WP_HOME}/wp

DB_NAME=napt_next
DB_USER=napt_next
DB_PASSWORD=napt_next_dev
DB_HOST=mariadb

AUTH_KEY=...
SECURE_AUTH_KEY=...
# ... salts generados
```

### 4. Instalación

```bash
docker compose up -d --build
docker compose exec wp-cli wp core install \
  --url=http://napt-next.localhost:8090 \
  --title="Nutrition & Personal Training" \
  --admin_user=admin \
  --admin_email=dev@example.com \
  --admin_password='***' \
  --skip-email=true
```

### 5. Plugins y tema

```bash
docker compose exec wp-cli wp plugin install elementor hello-elementor polylang connect-polylang-elementor fluentform --activate
docker compose exec wp-cli wp theme activate hello-elementor
```

El tema hijo se versiona en `web/app/themes/hello-elementor-napt`.

### 6. Configuración

- **Permalinks:** `/%postname%/`.
- **Zona horaria:** America/Edmonton (o la de la clienta).
- **Idioma:** EN (Canadá) por defecto.
- **Elementor:** desactivar colores/fuentes por defecto, crear kit global, habilitar contenedores.
- **Polylang:** EN default oculto, ES en `/es/`; menús vacíos.
- **Fluent Forms:** formulario de contacto de prueba.
- **WooCommerce (si aplica):** USD, Canadá, pagos sandbox, sin productos.
- **Páginas esqueleto:** Home/Inicio, About/Nosotros, Services/Servicios, Contact/Contacto, Blog, Terms/Términos.

---

## Smoke test de B

- [ ] `http://napt-next.localhost:8090/` → 200.
- [ ] `/wp/wp-admin/` → login.
- [ ] Editor de Elementor abre y guarda una página de prueba.
- [ ] `/es/` funciona y el switcher cambia de idioma.
- [ ] Formulario de Fluent Forms envía a Mailpit (`http://localhost:8025`).
- [ ] `wp plugin list` y `wp theme list` sin errores.
- [ ] `composer install` reproducible.
- [ ] Logs sin errores fatales.

---

## Criterios de aceptación

- [ ] `docker compose up` levanta todo con healthchecks.
- [ ] WordPress instalado y admin accesible.
- [ ] Elementor Free operativo.
- [ ] Polylang EN/ES operativo.
- [ ] Formulario de prueba envía correo.
- [ ] Tema hijo versionado y activo.
- [ ] `.env.example` documentado y `.env` ignorado.
- [ ] README del proyecto B con comandos de arranque/reset.

---

## Pendientes para arrancar B

1. Confirmar si **WooCommerce** continúa.
2. Confirmar **Fluent Forms** vs otra alternativa free.
3. Confirmar **Polylang** vs TranslatePress/WPML.
4. Confirmar **tema hijo** vs plugin Header & Footer Builder.
5. Confirmar versiones de PHP/WordPress a fijar (se tomarán las estables al momento de crear el proyecto).
