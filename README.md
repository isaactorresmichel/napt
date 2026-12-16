# NAPT Workspace — Migración de nutritionandpersonaltraining.com

Workspace de migración del sitio **Nutrition & Personal Training** desde un WordPress heredado (2019) hacia una instancia moderna. La ruta B (Bedrock + Elementor Pro + tema hijo) está **archivada**; el proyecto principal y foco activo es el **Plan C** (Bedrock + GeneratePress free + tema hijo + Gutenberg).

> **Estado (2026-12-16):** legacy congelado en A y A levantado en local (93 tablas,
> baseline 92/92). **B fue archivado el 2026-12-16** tras respaldo verificado y
> prueba de restauración: contenedores, volúmenes e imágenes retirados; código en
> `archived/napt-next/` (ignorado por git) y backup fuera del repo en
> `$HOME/Desktop/napt-archive/backups/napt-next/20261216-113954/`. Decisión en
> [`docs/adr/009-archivo-b.md`](docs/adr/009-archivo-b.md).
> **C es el proyecto principal:** GeneratePress free + tema hijo + Gutenberg sobre
> VPS de 2 GB multitenant. Seguimiento único en
> [`docs/19-plan-c.html`](docs/19-plan-c.html); tareas abiertas en
> [`tasks/`](tasks/README.md). `docs/12-paridad-visual-1a1.md` sigue vigente para
> los criterios 1:1 (A↔C); `docs/qa/**` y `tasks/done/**` se mantienen históricos.
>
> **Restricción de desarrollo:** sin bind mounts del código. El código se hornea en imágenes Docker; solo la BD y los uploads usan volúmenes nombrados. Ver [`docs/11-docker-sin-bind-mounts.md`](docs/11-docker-sin-bind-mounts.md).

---

## Estructura

```text
napt-workspace/
├── README.md
├── AGENTS.md
├── .gitignore
├── docs/
├── tasks/
├── scripts/
├── plugins/                  # ZIPs premium y free (IGNORADO por git)
│   ├── *.zip                 # 10 premium de GPL Club
│   └── free/*.zip            # 10 free de WordPress.org
├── napt-legacy/              # A: respaldo heredado congelado (repo git propio)
├── archived/                 # Archivo local, IGNORADO por git (docs/scripts/skills y B)
│   └── napt-next/            # B: archivado 2026-12-16 (repo git propio)
└── napt-progressive/         # C: proyecto principal (Bedrock + GeneratePress free + tema hijo)
```

| Directorio | Rol | Estado |
|---|---|---|
| `napt-legacy` (**A**) | Respaldo heredado: código 2019, dump 2026, uploads, Docker local. Solo lectura. | ✅ Congelado |
| `archived/napt-next` (**B**) | Nuevo WordPress Bedrock + Elementor Pro + tema hijo. Archivado fuera de git. | 🗄️ Archivado (2026-12-16) |
| `napt-progressive` (**C**) | Plan C: Bedrock + GeneratePress free + tema hijo + Gutenberg, para VPS de 2 GB. | 🚧 Proyecto principal / activo |

---

## Decisiones cerradas

| Tema | Decisión |
|---|---|
| Base | Bedrock + WordPress última estable |
| PHP / BD | PHP 8.4 + MariaDB 11.4 LTS |
| Page builder | **Elementor Pro 4.4.2** |
| Tema | **Hello Elementor + tema hijo `hello-elementor-napt`** |
| Header/footer/global | **Tema hijo**, no Theme Builder |
| Sliders | **LayerSlider 9.0.2** (se conserva) |
| Formularios | **Elementor Pro Form**, labels ES corregidos |
| E-commerce | WooCommerce + WooCommerce PayPal Payments |
| Productos | **33 productos**, mismos precios, USD, GST 5%, Canadá (AB) |
| Pedidos | **Archivados** en A; no se migran |
| Clientes | **Archivados**; B solo crea cuentas de staff |
| Idiomas | **Polylang Pro 3.9.2 + Polylang for WooCommerce 2.3** |
| SEO | Rank Math SEO Pro |
| SMTP | WP Mail SMTP Pro; **Resend** probable |
| Seguridad | Wordfence (premium si hay license key) |
| Consentimiento | **Complianz free** |
| Caché | WP Rocket |
| Backups | UpdraftPlus |
| Facturas | PDF Invoices & Packing Slips Professional (si aplica) |
| Diseño | **1:1 visual**; desviaciones documentadas |
| Actualizaciones | **Mensuales**, vía GPL Club, en staging primero |
| Docker | **Sin bind mounts**; código en imágenes, volúmenes solo para datos |

