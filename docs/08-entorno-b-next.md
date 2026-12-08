# 08 — Entorno local B (next)

**Estado:** scaffold Bedrock y compose creados; pendiente de build/up e instalación (T-006/T-007).
**Objetivo:** WordPress moderno, Bedrock, Elementor Pro y tema hijo, sin contenido, listo para la migración 1:1.

---

## Stack

| Componente | Versión / decisión |
|---|---|
| CMS | WordPress 7.1.5 (Bedrock) |
| PHP | 8.4-fpm (arm64 nativo) |
| Servidor | NGINX 1.27 alpine |
| Base de datos | MariaDB 11.4 LTS |
| Composer | 2.x (build) |
| WP-CLI | Incluido en la imagen PHP |
| Tema | Hello Elementor 3.5.2 + `hello-elementor-napt` |
| Page builder | Elementor 4.4.3 + Elementor Pro 4.4.2 |
| Sliders | LayerSlider 9.0.2 |
| Forms | Elementor Pro Form |
| E-commerce | WooCommerce 11.3.1 + WooCommerce PayPal Payments 4.2.3 |
| Facturas | PDF Invoices & Packing Slips 6.0.1 + Professional 2.29.0 |
| Idiomas | Polylang Pro 3.9.2 + Polylang for WooCommerce 2.3 + Connect Polylang 2.6.0 |
| SEO | Rank Math 1.0.284 + PRO 3.0.126 |
| SMTP | WP Mail SMTP Pro 4.10.4 (Resend) |
| Seguridad | Wordfence 9.2.0 |
| Consentimiento | Complianz 7.5.9 |
| Caché | WP Rocket 3.24.3 |
| Backups | UpdraftPlus 2.26.16.26 |
| Imágenes | Converter for Media 6.7.5 |
| Dev | Query Monitor 4.1.2 |

---

## Estructura

```text
napt-next/
├── composer.json
├── config/
│   ├── application.php
│   └── environments/
│       ├── development.php
│       ├── staging.php
│       └── production.php
├── docker/
│   ├── app/Dockerfile          # stages: builder, php, nginx
│   └── nginx/default.conf
├── web/
│   ├── index.php
│   ├── wp-config.php
│   ├── wp/                     # generado por Composer (gitignored)
│   └── app/
│       ├── plugins/            # 20 plugins de los ZIPs (gitignored)
│       ├── themes/
│       │   ├── hello-elementor/        # gitignored
│       │   └── hello-elementor-napt/   # tema hijo versionado
│       ├── mu-plugins/
│       └── uploads/            # volumen nombrado
├── docker-compose.yml
├── .env / .env.example
├── .dockerignore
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
| Mailpit SMTP | 1025 | 1025 |
| Mailpit UI | 8025 | 8025 |

Dominio local: `napt-next.localhost`.

---

## Sin bind mounts

- El código se copia a las imágenes en build.
- `web/wp` y `vendor` se generan con Composer en el stage `builder`.
- `web/app/plugins` y `web/app/themes/hello-elementor` vienen de los ZIPs y se incluyen en la imagen.
- `web/app/uploads` es un volumen nombrado montado en **php-fpm y nginx**.
- Cambios de código requieren rebuild: `make build && make up`.

Detalle en [`11-docker-sin-bind-mounts.md`](11-docker-sin-bind-mounts.md).

El compose fue validado con `docker compose config` (sin errores de sintaxis). El build/up queda pendiente de Docker Desktop.

---

## Build y arranque

```bash
cd ~/Desktop/napt-workspace/napt-next

cp .env.example .env
# Ajustar DB_* y salts en .env

# Extraer los ZIPs de ../plugins en web/app/plugins y themes
./scripts/prepare-plugins.sh

make build
make up
make ps
```

La primera build resuelve dependencias de Composer. Bedrock no trae `composer.lock`; después del primer build:

```bash
docker compose exec php-fpm cat /var/www/html/composer.lock > composer.lock
```

Luego rebuild para usar el lock versionado.

---

## Instalación de WordPress

```bash
docker compose exec php-fpm wp core install \
  --path=/var/www/html/web/wp \
  --url=http://napt-next.localhost:8090 \
  --title="Nutrition & Personal Training" \
  --admin_user=admin \
  --admin_email=dev@example.com \
  --admin_password='CAMBIAR_ESTA_CLAVE' \
  --skip-email \
  --allow-root
