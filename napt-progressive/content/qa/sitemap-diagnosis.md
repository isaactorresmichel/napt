# Diagnóstico sitemap — napt-progressive

**Fecha:** 2026-12-14T05:58:06+00:00 UTC · **Modo:** solo lectura · **Sitio:** http://napt-progressive.localhost:8100

## Causa

El sitemap core está **deshabilitado por la configuración de entorno de Bedrock**, no por nginx ni por un plugin.
`config/environments/development.php:17` define `DISALLOW_INDEXING=true`; el mu-plugin `bedrock-disallow-indexing`
(línea 18) engancha `pre_option_blog_public` a `__return_zero`, por lo que `get_option("blog_public")` devuelve 0
aunque la BD tenga 1. `WP_Sitemaps::sitemaps_enabled()` evalúa ese valor y `render_sitemaps()` responde 404.

Cadena exacta:

1. `GET /sitemap.xml` → WordPress canonical (`wp-includes/canonical.php:434-436`) → **301** a `/wp-sitemap.xml`.
2. `GET /wp-sitemap.xml` → `WP_Sitemaps::render_sitemaps()` → `sitemaps_enabled()=false` → `send_404()` (`class-wp-sitemaps.php:186-188`).

## Evidencia

| Comprobación | Resultado |
|---|---|
| permalink_structure (`wp option get permalink_structure`) | /%postname%/ |
| rewrite rule sitemap (`wp rewrite list`) | sitemap\.xml => index.php?sitemap=index; ^wp-sitemap\.xml$ => index.php?sitemap=index |
| blog_public (filtrado) (`wp option get blog_public`) | 0 |
| blog_public (BD cruda) (`SELECT option_value FROM wp_options WHERE option_name='blog_public'`) | 1 |
| DISALLOW_INDEXING (`wp eval "defined('DISALLOW_INDEXING')..."`) | true |
| mu-plugin (`bedrock-disallow-indexing.php`) | línea 18: add_action("pre_option_blog_public", "__return_zero") |
| config entorno (`config/environments/development.php`) | línea 17: Config::define("DISALLOW_INDEXING", true); staging.php línea 9 igual |
| sitemaps_enabled (`wp eval "wp_sitemaps_get_server()->sitemaps_enabled()"`) | 0 / false |
| filtro wp_sitemaps_enabled (`has_filter("wp_sitemaps_enabled")`) | sin callbacks (no hay plugin que lo desactive) |
| providers (`wp_sitemaps_get_server()->registry->get_providers()`) | vacío (register_sitemaps() no se ejecuta al estar deshabilitado) |
| simulación en memoria (sin escribir BD) (`add_filter("pre_option_blog_public", fn()=>1); new WP_Sitemaps()->init()`) | enabled=1, providers=posts,taxonomies,users, index_entries=8 (incluye ES vía Polylang) |
| plugins SEO (`wp plugin list / constantes RANK_MATH_VERSION, WPSEO_VERSION, AIOSEO_VERSION`) | ninguno instalado (Rank Math/Yoast/AIOSEO ausentes) |
| función wp_sitemaps_enabled() (`grep wp-includes/sitemaps.php`) | no existe en WP 7.1.5; solo el método WP_Sitemaps::sitemaps_enabled() (no es la causa) |
| robots.txt (`GET /robots.txt`) | 200; sin línea Sitemap: (add_robots solo se engancha si sitemaps está habilitado) |

**Simulación read-only:** forzando `blog_public=1` solo en memoria, `sitemaps_enabled=1`,
providers `posts,taxonomies,users` e índice con 8 entradas (incluye ES vía Polylang). No se escribió BD.

## Nginx y logs

- `docker/nginx/default.conf:46` `try_files $uri $uri/ /index.php?$args`; `:53` `fastcgi_pass php-fpm:9000`. Sin regla específica para sitemap.
- `/wp-sitemap.xml` llega a PHP (`X-Powered-By: PHP/8.4.28`) y devuelve la página 404 de WordPress.
- nginx: `GET /sitemap.xml 301` y `GET /wp-sitemap.xml 404`; php-fpm: `GET /index.php 404`.
- `robots.txt` 200 pero **sin** línea `Sitemap:` (solo se añade si el sitemap está habilitado).

## Plugins SEO

No hay Rank Math, Yoast ni AIOSEO instalados (`RANK_MATH_VERSION`/`WPSEO_VERSION`/`AIOSEO_VERSION` ausentes).
No hay filtro `wp_sitemaps_enabled` registrado. En WordPress 7.1.5 la función global `wp_sitemaps_enabled()` no existe;
el estado se consulta con el método `WP_Sitemaps::sitemaps_enabled()` (no es la causa del 404).

## Opciones de corrección (sin aplicar)

| Opción | Acción | Rebuild | Riesgo | Recomendada |
|---|---|---|---|---|
| A. Aceptar como esperado en dev/staging | Ajustar expectativa del smoke no-prod: /sitemap.xml 301 y /wp-sitemap.xml 404, o excluir sitemap en local/staging. | no | ninguno | sí |
| B. Habilitar sitemap core en dev/staging | Poner DISALLOW_INDEXING=false en config/environments/development.php (y staging si aplica) y rebuild de imagen. | sí | permite indexación en local/staging; rompe la convención de no-indexación | no |
| C. Filtro puntual wp_sitemaps_enabled | mu-plugin/filtro local: add_filter("wp_sitemaps_enabled", "__return_true"). | sí | sitemap visible aunque blog_public=0; intención contradictoria | no |
| D. Plugin SEO (Rank Math/Yoast) | Instalar y configurar Rank Math para su propio sitemap (/sitemap_index.xml). | sí | fuera de alcance actual; requiere decisión e instalación | no |
| E. Validar en producción | En producción (WP_ENV=production), comprobar /wp-sitemap.xml 200 y Sitemap: en robots.txt. | no | ninguno | sí |

## Deferred o corrección sin diseño

**Debe ir a Deferred.** Es comportamiento intencional de no-indexación en `development`/`staging` y **no requiere cambio de diseño**.
Producción no define `DISALLOW_INDEXING` y `blog_public` en BD es 1, por lo que el sitemap core debería responder 200;
conviene verificarlo en el despliegue (opción E). Si QA local exige un sitemap 200, la opción B es configuración de entorno + rebuild,
decisión del orquestador/arquitecto, no una corrección de plantillas.

JSON completo: `sitemap-diagnosis.json`. Sin cambios en BD, nginx, tema, compose, A ni B.