---

## Datos clave del legacy

- **WordPress 5.2.1** (EOL 2019), **PHP 7.2.34** (EOL 2020), MariaDB 10.4.18.
- **93 tablas**, dump del **2026-12-08**.
- **21 páginas** EN/ES, **2 posts**, **9 videos**, **33 productos**, **72 pedidos** históricos (~$5,136 USD).
- **29 adjuntos**, todos presentes; uploads solo de 2017.
- **Polylang** EN/ES con slugs traducidos.
- **Sin WPBakery**: el contenido es HTML de Gutenberg + LayerSlider/MasterSlider. La migración a Elementor es reconstrucción asistida.
- **Seguridad crítica:** backdoor `/dev/password_reset.php` y `phpinfo()` expuestos en producción.

Detalle en [`docs/00-resumen-ejecutivo.md`](docs/00-resumen-ejecutivo.md) y [`docs/04-seguridad-hallazgos.md`](docs/04-seguridad-hallazgos.md).

---

## Entornos locales

| Entorno | Web | Adminer | MariaDB | Mailpit | Host local |
|---|---:|---:|---:|---:|---|
| A legacy | `8080` | `8081` | `3307` | — | `napt-legacy.localhost` |
| B next (archivado) | — | — | — | — | — |
| C progressive | `8100` | `8101` | `3309` | `8026`/`1026` | `napt-progressive.localhost` |

B fue **archivado el 2026-12-16** (ADR-009): contenedores, volúmenes
`napt-next_napt_next_db` / `napt-next_napt_next_uploads` e imágenes retirados tras
backup verificado y prueba de restauración. El código queda en `archived/napt-next/`
(ignorado por git); no se rearma salvo decisión explícita.

Sin montajes del código:

- A: código legacy copiado a las imágenes `php-fpm` y `nginx`.
- C: código Bedrock copiado a las imágenes; GeneratePress free y plugins vía Composer/WPackagist en build.
- B (histórico, archivado): código Bedrock copiado a las imágenes; `vendor` y `web/wp` se generan en build.
- Volúmenes nombrados solo para `mariadb` y, en C, `uploads`.
- Cambios de código requieren rebuild: `docker compose build && docker compose up -d`.

Arranque con los scripts del workspace (no tocan el código de A):

```bash
./scripts/env-a-up.sh             # A: build + up + verificación HTTP
./scripts/env-progressive.sh up   # C: up sin build + verificación HTTP
./scripts/env-progressive.sh status|smoke|down
```

Flags (`--no-build`, `--rebuild`, `--down`, `--url`, `--help`) y variables en
[`scripts/README.md`](scripts/README.md). El Plan C usa subcomandos
(`up [--build]`, `down`, `status`, `smoke`, `url`, `help`): `up` no construye
salvo `--build` y `down` nunca usa `-v`. Skills de OpenCode activas: `napt-env-a`,
`napt-env-progressive` y `napt-plan-c` (`napt-env-b` archivada en
`archived/skills/`; `env-b-up.sh` en `archived/scripts/`).

Runbooks:

- [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md)
- [`docs/11-docker-sin-bind-mounts.md`](docs/11-docker-sin-bind-mounts.md)
- B (histórico): `archived/docs/08-entorno-b-next.md` (fuera de git)

---

## Plugins

Los 10 premium del club y los 10 gratuitos de WP.org están en `plugins/` (ignorado por git). Manifiesto con versiones y hashes:

- [`docs/anexos/plugins-descargados.md`](docs/anexos/plugins-descargados.md)
- [`docs/anexos/matriz-plugins.md`](docs/anexos/matriz-plugins.md)

> `plugins/` **no se versiona**. No commitear ZIPs ni license keys.

---

## Índice de documentación

