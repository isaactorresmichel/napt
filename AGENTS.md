# AGENTS.md — Reglas del workspace NAPT

Este archivo define cómo deben trabajar los agentes de IA y los desarrolladores dentro de `napt-workspace`.

## Orquestación

El agente primario es **`orchestrator`**. No analiza, no evalúa, no implementa ni ejecuta comandos: solo despacha hilos a:

- **`architect`** (`opencode-go/deepseek-v4.1-flash#high`): análisis, diseño, especificación y revisión. No edita.
- **`developer`** (`opencode-go/deepseek-v4.1-flash#high`): implementación, comandos, pruebas y evidencia. No decide arquitectura.

Configuración: `.opencode/opencode.jsonc` (`default_agent: orchestrator`) y `.opencode/agents/*.md`. Protocolo en `docs/14-orquestacion.md`.

Los subagentes siguen las reglas de este archivo. El orquestador no debe hacer trabajo directo.

**Invocación directa:** `architect` y `developer` (`mode: all`) también pueden seleccionarse directamente desde el selector de agentes, sin pasar por el orquestador. Conservan sus límites (architect no edita; developer no decide arquitectura) y la confirmación obligatoria antes de cambios.

**Perfil `build` (excepción):** el perfil `build` puede implementar cambios directamente, sin despachar hilos de `developer`. Queda sujeto a todas las reglas no negociables de este archivo (A inmutable, sin push/deploy/DNS, sin secretos/PII/dumps, sin bind mounts de código, 1:1 visual) y a la confirmación obligatoria antes de cambios. `architect` y `qa-reviewer` conservan su función de análisis y revisión cuando se requiera decisión o validación. `developer` sigue disponible como alternativa para trabajo delegado.

**Confirmación obligatoria antes de cambios:** el orquestador no ejecuta ni despacha cambios por una mención, idea o instrucción ambigua. Antes de cualquier hilo que modifique archivos, configuración, BD, contenedores, URLs o contenido, presenta el alcance y pregunta explícitamente al usuario: "¿Confirmas que proceda con este cambio?". Espera una confirmación explícita (sí/confirmo/procede); no vale una aprobación previa de otro tema. Los hilos de solo lectura/análisis/QA no requieren confirmación, pero si derivan en cambios, se detienen y piden confirmación. Si el usuario dice "hazlo" sin haber visto el alcance, primero se presenta el alcance y se pide confirmación.

**Consultas:** si `developer` o `qa-reviewer` tienen una duda de arquitectura, alcance, permisos, datos o seguridad, la reportan al orquestador; el orquestador la envía al `architect` y devuelve la decisión. No se decide por cuenta propia.

**Reporte de progreso por etapas:** al iniciar una tarea, el `developer` **y el `qa-reviewer`** presentan un plan con etapas, peso/`%` estimado y estado. Al cerrar cada etapa o la tarea, reportan etapa cerrada, estado, `%` completado de la tarea asignada, tareas completadas, tareas pendientes, bloqueos y siguiente paso. No se reporta `%` global del proyecto: el orquestador consolida los reportes de los hilos y actualiza el avance al usuario al cerrar cada etapa, sin inventar porcentajes. Si un paso lleva más de 3 minutos sin avance o está bloqueado, se reporta de inmediato.

## Concisión de salida

- Empieza directamente con el resultado; no añadas preámbulos ni repitas el encargo.
- No reproduzcas archivos completos: cita solo las rutas y líneas necesarias.
- Usa encabezados, listas o tablas compactas según el tipo de entrega.
- Si incluyes resumen ejecutivo, limítalo a 3 líneas.
- Prioriza decisiones, hallazgos, bloqueos y próximos pasos; no expliques lo obvio.
- No narres el proceso paso a paso.
- Incluye solo evidencia imprescindible: comando + resultado clave; para QA/visual, URL, selector o referencia de captura.
- Respeta los límites de longitud definidos en el perfil; no omitas requisitos, fallos ni hallazgos por cumplirlos.
- Excede los límites solo por evidencia de fallos, bloqueos o checklist de paridad necesario; explica brevemente el motivo y no pegues logs completos.

---

## Lectura mínima

Contexto mínimo para toda tarea (3 pasos):

1. `AGENTS.md` y el task file asignado en `tasks/`.
2. `README.md` §"Decisiones cerradas" y §"Índice de documentación" (sustituye a `docs/00`).
3. Solo si vas a ejecutar comandos: `scripts/README.md`.

Obligatorio según tipo de tarea (lee únicamente lo que aplique):

