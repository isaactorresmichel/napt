# 14 — Orquestación de agentes

## Objetivo

Separar responsabilidades:

- **Orquestador**: recibe la petición, decide a quién despacharla y reporta. **No analiza, no evalúa, no implementa.**
- **Arquitecto**: analiza, diseña, especifica y revisa. **No implementa.**
- **Developer**: implementa, ejecuta comandos, corre pruebas y documenta evidencia. **No decide arquitectura.**

El orquestador solo puede solicitar **hilos de ejecución y análisis** a los otros perfiles: `architect`, `developer` y `qa-reviewer`.

---

## Perfiles

| Perfil | Archivo | Modo | Modelo | Rol |
|---|---|---|---|---|
| `orchestrator` | `.opencode/agents/orchestrator.md` | primary | `opencode-go/deepseek-v4.1-flash#high` | Despacha y reporta |
| `architect` | `.opencode/agents/architect.md` | all | `opencode-go/deepseek-v4.1-flash#high` | Analiza, diseña, revisa |
| `developer` | `.opencode/agents/developer.md` | all | `opencode-go/deepseek-v4.1-flash#high` | Implementa y ejecuta |
| `qa-reviewer` | `.opencode/agents/qa-reviewer.md` | subagent | `opencode-go/deepseek-v4.1-flash#high` | Compara A vs producción y reporta hallazgos |

> Todos los perfiles usan `opencode-go/deepseek-v4.1-flash` (DeepSeek V4.1 Flash 1017). Los variants (`#high`, `#max`) se pueden ajustar en el perfil o por hilo.

**Modos reales:** `orchestrator` es `primary`; `architect` y `developer` son `all`
(seleccionables directamente y también invocables como subagentes);
`qa-reviewer` es `subagent` (solo se invoca desde el orquestador).

Configuración del proyecto:

- `.opencode/opencode.jsonc` define `default_agent: "orchestrator"`.
- Sesiones nuevas usan el orquestador por defecto.
- En una sesión existente, selecciona el agente `orchestrator` para activar la orquestación.

### Invocación directa

`architect` y `developer` tienen `mode: all`, así que también pueden elegirse
**directamente** desde el selector de agentes, sin pasar por el orquestador.
Conservan sus límites (el arquitecto no edita; el developer no decide
arquitectura) y la confirmación obligatoria antes de cambios. Las dudas que
excedan su rol se siguen escalando al orquestador.

### Perfil `build` (excepción)

OpenCode incluye el perfil `build`, que puede implementar cambios directamente
sin despachar hilos de `developer`. Queda sujeto a **todas** las reglas no
negociables de [`AGENTS.md`](../AGENTS.md): A inmutable, sin push/deploy/DNS, sin
secretos/PII/dumps, sin bind mounts de código y 1:1 visual, además de la
confirmación obligatoria antes de cambios. `architect` y `qa-reviewer` mantienen
su función de análisis y revisión; `developer` sigue disponible para trabajo
delegado.

---

## Permisos

### Orquestador

- Deniega todo.
- Permite solo `subagent` para `architect`, `developer` y `qa-reviewer`.
- No edita, no ejecuta shell, no lee archivos, no analiza.

### Arquitecto

- Permite lectura, búsqueda y web.
- Deniega edición, shell y subagentes.
- Produce informes, planes, especificaciones y revisiones.

### Developer

- Permite edición, shell, lectura y búsqueda.
- Deniega subagentes.
- Deniega editar `napt-legacy/**`, `plugins/**`, `.env`, `*.sql`, `*.zip`.
- Excepción aprobada: puede editar `napt-legacy/.docker/**` (capa Docker local).
- Implementa en C (`napt-progressive`) y ejecuta pruebas; B (`archived/napt-next`) está archivado.

### QA reviewer

- Permite lectura, búsqueda, shell y web.
- Deniega edición y subagentes.
- Compara A (`http://napt-legacy.localhost:8080`) contra producción (`https://nutritionandpersonaltraining.com`).
- Solo GET a páginas públicas; no formularios, carrito, checkout, login ni admin.
- Normaliza dominio, versiones, nonces y tokens.
- Reporta hallazgos al orquestador para que el arquitecto decida.