```

---

## Activación de tema y plugins

```bash
# Tema
docker compose exec php-fpm wp theme activate hello-elementor-napt --allow-root

# Elementor + LayerSlider
docker compose exec php-fpm wp plugin activate elementor elementor-pro --allow-root
docker compose exec php-fpm wp plugin activate LayerSlider/layerslider.php --allow-root

# Idiomas (NO activar polylang free)
docker compose exec php-fpm wp plugin activate polylang-pro polylang-wc --allow-root

# Tienda
docker compose exec php-fpm wp plugin activate woocommerce woocommerce-paypal-payments --allow-root
docker compose exec php-fpm wp plugin activate woocommerce-pdf-invoices-packing-slips woocommerce-pdf-ips-pro --allow-root

# SEO / SMTP / seguridad / caché / backups
docker compose exec php-fpm wp plugin activate seo-by-rank-math seo-by-rank-math-pro --allow-root
docker compose exec php-fpm wp plugin activate wp-mail-smtp-pro wordfence wp-rocket updraftplus --allow-root

# Consentimiento y connector de Polylang
docker compose exec php-fpm wp plugin activate complianz-gdpr connect-polylang-elementor --allow-root
```

> **Polylang Pro incluye el core de Polylang**. No instalar ni activar el plugin free.
>
> **Wordfence**: si no hay license key, funciona como free; no asumir Threat Feed premium.

---

## Configuración inicial

### WordPress

- Permalinks: `/%postname%/`.
- Zona horaria: America/Edmonton.
- Idioma: English (Canada).
- `WP_DEBUG`: true en development (Bedrock ya lo define).

### Polylang

- EN por defecto, oculto en URL.
- ES en `/es/`.
- Menús: Primary, Footer, Social.
- Traducir páginas, posts, productos y categorías.
- Connect Polylang for Elementor activo.

### Elementor

- Desactivar colores/fuentes por defecto.
- Crear kit global con los colores del legacy (`#de3e3e`, `#56585b`, `#aaafb3`).
- Habilitar contenedores flex/grid.
- No usar Theme Builder para header/footer; eso vive en el tema hijo.
- Formularios: Elementor Pro Form.

### WooCommerce

- Moneda USD.
- País Canadá (AB).
- Precios sin impuesto incluido.
- GST 5%.
- Guest checkout y registro en checkout.
- PayPal Payments en sandbox.
- Sin pedidos históricos.

### Complianz

- Configurar banner y categorías.
- Bloquear scripts de analítica/marketing si se añaden.
- Estilo acorde a la identidad.

---

## Tema hijo

`web/app/themes/hello-elementor-napt` se versiona.

Pendiente de portar desde el legacy:

- `header.php` / `footer.php`.
- SCSS de `napt-legacy/public/content/themes/napt/src/scss`.
- Plantillas de blog, videos y WooCommerce.
- Assets (imágenes, fuentes, JS).

---

## Smoke test

```bash
./scripts/smoke-test.sh http://napt-next.localhost:8090
```

- [ ] Home `200`.
- [ ] `/wp/wp-admin/` login.
- [ ] Elementor Pro abre y guarda una página.
- [ ] LayerSlider activo.
- [ ] Polylang EN/ES.
- [ ] Formulario Elementor Pro envía a Mailpit (`http://localhost:8025`).
- [ ] WooCommerce shop/cart/checkout.
- [ ] `wp plugin list` sin errores.
- [ ] `composer.lock` extraído y versionado.

---

## Criterios de aceptación

- [ ] Build de imágenes sin errores.
- [ ] MariaDB healthy.
- [ ] WordPress instalado.
- [ ] Tema hijo activo.
- [ ] Elementor Pro, LayerSlider y Polylang operativos.
- [ ] Formulario de prueba envía correo.
- [ ] WooCommerce configurado.
- [ ] `.env` fuera de git.
- [ ] `composer.lock` versionado.
- [ ] README del proyecto actualizado.

---

## Pendientes

- Portar header/footer/SCSS/plantillas del legacy.
- Configurar Resend (cuando se defina).
- Configurar license key de Wordfence si existe.
- Configurar PayPal sandbox.
- Baseline visual de B y comparación 1:1.