- Tema, SCSS, header/footer, 1:1 → `docs/12-paridad-visual-1a1.md` (+ `docs/05`, `docs/09` si hay URLs).
- Docker, compose, rebuild → `docs/11-docker-sin-bind-mounts.md` (+ `docs/07` de A; runbook B archivado en `archived/docs/08-entorno-b-next.md`).
- BD, dump, migración de datos → `docs/03-base-de-datos.md`.
- Seguridad, staging, despliegue → `docs/04-seguridad-hallazgos.md`, `docs/anexos/secretos-y-rotacion.md`, `docs/10-staging-y-despliegue.md`.
- Plugins, versiones, actualizaciones → `docs/anexos/plugins-descargados.md`, `docs/13-actualizaciones-mensuales.md`.
- Orquestación y hilos → `docs/14-orquestacion.md`.

**Se puede saltar por defecto:** `docs/00`, `docs/01`, `docs/02`, `docs/16`, `docs/adr/*`, `docs/anexos/esquema-bd.md`, `docs/anexos/matriz-plugins.md`, `docs/qa/*`, `tasks/done/**`, `tasks/deferred/**` y `archived/**` (no versionado; incluye `docs/06` y `docs/15` históricos).

**Tareas diferidas (`tasks/deferred/**`):** no se revisan ni se releen salvo que el usuario las priorice explícitamente. Agrupan tareas no prioritarias o bloqueadas por dependencias externas.

**Tareas archivadas:** `tasks/done/**` no se revisa ni se relee. Solo se consulta al cerrar una tarea relacionada o en una auditoría explícita; no se reabre sin decisión del usuario.

**Excepción:** lee el resto si cambia el alcance, hay decisión de arquitectura, seguridad, migración de datos, paridad 1:1 o despliegue, o el task file lo pide. Si dudas, pregunta al orquestador antes de leer todo.

## Contexto

- **Sitio:** nutritionandpersonaltraining.com
- **Objetivo:** migrar un WordPress heredado (2019) al **Plan C** (Bedrock + GeneratePress free + tema hijo + Gutenberg), con diseño **1:1** y contenido EN/ES.
- **Workspace:** `napt-workspace/`
  - `napt-legacy/` (**A**): respaldo heredado congelado. **Solo lectura.**
  - `napt-progressive/` (**C**): proyecto principal y activo (Plan C). **Fuente de verdad.** Seguimiento en `docs/19-plan-c.html`.
  - `archived/napt-next/` (**B**): archivado el 2026-12-16 (`docs/adr/009-archivo-b.md`). Ignorado por git. **No se edita ni se reactiva sin decisión explícita.**
  - `plugins/`: ZIPs premium/free. **Ignorado por git.**
  - `docs/`, `tasks/`, `scripts/`: documentación, tareas y utilidades.

## Stack aprobado

### Plan C (vigente)

- Ver `docs/19-plan-c.html`: Bedrock + GeneratePress free + tema hijo + Gutenberg sobre VPS de 2 GB multitenant; PHP 8.4 + MariaDB 11.4 LTS; sin bind mounts; plugins GPL Club.
- Criterios 1:1 vigentes (A↔C): `docs/12-paridad-visual-1a1.md`. `docs/qa/**` y `tasks/done/**` se mantienen históricos.

### B — histórico (archivado 2026-12-16)

- Bedrock + WordPress última estable.
- PHP 8.4 + MariaDB 11.4 LTS.
- Elementor **Pro** (no Free).
- Hello Elementor + tema hijo `hello-elementor-napt`.
- **LayerSlider 9.0.2** (se conserva).
- **Elementor Pro Form** para formularios.
- WooCommerce + WooCommerce PayPal Payments.
- Polylang **Pro** + Polylang for WooCommerce (no instalar Polylang free).
- Rank Math SEO Pro.
- WP Mail SMTP Pro (Resend probable).
- Wordfence (premium si hay license key).
- Complianz free.
- WP Rocket.
- UpdraftPlus.
- PDF Invoices & Packing Slips Professional (si aplica).

## Reglas no negociables