---

## Protocolo de despacho

Cada hilo debe incluir:

1. Objetivo.
2. Tipo: análisis, diseño, implementación, revisión o verificación.
3. Contexto y rutas.
4. Alcance (qué sí / qué no).
5. Criterios de aceptación.
6. Salida esperada.
7. Restricciones del proyecto.
8. **Reporte de progreso por etapas**: el hilo debe iniciar con un plan de etapas (peso/`%` estimado y estado) y cerrar cada etapa con el formato de progreso definido abajo. Aplica a **todos los hilos**, incluido `qa-reviewer`.

### Reporte de progreso por etapas

- **Al iniciar:** plan con etapas, peso/`%` estimado y estado inicial. Obligatorio para los hilos de `developer` y de `qa-reviewer`.
- **Al cerrar cada etapa o la tarea:**

```text
Etapa cerrada: ...
Estado: completado | bloqueado | parcial
% de la tarea asignada: ...
Tareas completadas: ...
Tareas pendientes: ...
Bloqueos: ...
Siguiente paso: ...
```

- **No se reporta `%` global del proyecto:** el orquestador consolida los reportes de los hilos (`developer` y `qa-reviewer`).
- **No inventar porcentajes:** se usa lo que reportó el hilo.
- Si un paso lleva **más de 3 minutos sin avance** o está bloqueado, el `developer` o el `qa-reviewer` lo reportan de inmediato.
- Al cerrar una etapa, el orquestador **actualiza el reporte al usuario** con el estado consolidado, indicando el hilo de origen.

### Confirmación antes de despachar cambios

- El orquestador **no ejecuta ni despacha cambios** por una mención, idea o instrucción ambigua.
- Antes de cualquier hilo que modifique archivos, configuración, BD, contenedores, URLs o contenido, presenta el **alcance** y pregunta explícitamente: **"¿Confirmas que proceda con este cambio?"**.
- Debe esperar una **confirmación explícita** (sí / confirmo / procede). No vale una aprobación previa de otro tema.
- Los hilos de **solo lectura, análisis o QA** no requieren confirmación; si derivan en cambios, se detienen y piden confirmación.
- Si el usuario dice "hazlo" sin haber visto el alcance, primero se presenta el alcance y se pide confirmación.

### Secuencia recomendada

```text
Usuario
  → Orquestador
    → Architect (analiza/diseña)
    → Developer (implementa/verifica)
    → QA reviewer (compara A vs producción)
    → Architect (revisa hallazgos)
    → Orquestador (reporta)
```

### Cuándo usar cada perfil

| Petición | Perfil |
|---|---|
| “Analiza el estado de A” | `architect` |
| “Define el plan de migración de la Home” | `architect` |
| “Implementa T-004” | `developer` |
| “Levanta A e importa el dump” | `developer` |
| “Corre el smoke test” | `developer` |
| “Revisa si cumple 1:1” | `architect` |
| “Compara A vs producción” | `qa-reviewer` |
| “Busca diferencias de HTML/assets/SEO” | `qa-reviewer` |
| “Documenta la decisión” | `architect` (redacta) + `developer` (archivo) |

---

## Consultas y escalamiento

- `developer` y `qa-reviewer` **no deciden** arquitectura, alcance, permisos, datos o seguridad.
- Si tienen una duda, la reportan al orquestador con contexto y opciones.
- El orquestador la envía al `architect` y devuelve la decisión al hilo que preguntó.
- Si la duda bloquea el trabajo, el hilo se detiene en ese punto y espera.

## Reglas

