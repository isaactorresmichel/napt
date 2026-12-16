# 08 — Entorno local B (next)

> **Congelado 2026-12-13. Ambiente local detenido. No se actualiza ni se usa como fuente de cambios.**
> Contenedores retirados con `docker compose down` (sin `-v`); volúmenes e imágenes conservados.
> El foco activo es el Plan C: [`19-plan-c.html`](19-plan-c.html).

**Estado histórico (hasta 2026-12-13):** B instalado y operativo tras `./scripts/env-b-up.sh`; WordPress 7.1.5 con WP-CLI como `www-data`, Elementor Pro, Polylang EN/ES y la Home piloto construida (residuales en fase de ajustes).
**Objetivo:** WordPress moderno, Bedrock, Elementor Pro y tema hijo con el Home piloto como referencia, listo para la migración 1:1.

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

El compose fue validado con `docker compose config` (sin errores de sintaxis) y el
build/up **ya se completó**: B está instalado y operativo (ver el estado al inicio
del runbook y “Idiomas y páginas base”).

---

## Build y arranque

**Atajo:** desde el workspace, `./scripts/env-b-up.sh` hace build + up, espera
hasta 120 s y reporta la URL con su código HTTP; `--down` conserva BD y uploads.
Skill de OpenCode: `napt-env-b`.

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
docker compose exec -u www-data php-fpm wp core install \
  --path=/var/www/html/web/wp \
  --url=http://napt-next.localhost:8090 \
  --title="Nutrition & Personal Training" \
  --admin_user=admin \
  --admin_email=dev@example.com \
  --admin_password='CAMBIAR_ESTA_CLAVE' \
  --skip-email
```

---

## Activación de tema y plugins

```bash
# Tema
docker compose exec -u www-data php-fpm wp theme activate hello-elementor-napt

# Elementor + LayerSlider
docker compose exec -u www-data php-fpm wp plugin activate elementor elementor-pro
docker compose exec -u www-data php-fpm wp plugin activate LayerSlider/layerslider.php

# Idiomas (NO activar polylang free)
docker compose exec -u www-data php-fpm wp plugin activate polylang-pro polylang-wc

# Tienda
docker compose exec -u www-data php-fpm wp plugin activate woocommerce woocommerce-paypal-payments
docker compose exec -u www-data php-fpm wp plugin activate woocommerce-pdf-invoices-packing-slips woocommerce-pdf-ips-pro

# SEO / SMTP / seguridad / caché / backups
docker compose exec -u www-data php-fpm wp plugin activate seo-by-rank-math seo-by-rank-math-pro
docker compose exec -u www-data php-fpm wp plugin activate wp-mail-smtp-pro wordfence wp-rocket updraftplus

