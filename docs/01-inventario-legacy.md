# 01 — Inventario del legacy y del workspace

## Origen y destino

| Campo | Valor |
|---|---|
| Origen | `~/Desktop/nutritionandpersonaltraining.com-dockerized` |
| Destino A | `~/Desktop/napt-workspace/napt-legacy` |
| Fecha de movimiento | 2026-12-08 |
| Método | `mv` (preserva `.git`, `vendor`, uploads y permisos) |
| Rama git A | `legacy/frozen` |
| Commit de snapshot | `5719812` — “Snapshot legacy NAPT 2026-12-08: plugins y cambios de produccion” |
| Tag | `legacy-snapshot-2026-12-08` |

---

## Estructura del workspace

```text
napt-workspace/
├── README.md
├── AGENTS.md
├── .gitignore
├── docs/
├── tasks/
├── scripts/
├── plugins/                  # ZIPs (IGNORADO por git)
│   ├── elementor-pro.zip
│   ├── layerslider.zip
│   ├── ...                   # 10 premium
│   └── free/
│       ├── elementor.zip
│       ├── woocommerce.zip
│       └── ...               # 10 free
├── napt-legacy/              # A (repo git propio, congelado)
├── napt-progressive/         # C (Plan C, proyecto principal)
└── archived/napt-next/       # B (Bedrock, archivado 2026-12-16; fuera de git)
```

La carpeta `plugins/` está en `.gitignore`: contiene ZIPs premium/free y no debe versionarse. El manifiesto con versiones y hashes está en [`anexos/plugins-descargados.md`](anexos/plugins-descargados.md).

---

## Qué contiene A

```text
napt-legacy/
├── .docker/                  # nginx, php-fpm, compose legacy
├── .git/                     # historial y remoto GitLab
├── .vscode/
├── composer.json/lock
├── config/                   # application.php, .env, salts, nginx de producción
├── db/
│   ├── dumps/
│   │   └── wordpress.napt-2026-12-08.sql
│   ├── init/.gitkeep
│   └── README.md
├── migrations/               # 4 dumps históricos de 2019
├── public/
│   ├── app/                  # WordPress core 5.2.1
│   ├── content/
│   │   ├── languages/
│   │   ├── plugins/          # 26 plugins
│   │   ├── themes/           # napt + twenty*
│   │   └── uploads/          # 299 archivos
│   ├── dev/                  # scripts peligrosos heredados
│   ├── index.php
│   ├── info.php              # phpinfo()
│   └── wp-config.php
├── src/                      # código PHP propio
├── vendor/                   # dependencias Composer
└── README.md
```

---

## Tamaños

| Ruta | Tamaño |
|---|---:|
| `public/app` | 45 MB |
| `public/content/plugins` | 129 MB |
| `public/content/themes/napt` | 12 MB |
| `public/content/uploads` | 41 MB |
| `vendor` | 15 MB |
| Dump principal | 3.0 MB |
| Repo git (pack) | ~64 MB |
| Total A | ~335 MB |

---

## Git: estado congelado

El respaldo tenía cambios de producción sin commitear y dos plugins sin trackear. Para preservarlos se creó una rama y un commit de snapshot:

- Cambios incluidos: `config/nutritionandpersonaltraining.com.conf` (Certbot), `GeoLite2-Country.mmdb`, `log.htm`.
- Plugins incluidos: `limit-login-attempts-reloaded` 2.25.3 y `wps-limit-login` 1.5.6.
- Excluidos del commit: el dump (PII/credenciales) y `.DS_Store`.
- El dump queda ignorado por `.gitignore` (`db/dumps/*.sql`).

El remoto sigue siendo `https://<redactado>@gitlab.com/crayonmx/nutritionandpersonaltraining-dockerized.git`. **No se hizo push**; el snapshot es local.

Los archivos del entorno local sin bind mounts viven en la rama **`local/docker`**: `.docker/docker-compose.local.yml`, `.docker/local/*` y `.dockerignore`. El snapshot original sigue en el tag `legacy-snapshot-2026-12-08` y en `legacy/frozen`.

---

## Dump principal

| Campo | Valor |
|---|---|
| Archivo | `db/dumps/wordpress.napt-2026-12-08.sql` |
| Tamaño | 3,171,078 bytes |
| SHA-256 | `c3b1f0edc0e826859536950baaac601b904dde700805d86fcda3f482e655af6f` |
| Servidor | MariaDB 10.4.18 |
| Base | `wordpress.napt` |
| Tablas | 93 |
| Fin del dump | `2026-12-08 09:46:28` |

---

## Plugins descargados

### Premium (GPL Club, 10)

Elementor Pro 4.4.2, LayerSlider 9.0.2, Polylang Pro 3.9.2, Polylang for WooCommerce 2.3, Rank Math SEO PRO 3.0.126, UpdraftPlus 2.26.16.26, PDF Invoices & Packing Slips Professional 2.29.0, Wordfence 9.2.0, WP Mail SMTP Pro 4.10.4, WP Rocket 3.24.3.

### Free (WP.org, 10)

Elementor 4.4.3, Rank Math 1.0.284, PDF Invoices 6.0.1, WooCommerce 11.3.1, WooCommerce PayPal Payments 4.2.3, Hello Elementor 3.5.2, Connect Polylang for Elementor 2.6.0, Complianz 7.5.9, Converter for Media 6.7.5, Query Monitor 4.1.2.

Todos los ZIPs pasaron verificación de integridad. Ver hashes en [`anexos/plugins-descargados.md`](anexos/plugins-descargados.md).

**No instalar Polylang free**: Polylang Pro incluye el core y desactiva el free.

---

## Qué falta en el respaldo

| Falta | Impacto | Mitigación |
|---|---|---|
| `.docker/mariadb` (datos del volumen) | No se puede arrancar la BD sin importar el dump | Importar `db/dumps/...` |
| `.docker/logs` | Solo logs | Se recrean |
| `.env` de producción real | El local tiene credenciales de desarrollo | Sustituir en local |
| `wp-salts.php` de producción | El local tiene salts de desarrollo | Regenerar en B/producción |
| Medios posteriores a 2017 | No hay uploads 2019–2026 | La BD solo referencia 29 adjuntos, todos de 2017 |

---

## Verificaciones de fidelidad

- `public/app/wp-includes/version.php` → `$wp_version = '5.2.1'`.
- CSS del tema local y producción: mismo SHA-256 `1948db62…57df` (2,260,247 bytes).
- `main.js` local y producción: 1,598,504 bytes.
- Assets de WooCommerce en vivo: 3.6.4, igual que el plugin local.
- El dump contiene pedidos hasta 2026-11-14 y logs de WooCommerce de 2026-12-06.

---

## Docker sin bind mounts

A se ejecutará con imágenes construidas desde el código legacy, no con un montaje del host:

- `php-fpm` (amd64/Rosetta por PHP 7.2) con el código en `/var/www/html`.
- `nginx` con `public/` en `/var/www/html/public`.
- MariaDB con volumen nombrado.
- Importación del dump desde el host vía `stdin` (sin bind mount).

Ver [`11-docker-sin-bind-mounts.md`](11-docker-sin-bind-mounts.md).

---

## Limitaciones

- No se importó el dump todavía (Docker no estaba corriendo y no hay cliente MySQL local).
- No se compararon byte a byte los PHP de producción; se validó con assets públicos y versiones.
- La BD viva no se consultó directamente; se asume que el dump es de producción por fechas y datos.