1. El orquestador **no evalúa** la calidad; pide revisión al arquitecto.
2. El orquestador **no implementa**; pide ejecución al developer.
3. El arquitecto **no edita**; entrega especificación.
4. El developer **no cambia alcance ni arquitectura**; si el plan falla, reporta.
5. Un hilo = un objetivo verificable.
6. No lanzar dos hilos de developer que modifiquen los mismos archivos.
7. No autorizar push, deploy, DNS ni producción.
8. No compartir secretos, dumps, PII ni license keys.
9. A es inmutable; C es el proyecto principal y fuente de verdad (B archivado en `archived/napt-next/`, ver ADR-009).
10. Sin bind mounts; rebuild de imágenes para cambios de código.
11. 1:1 visual; desviaciones documentadas.
12. **Confirmación obligatoria:** el orquestador no despacha cambios sin presentar alcance y recibir confirmación explícita del usuario. Los hilos de solo lectura/análisis/QA no la requieren, pero se detienen si derivan en cambios.
13. **Reporte por etapas:** todo hilo de `developer` **y de `qa-reviewer`** inicia con plan de etapas (peso/`%` y estado) y cierra cada etapa con el formato de progreso. El `%` es de la tarea asignada, nunca global; el orquestador consolida y actualiza al usuario sin inventar cifras. Un paso con más de 3 minutos sin avance o bloqueado se reporta de inmediato.

---

## Cómo continuar un hilo

El `subagent` devuelve un `sessionID`. Para continuar la misma conversación con ese perfil, el orquestador pasa ese `sessionID` al volver a invocar `subagent`.

---

## Estado actual (2026-12-16)

- **A** levantado sin bind mounts: 93 tablas importadas y baseline visual
  aceptado (92/92, 2026-12-08) con el override local de force SSL.
- **B archivado (2026-12-16):** código en `archived/napt-next/` (ignorado por
  git); contenedores, volúmenes e imágenes retirados tras backup verificado y
  prueba de restauración (`docs/adr/009-archivo-b.md`). Residuales AJ quedan como
  referencia histórica en `archived/docs/15-ajustes-finales.md`.
- **C es el proyecto principal:** seguimiento en [`19-plan-c.html`](19-plan-c.html).
- **Arranque**: `./scripts/env-a-up.sh` y `./scripts/env-progressive.sh`, con
  skills `napt-env-a` y `napt-env-progressive` activas (`napt-env-b` archivada).
- **Despliegue**: fuera de alcance; el staging se documenta en
  [`10-staging-y-despliegue.md`](10-staging-y-despliegue.md) como referencia
  operativa, sin tarea asignada.

El estado, la prioridad, las dependencias y la evidencia de cada tarea viven solo
en su task file: abiertas en [`tasks/`](../tasks/README.md) y cerradas en
[`tasks/done/`](../tasks/done/README.md). Este documento no replica el listado.

---

## Ejemplo de encargo al developer

```text
Objetivo: levantar A e importar el dump.
Contexto: napt-legacy/.docker/docker-compose.local.yml; dump en db/dumps/wordpress.napt-2026-12-08.sql.
Alcance: up -d, esperar healthcheck, importar, verificar 93 tablas, smoke test.
No: editar código, cambiar compose, tocar A más allá de ejecutar contenedores.
Criterios: MariaDB healthy, 93 tablas, home EN/ES 200, admin 200, sin errores fatales.
Salida: comandos, resultados, logs y bloqueos.
```

## Ejemplo de encargo al QA reviewer

```text
Objetivo: comparar HTML público de A vs producción.
Contexto: A en http://napt-legacy.localhost:8080; producción en https://nutritionandpersonaltraining.com.
Alcance: home EN/ES, about, services, videos, contact, terms, blog, shop, producto.
Normalizar: dominio, ?ver=, nonces, sesiones, whitespace.
No: formularios, carrito, checkout, login, admin, edición de archivos.
Criterios: diferencias estructurales/contenido/assets/SEO/idioma, separando entorno.
Salida: resumen ejecutivo de hasta 3 líneas, tabla concisa de hallazgos y páginas comparadas en una línea compacta; respeta los límites de AGENTS.md.
```

## Ejemplo de encargo al arquitecto

```text
Objetivo: revisar la paridad 1:1 de la Home EN/ES.
Contexto: capturas en docs/visual-baseline, docs/12-paridad-visual-1a1.md.
Alcance: comparar layout, tipografía, colores, imágenes y responsive.
No: editar archivos ni ejecutar cambios.
Criterios: informe con hallazgos por severidad y recomendación.
Salida: diferencias, causa y si se puede corregir.
```