| Documento | Contenido |
|---|---|
| [`docs/00-resumen-ejecutivo.md`](docs/00-resumen-ejecutivo.md) | Hallazgos y decisiones |
| [`docs/01-inventario-legacy.md`](docs/01-inventario-legacy.md) | Qué contiene A y qué se movió |
| [`docs/02-arquitectura-legacy.md`](docs/02-arquitectura-legacy.md) | Arquitectura Bedrock-like y Docker legacy |
| [`docs/03-base-de-datos.md`](docs/03-base-de-datos.md) | Modelo de datos y conteos |
| [`docs/04-seguridad-hallazgos.md`](docs/04-seguridad-hallazgos.md) | Auditoría y acciones |
| [`docs/05-contenido-y-multimedia.md`](docs/05-contenido-y-multimedia.md) | Inventario editorial |
| [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md) | Runbook A |
| [`docs/09-mapa-urls-y-redirects.md`](docs/09-mapa-urls-y-redirects.md) | URLs EN/ES y redirects |
| [`docs/10-staging-y-despliegue.md`](docs/10-staging-y-despliegue.md) | Staging y deploy |
| [`docs/11-docker-sin-bind-mounts.md`](docs/11-docker-sin-bind-mounts.md) | Arquitectura Docker |
| [`docs/12-paridad-visual-1a1.md`](docs/12-paridad-visual-1a1.md) | Criterios 1:1 vigentes (A↔C); referencias a B históricas |
| [`docs/13-actualizaciones-mensuales.md`](docs/13-actualizaciones-mensuales.md) | Mantenimiento mensual |
| [`docs/14-orquestacion.md`](docs/14-orquestacion.md) | Perfiles y protocolo de orquestación |
| [`docs/16-propuesta-terms.md`](docs/16-propuesta-terms.md) | Borrador de Términos y Condiciones (datos redactados) |
| [`docs/19-plan-c.html`](docs/19-plan-c.html) | Plan C — seguimiento y documentación única |
| [`docs/anexos/esquema-bd.md`](docs/anexos/esquema-bd.md) | 93 tablas y filas |
| [`docs/anexos/matriz-plugins.md`](docs/anexos/matriz-plugins.md) | Plugins y decisiones |
| [`docs/anexos/plugins-descargados.md`](docs/anexos/plugins-descargados.md) | Versiones y hashes |
| [`docs/anexos/secretos-y-rotacion.md`](docs/anexos/secretos-y-rotacion.md) | Secretos y rotación |

ADR en [`docs/adr/`](docs/adr/). Docs, scripts y skill de B (`06`, `08`, `15`,
`env-b-up.sh`, `visual-qa-woo.mjs`, `wp-migrate-woo-catalog.php`, `napt-env-b`)
quedan archivados en `archived/` (fuera de git); ver
[`docs/adr/009-archivo-b.md`](docs/adr/009-archivo-b.md).

---

## Tareas

No hay tareas abiertas. T-011 (tienda: 34 productos, plantillas Woo y QA 1:1) se
cerró el 2026-12-12 y está en [`tasks/done/`](tasks/done/README.md). Cada task
file es la fuente única de estado, prioridad, dependencias y evidencia (ver
[`tasks/README.md`](tasks/README.md)).

Las tareas **diferidas** (no prioritarias o bloqueadas por dependencias externas)
están en [`tasks/deferred/`](tasks/deferred/README.md): T-019 (PayPal sandbox) y
T-020 (texto legal de Terms). No se retoman sin decisión del usuario.

Las tareas cerradas están en [`tasks/done/`](tasks/done/README.md).

---

## Reglas rápidas

1. **A no se edita.** Es la referencia histórica.
2. **C (`napt-progressive`) es el proyecto principal** y fuente de verdad. B está archivado en `archived/napt-next/` (fuera de git).
3. **Nunca** commitear `plugins/`, dumps, `.env`, salts, license keys, PII ni `archived/`.
4. **Nunca** desplegar `public/dev/password_reset.php` ni `info.php`.
5. **Sin bind mounts** del código; rebuild de imágenes para cambios.
6. **1:1 visual**: baseline y comparación en 1440/1024/768/390; desviaciones documentadas (`docs/12` vigente para A↔C).
7. Actualizaciones mensuales en staging, con backup y rollback.

Ver [`AGENTS.md`](AGENTS.md).