1. **A es inmutable.** No actualizar plugins, no editar contenido, no cambiar configuración, no importar datos nuevos. Solo se consulta para referencia/exportación.
2. **C es donde se construye.** Todo cambio de código, tema, plugins y contenido del sitio nuevo va en C. B (`archived/napt-next`) está archivado y no se modifica sin decisión explícita.
3. **Sin bind mounts del código.** El código se hornea en imágenes Docker. Solo BD/uploads usan volúmenes nombrados. Cambios de código = rebuild.
4. **1:1 visual.** No rediseñar. Reutilizar SCSS, markup, imágenes, colores y tipografías del tema legacy. Cualquier desviación se documenta en `docs/12-paridad-visual-1a1.md`.
5. **Header/footer/global en tema hijo**, no en Elementor Theme Builder. Elementor Pro se usa para contenido de páginas y formularios.
6. **No instalar Polylang free** junto a Polylang Pro (Pro incluye el core).
7. **No instalar Fluent Forms**; usamos Elementor Pro Form.
8. **Nunca commitear:**
   - `plugins/`, ZIPs, license keys.
   - Dumps `.sql`, `.env`, `wp-salts.php`, credenciales o tokens.
   - PII de clientes.
   - Copias de `public/dev/password_reset.php` o `info.php`.
   - `archived/` (ignorado por git).
9. **Nunca ejecutar** `git push`, deploy, migración de producción ni cambios DNS sin autorización.
10. **No copiar el dump legacy** a C/staging/producción sin sanitizar y rotar credenciales.
11. **Actualizaciones mensuales**, primero en staging, con backup y rollback.
12. **Wordfence Premium** requiere license key; sin key funciona como free. No asumir features premium.

## Flujo de trabajo

1. Leer `README.md`, `docs/` y la tarea en `tasks/`.
2. Verificar git y no mezclar cambios de A y C.
3. Implementar en C (o scripts/docs) con cambios pequeños y verificables.
4. Rebuild de imágenes si cambió código.
5. Ejecutar smoke test y, si aplica, comparación visual 1:1.
6. Actualizar tarea, docs y changelog de versiones.
7. Commit con evidencia: qué se cambió, cómo se probó y qué queda pendiente.

## Convenciones

- **Commits:** `tipo(scope): descripción` — `feat`, `fix`, `docs`, `chore`, `refactor`, `test`.
- **Ramas:** `main` estable, `develop` integración, `feat/*`, `fix/*`.
- **Idioma:** docs y comunicación en español; código/slugs en inglés.
- **PHP:** PSR-12 + WordPress Coding Standards para código WP.
- **Composer:** versiones fijadas en `composer.lock`; no actualizar sin tarea y prueba.
- **Docker:** imágenes con versión fija (no `latest`), healthchecks y volúmenes nombrados.
- **Plugins:** versiones fijadas en `docs/anexos/plugins-descargados.md`; actualización mensual.
- **Reportes en HTML:** los reportes de QA/verificación y los entregables de análisis se generan en HTML autocontenido (CSS inline, sin recursos externos, tema dark coherente con los documentos del proyecto); no se crean reportes nuevos en `.md`. Al tocar un reporte `.md` existente, convertirlo a HTML y retirar el `.md`.

## Comandos canónicos

### A — legacy (cuando el compose esté validado)

```bash
cd napt-legacy
docker compose -f .docker/docker-compose.local.yml build
docker compose -f .docker/docker-compose.local.yml up -d
```

### C — progressive (proyecto principal)

```bash
./scripts/env-progressive.sh up --build
./scripts/env-progressive.sh status
```

### B — next (archivado 2026-12-16)

Código en `archived/napt-next/` (ignorado por git); volúmenes e imágenes retirados. Backup y prueba de restauración en `$HOME/Desktop/napt-archive/backups/napt-next/20261216-113954/`. No se rearma sin decisión explícita.

### Rebuild tras cambio de código

```bash
docker compose build && docker compose up -d
```

### Scripts del workspace

```bash
./scripts/db-import.sh legacy db/dumps/wordpress.napt-2026-12-08.sql
./scripts/db-export.sh legacy
./scripts/smoke-test.sh http://napt-legacy.localhost:8080
```

## Definición de “done”

- Cambio implementado y versionado.
- Imágenes rebuild y smoke test pasan.
- Si es página/diseño: comparación visual 1:1 en 1440/1024/768/390; desviaciones documentadas.
- Documentación/tarea actualizada.
- Sin secretos, ZIPs, dumps ni PII en git.
- Riesgos/pendientes documentados.

## Seguridad

- Producción legacy tiene backdoor (`/dev/password_reset.php`) y `phpinfo()` expuestos. A solo localhost.
- Antes de staging/producción:
  1. Rotar PayPal.
  2. Regenerar salts.
  3. Sanitizar BD.
  4. Eliminar scripts heredados.
  5. HTTPS, backups y monitoreo.
- Ver `docs/04-seguridad-hallazgos.md` y `docs/anexos/secretos-y-rotacion.md`.

## Contacto

- **Cliente:** Carla Rodríguez Dimitrescu — nutritionandpersonaltraining.com
- **Desarrollo original:** Isaac Torres Michel — crayon.com.mx
