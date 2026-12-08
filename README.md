# NAPT Workspace — Migración de nutritionandpersonaltraining.com

Workspace de migración del sitio **Nutrition & Personal Training** desde un WordPress heredado (2019) hacia una instancia moderna con **Bedrock + Elementor Free**.

> **Estado actual:** Fase 0 completada. El legacy está congelado en `napt-legacy/` y la documentación de auditoría está generada. El entorno B aún no se crea: depende de las decisiones de plugins.

---

## Estructura

```text
napt-workspace/
├── README.md                 # Este archivo
├── AGENTS.md                 # Reglas para agentes de IA y desarrolladores
├── docs/                     # Auditoría, arquitectura, migración y runbooks
├── tasks/                    # Backlog y tareas con criterios de aceptación
├── scripts/                  # Utilidades de BD y smoke tests
├── napt-legacy/              # A: respaldo heredado congelado (repo git propio)
└── napt-next/                # B: nuevo sitio (pendiente, repo git propio)
```

| Directorio | Rol | Estado |
|---|---|---|
| `napt-legacy` (**A**) | Respaldo completo del sitio actual: código 2019, dump 2026, uploads, Docker legacy. Solo lectura. | ✅ Congelado |
| `napt-next` (**B**) | Nuevo WordPress Bedrock con Elementor Free, PHP actual, contenido limpio. | ⏳ Pendiente |

---

## Datos clave del legacy

- **WordPress:** 5.2.1 (EOL 2019)
- **PHP de producción:** 7.2.34 (EOL 2020)
- **Base de datos:** MariaDB 10.4.18 · 93 tablas · dump del **2026-12-08**
- **Contenido:** 21 páginas EN/ES, 2 posts, 9 videos, 33 productos, 72 pedidos (~$5,136 USD históricos)
- **Multimedia:** 29 adjuntos, 299 archivos, solo medios de 2017
- **Idiomas:** Polylang EN (default) / ES
- **Page builder:** **no hay WPBakery** en la BD; el contenido es HTML de Gutenberg + LayerSlider/MasterSlider. La migración a Elementor será reconstrucción asistida.

El detalle completo está en [`docs/01-inventario-legacy.md`](docs/01-inventario-legacy.md) y [`docs/03-base-de-datos.md`](docs/03-base-de-datos.md).

---

## Advertencia de seguridad

El dump y el código legacy contienen:

- Credenciales **live de PayPal** en `wp_options`.
- Hashes de contraseñas de usuarios.
- Datos personales de clientes (emails, direcciones, pedidos).
- Un script heredado `public/dev/password_reset.php` que en producción permite **resetear contraseñas sin autenticación**.

Nada de esto debe copiarse a git, a B, a staging o a producción sin sanitizar y rotar. Ver [`docs/04-seguridad-hallazgos.md`](docs/04-seguridad-hallazgos.md).

---

## Entornos locales propuestos

| Entorno | Directorio | Web | phpMyAdmin | MariaDB | Host local |
|---|---|---|---|---|---|
| A legacy | `napt-legacy/` | `8080` | `8081` | `3307` | `napt-legacy.localhost` |
| B next | `napt-next/` | `8090` | `8091` | `3308` | `napt-next.localhost` |

Los pasos completos están en:

- [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md)
- [`docs/08-entorno-b-next.md`](docs/08-entorno-b-next.md)

---

## Índice de documentación

| Documento | Contenido |
|---|---|
| [`docs/00-resumen-ejecutivo.md`](docs/00-resumen-ejecutivo.md) | Hallazgos y decisiones clave |
| [`docs/01-inventario-legacy.md`](docs/01-inventario-legacy.md) | Qué contiene el respaldo y qué se movió |
| [`docs/02-arquitectura-legacy.md`](docs/02-arquitectura-legacy.md) | Arquitectura Bedrock-like y Docker legacy |
| [`docs/03-base-de-datos.md`](docs/03-base-de-datos.md) | Modelo de datos, conteos y tablas huérfanas |
| [`docs/04-seguridad-hallazgos.md`](docs/04-seguridad-hallazgos.md) | Auditoría de seguridad y acciones |
| [`docs/05-contenido-y-multimedia.md`](docs/05-contenido-y-multimedia.md) | Inventario editorial y medios |
| [`docs/06-plan-migracion-elementor.md`](docs/06-plan-migracion-elementor.md) | Estrategia de migración a Elementor |
| [`docs/07-entorno-a-legacy.md`](docs/07-entorno-a-legacy.md) | Runbook del entorno A |
| [`docs/08-entorno-b-next.md`](docs/08-entorno-b-next.md) | Runbook del entorno B |
| [`docs/09-mapa-urls-y-redirects.md`](docs/09-mapa-urls-y-redirects.md) | URLs EN/ES y redirects |
| [`docs/10-staging-y-despliegue.md`](docs/10-staging-y-despliegue.md) | Bosquejo de staging y deploy |
| [`docs/anexos/esquema-bd.md`](docs/anexos/esquema-bd.md) | Todas las tablas y filas |
| [`docs/anexos/matriz-plugins.md`](docs/anexos/matriz-plugins.md) | Plugins, versiones y decisión propuesta |
| [`docs/anexos/secretos-y-rotacion.md`](docs/anexos/secretos-y-rotacion.md) | Dónde viven los secretos y qué rotar |

Los ADR están en [`docs/adr/`](docs/adr/).

---

## Tareas

El backlog vive en [`tasks/backlog.md`](tasks/backlog.md). Tareas iniciales:

| ID | Tarea | Estado |
|---|---|---|
| T-001 | Crear workspace y mover legacy a A | ✅ Hecha |
| T-002 | Congelar A, ordenar dump y documentar | ✅ Hecha |
| T-003 | Scaffolding: README, AGENTS, docs, tasks | ✅ Hecha |
| T-004 | Entorno local A + importación del dump | ⏳ Pendiente |
| T-005 | Decisiones de plugins para B | ⏸ Bloqueada por el cliente |
| T-006 | Scaffolding Bedrock + Docker de B | ⏸ Bloqueada por T-005 |
| T-007 | Instalación de WordPress + Elementor en B | ⏸ Bloqueada por T-006 |
| T-008 | Página piloto Elementor EN/ES | ⏸ Pendiente |

---

## Reglas rápidas

1. **A no se edita.** Es la referencia histórica.
2. **B es la fuente de verdad** del sitio nuevo.
3. **Nunca** commitear dumps, `.env`, salts, credenciales ni PII.
4. **Nunca** desplegar `public/dev/password_reset.php` ni `info.php`.
5. Antes de cualquier staging: sanitizar BD y rotar PayPal/salts.

Ver [`AGENTS.md`](AGENTS.md) para el detalle.
