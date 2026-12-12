# NAPT Workspace — Migración de nutritionandpersonaltraining.com

Workspace de migración del sitio **Nutrition & Personal Training** desde un WordPress heredado (2019) hacia una instancia moderna con **Bedrock + Elementor Pro + tema hijo**.

> **Estado (2026-12-11):** legacy congelado en A y A levantado en local (93 tablas,
> baseline 92/92); B instalado con WordPress 7.1.5, Elementor Pro, Polylang EN/ES y
> la Home piloto construida (residuales en fase de ajustes). Tareas abiertas en
> [`tasks/backlog.md`](tasks/backlog.md).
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
└── napt-next/                # B: sitio nuevo Bedrock
```

| Directorio | Rol | Estado |
|---|---|---|
| `napt-legacy` (**A**) | Respaldo heredado: código 2019, dump 2026, uploads, Docker local. Solo lectura. | ✅ Congelado |
| `napt-next` (**B**) | Nuevo WordPress Bedrock + Elementor Pro + tema hijo. | 🚧 Instalado y en migración |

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

| Entorno | Web | Adminer | MariaDB | Host local |
|---|---:|---:|---:|---|
| A legacy | `8080` | `8081` | `3307` | `napt-legacy.localhost` |
| B next | `8090` | `8091` | `3308` | `napt-next.localhost` |

Sin montajes del código:

- A: código legacy copiado a las imágenes `php-fpm` y `nginx`.
- B: código Bedrock copiado a las imágenes; `vendor` y `web/wp` se generan en build.
- Volúmenes nombrados solo para `mariadb` y (en B) `uploads`.
- Cambios de código requieren rebuild: `docker compose build && docker compose up -d`.

Arranque con los scripts del workspace (no tocan el código de A):

```bash
./scripts/env-a-up.sh   # A: build + up + verificación HTTP
./scripts/env-b-up.sh   # B: build + up + verificación HTTP
```

Flags (`--no-build`, `--rebuild`, `--down`, `--url`, `--help`) y variables en
[`scripts/README.md`](scripts/README.md). Skills de OpenCode: `napt-env-a` y
`napt-env-b`.

Runbooks:

- [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md)
- [`docs/08-entorno-b-next.md`](docs/08-entorno-b-next.md)
- [`docs/11-docker-sin-bind-mounts.md`](docs/11-docker-sin-bind-mounts.md)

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
| [`docs/06-plan-migracion-elementor.md`](docs/06-plan-migracion-elementor.md) | Migración a Elementor Pro |
| [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md) | Runbook A |
| [`docs/08-entorno-b-next.md`](docs/08-entorno-b-next.md) | Runbook B |
| [`docs/09-mapa-urls-y-redirects.md`](docs/09-mapa-urls-y-redirects.md) | URLs EN/ES y redirects |
| [`docs/10-staging-y-despliegue.md`](docs/10-staging-y-despliegue.md) | Staging y deploy |
| [`docs/11-docker-sin-bind-mounts.md`](docs/11-docker-sin-bind-mounts.md) | Arquitectura Docker |
| [`docs/12-paridad-visual-1a1.md`](docs/12-paridad-visual-1a1.md) | Baseline y pruebas 1:1 |
| [`docs/13-actualizaciones-mensuales.md`](docs/13-actualizaciones-mensuales.md) | Mantenimiento mensual |
| [`docs/14-orquestacion.md`](docs/14-orquestacion.md) | Perfiles y protocolo de orquestación |
| [`docs/15-ajustes-finales.md`](docs/15-ajustes-finales.md) | Residuales diferidos de la fase de ajustes |
| [`docs/16-propuesta-terms.md`](docs/16-propuesta-terms.md) | Borrador de Términos y Condiciones (datos redactados) |
| [`docs/anexos/esquema-bd.md`](docs/anexos/esquema-bd.md) | 93 tablas y filas |
| [`docs/anexos/matriz-plugins.md`](docs/anexos/matriz-plugins.md) | Plugins y decisiones |
| [`docs/anexos/plugins-descargados.md`](docs/anexos/plugins-descargados.md) | Versiones y hashes |
| [`docs/anexos/secretos-y-rotacion.md`](docs/anexos/secretos-y-rotacion.md) | Secretos y rotación |

ADR en [`docs/adr/`](docs/adr/).

---

## Tareas

Ver [`tasks/backlog.md`](tasks/backlog.md). Las tareas cerradas viven en
[`tasks/done/`](tasks/done/README.md).

| ID | Tarea | Estado |
|---|---|---|
| [T-001](tasks/done/001-workspace-y-mover-legacy.md) | Crear workspace y mover legacy a A | ✅ |
| [T-002](tasks/done/002-congelar-a-y-dump.md) | Congelar A, ordenar dump y documentar | ✅ |
| [T-003](tasks/done/003-scaffolding-y-docs.md) | Scaffolding: README, AGENTS, docs, tasks | ✅ |
| [T-004](tasks/done/004-entorno-a.md) | Entorno local A + importación del dump | ✅ |
| [T-005](tasks/done/005-decisiones-plugins.md) | Decisiones de plugins para B | ✅ |
| [T-006](tasks/done/006-entorno-b.md) | Scaffolding Bedrock + Docker de B | ✅ |
| [T-007](tasks/done/007-instalacion-b.md) | Instalación de WordPress + Elementor en B | ✅ |
| [T-008](tasks/done/008-pagina-piloto-elementor.md) | Página piloto Elementor EN/ES | ✅ (piloto; AJ-01/AJ-03 aceptadas, AJ-02/04/05 pendientes) |
| [T-009](tasks/done/009-baseline-visual.md) | Baseline visual 1:1 | ✅ (92/92) |
| T-010 | Migración ola 2: corporativas | ⏳ |
| T-011 | Migración ola 3: tienda 33 productos | ⏳ |
| T-012 | Redirects y SEO | ⏳ |
| [T-014](tasks/done/014-docker-sin-bind-mounts.md) | Docker sin bind mounts (A/B) | ✅ |
| [T-015](tasks/done/015-plugins-descargados.md) | Descargar y verificar plugins premium/free | ✅ |
| [T-016](tasks/done/016-documentacion-final.md) | Actualizar documentación con decisiones finales | ✅ |
| [T-017](tasks/done/017-composer-lock.md) | Extraer `composer.lock` de B y versionarlo | ✅ |
| [T-018](tasks/done/018-scripts-y-skills-entornos.md) | Scripts y skills de arranque de entornos A/B | ✅ |

---

## Reglas rápidas

1. **A no se edita.** Es la referencia histórica.
2. **B es la fuente de verdad** del sitio nuevo.
3. **Nunca** commitear `plugins/`, dumps, `.env`, salts, license keys ni PII.
4. **Nunca** desplegar `public/dev/password_reset.php` ni `info.php`.
5. **Sin bind mounts** del código; rebuild de imágenes para cambios.
6. **1:1 visual**: baseline y comparación en 1440/1024/768/390; desviaciones documentadas.
7. Actualizaciones mensuales en staging, con backup y rollback.

Ver [`AGENTS.md`](AGENTS.md).