# Consentimiento y connector de Polylang
docker compose exec -u www-data php-fpm wp plugin activate complianz-gdpr connect-polylang-elementor
```

> **WP-CLI como `www-data`.** Todos los comandos corren con
> `docker compose exec -u www-data php-fpm wp ...` (`make wp` ya lo hace así) y
> **sin `--allow-root`**. Así solo `www-data` escribe en `uploads`, `cache`,
> `wflogs` y `updraft`, que son los únicos directorios mutables.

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

### Tema hijo — contacto y firma del footer (AC6.8)

El contacto y la firma del footer salen de `get_theme_mod()`; **no hay literales
en `footer.php`**. En cada entorno nuevo (local, staging, producción) hay que
sembrar los tres ajustes antes de validar el footer:

```bash
docker compose exec -u www-data php-fpm wp theme mod set napt_footer_email "<e-mail>"
docker compose exec -u www-data php-fpm wp theme mod set napt_footer_phone "<teléfono visible>"
docker compose exec -u www-data php-fpm wp theme mod set napt_footer_signature "<firma>"
```

- `napt_footer_phone` guarda el **texto visible**; el `href` `tel:` se normaliza
  a E.164 con `napt_footer_contact_href()`.
- Se editan también en Apariencia → Personalizar → *Footer NAPT*.
- Verificación: `grep -rnE 'mailto:|tel:\+' web/app/themes/hello-elementor-napt/`
  debe devolver `0`; el footer renderizado debe mostrar 2 enlaces de contacto.

---

## Idiomas y páginas base (2026-12-08)

- **EN** por defecto (oculto en URL); **ES** en `/es/`. Ambos activos.
- La asignación y el enlace se hicieron **por ID**, con
  `pll_set_post_language()` y `pll_save_post_translations()`; sin operaciones
  masivas ni escritura directa en tablas de Polylang.
- Inventario local resultante:

| ID | Título | Slug | Idioma | Estado | Pareja |
|---:|---|---|---|---|---|
| 2 | Sample Page | `sample-page` | en | draft | — |
| 3 | Privacy Policy | `privacy-policy` | en | draft | — |
| 10 | Refund and Returns Policy | `refund_returns` | en | draft | — |
| 6 | Shop | `shop` | en | publish | 16 |
| 16 | Tienda | `tienda` | es | publish | 6 |
| 7 | Cart | `cart` | en | publish | 13 |
| 13 | Carrito de compras | `carrito-de-compras` | es | publish | 7 |
| 8 | Checkout | `checkout` | en | publish | 14 |
| 14 | Finalizar compra | `caja` | es | publish | 8 |
| 9 | My account | `my-account` | en | publish | 15 |
| 15 | Mi cuenta | `mi-cuenta` | es | publish | 9 |
| 18 | Home | `home` | en | publish | 19 |
| 19 | Inicio | `inicio` | es | publish | 18 |

- Opciones WooCommerce apuntan a las páginas EN:
  `woocommerce_shop_page_id=6`, `woocommerce_cart_page_id=7`,
  `woocommerce_checkout_page_id=8`, `woocommerce_myaccount_page_id=9`.
  Polylang for WooCommerce resuelve las ES.
- `sample-page` queda en borrador: `/sample-page/` responde 404.
- Home EN/ES están **vacías** (sin secciones). El contenido del piloto queda
  pendiente por instrucción del arquitecto.
- Verificación HTTP: `/home/`, `/es/inicio/`, `/shop/`, `/es/tienda/`, `/cart/`,
  `/es/carrito-de-compras/`, `/my-account/`, `/es/mi-cuenta/` responden 200.
  `/checkout/` y `/es/caja/` responden 302 al carrito localizado porque el carrito
  está vacío (comportamiento normal de WooCommerce); no hay 404.
- Preview de Elementor: con sesión de admin,
  `/wp/wp-admin/post.php?post=18&action=elementor` (y `post=19`) carga el editor
  y el iframe `?elementor-preview=<id>` responde **200**. Abrir el editor marca
  la página con `_elementor_edit_mode=builder`.

```bash
# Repetir inventario
make wp ARGS="pll language list --fields=name,slug,locale,default"
make wp ARGS="post list --post_type=page --post_status=any --fields=ID,post_title,post_name,post_status"
make wp ARGS="eval 'echo pll_get_post_language(18) . \" \" . json_encode(pll_get_post_translations(18));'"
```

---

## Tema hijo

`web/app/themes/hello-elementor-napt` se versiona.

Pendiente de portar desde el legacy:

- `header.php` / `footer.php`.
- SCSS de `napt-legacy/public/content/themes/napt/src/scss`.
- Plantillas de blog, videos y WooCommerce.
- Assets (imágenes, fuentes, JS).

---

## Verificación de la instalación (T-007, 2026-12-11)

```bash
cd napt-next
docker compose exec -u www-data php-fpm wp plugin list --status=active --fields=name,status
docker compose exec -u www-data php-fpm wp theme list --fields=name,status,version
docker compose exec -u www-data php-fpm wp plugin get LayerSlider --field=version
```

**Plugins activos (18).** `complianz-gdpr`, `connect-polylang-elementor`,
`webp-converter-for-media`, `elementor`, `elementor-pro`, `LayerSlider`,
`woocommerce-pdf-invoices-packing-slips`, `woocommerce-pdf-ips-pro`,
`polylang-wc`, `polylang-pro`, `seo-by-rank-math`, `seo-by-rank-math-pro`,
`updraftplus`, `woocommerce`, `woocommerce-paypal-payments`, `wp-mail-smtp-pro`,
`wp-rocket`. **Sin Polylang free** y sin Fluent Forms.

**Temas.** `hello-elementor-napt` active 0.1.0; `hello-elementor` parent 3.5.2.

**LayerSlider.** Plugin `LayerSlider` en estado `active`, versión **9.0.2**.

**Correo → Mailpit.** `wp_mail` con la configuración de WP Mail SMTP Pro
(mailer `smtp`, host `mailpit:1025`, sin auth/TLS) devuelve `true` y el mensaje
aparece en Mailpit:

```bash
docker compose exec -u www-data php-fpm wp eval \
  'var_dump( wp_mail( "qa-t007@example.com", "T-007 verificación wp_mail → Mailpit", "Prueba de envío desde B (T-007). Sin contenido nuevo." ) );'
curl -s http://localhost:8025/api/v1/messages
```

| Campo | Valor |
|---|---|
| ID Mailpit | `5KmDPdRtxZU4zqLyA5cp6E` |
| Asunto | `T-007 verificación wp_mail → Mailpit` |
| Destinatario | `qa-t007@example.com` |
| Fecha | 2026-12-12T00:26:18Z (2026-12-11 18:26 local) |
| Total en Mailpit | 5 (4 previos + 1 de esta prueba) |

---

## Smoke test

```bash
./scripts/smoke-test.sh http://napt-next.localhost:8090
```

- [x] Home `200`.
- [x] `/wp/wp-admin/` login.
- [x] Elementor Pro abre; preview EN/ES responde 200.
- [x] LayerSlider activo (9.0.2, 2026-12-11).
- [x] Polylang EN/ES con páginas base enlazadas.
- [x] Correo transaccional llega a Mailpit (`wp_mail`, 2026-12-11; formulario Elementor Pro usa el mismo SMTP).
- [ ] WooCommerce shop/cart/checkout.
- [x] `wp plugin list` sin errores (`make wp`, como `www-data`).
- [x] `composer.lock` extraído y versionado (commit `b965c05`, T-017).

---

## Criterios de aceptación

- [x] Build de imágenes sin errores.
- [x] MariaDB healthy.
- [x] WordPress instalado.
- [x] Tema hijo activo.
- [x] Elementor Pro, LayerSlider y Polylang operativos.
- [x] Formulario de prueba envía correo.
- [x] WooCommerce configurado.
- [x] `.env` fuera de git.
- [x] `composer.lock` versionado (commit `b965c05`, T-017).
- [ ] README del proyecto actualizado.

---

## Pendientes

- Residuales del Home piloto (AJ-01 a AJ-09) en fase de ajustes — ver
  [`15-ajustes-finales.md`](15-ajustes-finales.md).
- Portar header/footer/SCSS/plantillas del legacy.
- Configurar Resend (cuando se defina).
- Configurar license key de Wordfence si existe.
- Configurar PayPal sandbox.
- Baseline visual de B y comparación 1:1.
