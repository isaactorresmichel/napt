# 15 — Ajustes finales del Home

> **Congelado / diferido (2026-12-13).** Los AJ pendientes de B no se corrigen en B:
> B está congelado y su ambiente local detenido. Quedan como referencia para el
> Plan C ([`19-plan-c.html`](19-plan-c.html)), que asume la paridad 1:1 en su etapa C-10.

Pendientes del Home que quedan para una **fase final de ajustes**, una vez
cerrada la revisión visual de esta fase.

---

## Decisión de cierre

- **Fecha:** 2026-12-08.
- **Versiones verificadas:**
  - B: `c2a646961e3268a68384fa1cb05ce5af70a3a682` (`c2a6469` en `napt-next`).
  - Workspace: `2aee8392ee3a9e06d705526d977f46ffc7665aae` (`2aee839`).
- **Decisión del usuario:** se cierra la revisión del Home de esta fase; los
  residuales se mueven a una **fase final de ajustes**. Solo lo verdaderamente
  **bloqueante** retiene el gate.
- **Advertencia explícita: “diferido” no significa “corregido”.** El Home **no
  queda listo para publicación** por esta decisión: los pendientes de este
  documento siguen abiertos y deben resolverse o aprobarse antes de publicar.

### Cierre de la fase de revisión (2026-12-08)

- **Fase de revisión del Home: cerrada.** Dictamen del arquitecto registrado el
  2026-12-08; **no se reabre QA R4** ni hace falta otra pasada visual.
- **AJ-10 (accesibilidad del switcher): aprobado** en B
  `1c7e81e0c7a3ef985c8d4eae46f864664cc3583d` y workspace
  `0fdc5a994b9707fb9d68a672c86ce44754938214`.
  - Evidencia QA: `/tmp/napt-qa-switcher-r2/` (`report.md`, `aj10-r2.json`,
    `network-check.json`, `geometry-vs-r4.csv`, `header-and-switcher.csv`).
  - Resultado: nombre accesible exacto **“English”/“Español”**; **Tab**, foco y
    **Enter** correctos; label visualmente oculto; geometría del header sin
    cambios; geometría de secciones vs R4 con **0 px** en las 10 combinaciones
    idioma × viewport.
- **AJ-07 (favicon 404): diferido**, no bloqueante. El **gate de consola** queda
  redefinido: cero `pageerror`, cero errores JS y cero fallos de recursos de
  página, **excepto** el `favicon.ico` 404 conocido y diferido. **Ningún otro
  404 queda excluido.**
- **Siguen diferidos:** AJ-08 y AJ-09. **AJ-01, AJ-03 y AJ-05 aceptadas como
  desviación y AJ-06 aprobado** por el usuario el 2026-12-11; **AJ-02 y AJ-04
  resueltos** el 2026-12-11 (pila tipográfica de A y medición del block 4).
- **El Home sigue sin publicarse:** falta el sign-off de la clienta y quedan
  abiertos AJ-08 y AJ-09, además de la decisión sobre el kit de Elementor
  (tipografía global).

### Evidencia de origen

- Informe **QA R4** de la Home (A vs B), veredicto **bloqueado**.
- Artefactos en `/tmp/napt-qa-home-r4/`:
  - `report.md` — informe completo.
  - `regions.csv` — matriz de regiones, **80 filas** de datos
    (cabecera + 80 registros por idioma, viewport y región).
  - Capturas, `*.json` por combinación A/B × EN/ES × viewport y diffs.
- **Ejecución:** 2026-12-08, Playwright **1.65.2** / Chromium
  **158.0.8127.108**.
- **Viewports:** 1440×900, 1024×768, 768×1024, 390×844, 360×800.

> Los artefactos de `/tmp` **no se versionan** (capturas y diffs fuera de Git).
> `/tmp` es scratch con límite de 24 h; la ruta de evidencia, qué se versiona
> (`report.md`, `manifest.json`) y las reglas de PII están en
> [`docs/qa/evidencia/README.md`](qa/evidencia/README.md).
> Ver [Criterios de la fase final](#criterios-de-la-fase-final).

---

## Aprobado y excluido

- **Carrusel `#personal-training` (Swiper): aprobado por el usuario** y
  **excluido** de las revisiones, del pixelmatch y de cualquier corrección.
- **No modificar** su `line-height` de **31.5 px**, ni su offset, ni su estilo.
  Durante la medición se detiene el autoplay y se usa su borde inferior solo como
  origen de medida para galería, CTA y footer.

---

### Aprobaciones del 2026-12-11

Decisiones del usuario registradas el 2026-12-11; **no se reabren**:

- **AJ-01 — aceptada como desviación.** Galería del Home en **768 px**: A
  33.33 % (255.98 px) vs B 100 % (768 px); tiles A 127.98/127.98/255.98 vs B
  384/384/768; alto 300 px en ambos. En 1440/1024 coincide y en 390/360 ambos
  van al 100 % con crop idéntico, sin delta medible. Registro en
  [`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11).
- **AJ-03 — aceptada como desviación.** `line-height` del CTA
  `.napt-services-cta .elementor-button`: A **18.5714 px** vs B **15.6 px**
  (13 px/300 iguales) en los cinco viewports. Mismo registro en `docs/12`.
- **AJ-05 — aceptada como desviación.** Deriva vertical de la columna ES
  relativa al borde inferior del hero: **−1.5 px** en 1440/1024/768 y hasta
  **−3.5 / −5.5 px** en 390/360 (block 2 fin −3.5; block 3 inicio −3.5 y fin
  −5.5; block 4 −5.5). EN queda dentro de ±1.5 px. Mismo registro en `docs/12`.
- **AJ-02 — resuelto.** `body` y `h1–h6` de B usan la pila de A
  `"Myriad Pro", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`, sin
  `@font-face` ni archivos de fuente. A declara `"Myriad Pro Regular"`; ambos
  caen en Open Sans cuando Myriad no está instalada.
- **AJ-04 — resuelto y re-medido.** Block 4 rompe en las mismas líneas que A
  en EN/ES × 1440/1024/768/390/360 (10/10), sin recorte ni overflow (tabla en
  `docs/12`). Con red real y solo `Open Sans:300` se retiraron las
  compensaciones de ancho/cuerpo del 2026-12-11; el ancho coincide con A.
- **AJ-06 — aprobado** con el tamaño actual de B (hero, desviación tipográfica
  aceptada; ver fila correspondiente).
- **Copy del Home EN/ES — aprobado.** El copy de la Home EN y ES queda aprobado
  por el usuario el 2026-12-11 sin cambios adicionales; es el texto construido
  en B y verificado en la tarea [`tasks/done/008`](../tasks/done/008-pagina-piloto-elementor.md)
  (hoy en `tasks/done/`).

---

## Residuales del Home (estado 2026-12-11)

Criterio de cierre común: **geometría ±2 CSS px fuera del carrusel**, wrapping
completo y legible, assets correctos, sin overflow ni errores.

| ID | Región | Idioma | Viewport | Hallazgo / Δ | Evidencia | Clasificación | Criterio de cierre | Responsable | Fase | Estado |
|---|---|---|---|---|---|---|---|---|---|---|
| AJ-01 | Galería | EN/ES | 768 | **Medido 2026-12-11:** A parte 1 33.33 % (255.98 px) con tiles 127.98/127.98/255.98; B 100 % (768 px) con tiles 384/384/768. Alto 300 px en ambos. 1440/1024: 33.33 % en ambos. 390/360: **sin delta** (100 %/350 px, crop idéntico). | `/tmp/napt-qa-t008-close/measure.json`, `gallery-768-A.png`, `gallery-768-B.png` (fuera de Git) | **Aceptada como desviación** (no se corrige) | No aplica (desviación aprobada) | Usuario | Fase final | ✅ aceptada (2026-12-11) |
| AJ-02 | Tipografía blocks 1–4, CTA y footer | EN/ES | 1440/1024/768/390/360 | **Resuelto 2026-12-11:** B declara `"Myriad Pro", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif` en `body` y `h1–h6`. A declara `"Myriad Pro Regular"`; ambos fallback a Open Sans si Myriad no está instalada. Sin `@font-face` ni archivos; desde NF-7 el enqueue carga solo `Open Sans:300` + `PT Sans:400`. | `assets/css/main.css` (body y headings) | Resuelto | No aplica | Developer | Fase final | ✅ resuelto (2026-12-11) |
| AJ-03 | CTA | EN/ES | Todos | **Medido 2026-12-11:** `line-height` A **18.5714 px** vs B **15.6 px** (13 px/300 iguales) en los cinco viewports. | `measure.json` (cta.button) | **Aceptada como desviación** (no se corrige) | No aplica (desviación aprobada) | Usuario | Fase final | ✅ aceptada (2026-12-11) |
| AJ-04 | Wrapping | EN/ES | 1440/1024/768/390/360 | **Resuelto y re-medido 2026-12-12 con red real:** mismo número de líneas que A en los 10 casos (tabla en `docs/12`); A y B comparten ancho (437/305/224/370/342 px). Tras NF-7 se retiraron `width: 102 %` y `font-size: 14.9 px`. **Sin recorte ni texto oculto; 0 overflow.** | `docs/qa/evidencia/T-010/2026-12-12-b-ola2/`, `docs/12` | Resuelto | Wrapping completo y legible; sin recorte ni texto oculto | Developer | Fase final | ✅ resuelto (2026-12-12) |
| AJ-05 | Blocks 2–4 ES | ES | 1440/1024/768/390/360 | **Aceptado como desviación 2026-12-11** (relativo al borde inferior del hero): −1.5 px en 1440/1024/768; en **390/360**: block 2 fin −3.5, block 3 inicio −3.5 y fin −5.5, block 4 −5.5. EN dentro de ±1.5 px. | `measure.json` (blocks) | **Aceptada como desviación** (no se corrige) | No aplica (desviación aprobada) | Usuario | Fase final | ✅ aceptada (2026-12-11) |
| AJ-06 | Hero | EN/ES | 1440 / 390 | “Now Accepting clients!”: A **58.5** vs B **54 px** (1440); A **19.0125** vs B **17.55 px** (390). | `regions.csv` (hero), capturas hero | **Aprobada por el usuario** (desviación tipográfica aceptada) | Tamaño justificado y aprobado por el usuario, o corregido a A | Developer + usuario | Fase final | ✅ aprobado por el usuario (2026-12-11) |

Notas de las filas:

- **AJ-01, AJ-03 y AJ-05 no se corrigen:** son desviaciones **aprobadas por el
  usuario** el 2026-12-11 y quedan fuera del gate de ±2 px (registro en
  [`docs/12`](12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11)).
- **AJ-02** no autoriza a cambiar `line-height: 2.1` en párrafos de bloques: ese
  valor ya coincide con A y debe conservarse.
- **AJ-02 y AJ-04 quedan resueltos** el 2026-12-11; AJ-04 se re-midió el
  2026-12-12 con red real tras NF-7. El detalle de la pila tipográfica, la carga
  de fuentes y la tabla de líneas están en
  [`docs/12`](12-paridad-visual-1a1.md#medición-aj-02aj-04-2026-12-11) y
  [`docs/12`](12-paridad-visual-1a1.md#nf-7--carga-de-fuentes-resuelto-2026-12-12).
- **AJ-04** solo volvería a ser bloqueante si el wrapping recorta u oculta
  texto; la verificación del 2026-12-11 no detectó recorte ni overflow.
- **AJ-06** no se cierra por medición: **aprobado por el usuario el 2026-12-11**
  con el tamaño actual de B (desviación tipográfica aceptada, no corregida).
- **NF-7 resuelto (2026-12-12):** la tipografía global del kit de Elementor
  (`system_typography` en Open Sans) conserva sus pesos declarativos 400/600/700
  sobre la única cara 300; no se cambió por DB y no añade peticiones de fuentes.

---

## Pendientes funcionales y de verificación

| ID | Punto | Estado |
|---|---|---|
| AJ-07 | `/favicon.ico` devuelve **404 en A y en B** | **Diferido, no bloqueante.** Alcance exacto: servir un favicon de marca en B en la fase final; **no replicar el defecto de A**. Única excepción del **gate de consola** (cero `pageerror`, cero errores JS y cero fallos de recursos, salvo este 404 conocido); ningún otro 404 queda excluido. Ver [gate de consola](12-paridad-visual-1a1.md#gate-de-consola). |
| AJ-08 | Enlace social `x.com` termina en **404** (FB y YouTube responden 200) | No bloquea lo visual. Requiere **decisión de la clienta**: URL vigente o retirar el enlace; **no inventar destino**. Diferido a la fase final. |
| AJ-09 | Schema SEO | Verificación separada; **no bloquea** la revisión visual. Diferido. |
| AJ-10 | Accesibilidad del switcher | **Verificado y aprobado** (2026-12-08). B `1c7e81e0c7a3ef985c8d4eae46f864664cc3583d`; workspace `0fdc5a994b9707fb9d68a672c86ce44754938214`. Evidencia: `/tmp/napt-qa-switcher-r2/` (`report.md`, `aj10-r2.json`, `network-check.json`, `geometry-vs-r4.csv`, `header-and-switcher.csv`). Nombres accesibles exactos “English”/“Español”; Tab, foco y Enter correctos; label visualmente oculto; header sin cambios; geometría vs R4 con **0 px** en las 10 combinaciones idioma × viewport. |

> **AJ-10 queda cerrado.** Se conserva en esta tabla como registro del cierre;
> no es un pendiente de la fase final.

---

## Pendientes documentales

- [`docs/12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md): ✅ registradas la
  excepción aprobada del carrusel, las **desviaciones aceptadas AJ-01/AJ-03**
  (2026-12-11) y los residuales con su clasificación.
- **Informe QA R4:** incorporar el veredicto (**bloqueado**), la matriz de
  regiones y la referencia de artefactos. *El informe no está en el repositorio
  (vive en `/tmp/napt-qa-home-r4/report.md`); se referencia desde este documento
  y desde `docs/12`.* A partir de las tareas abiertas, la evidencia se registra
  en `docs/qa/evidencia/<TASK-ID>/…` con solo `report.md` y `manifest.json`
  versionados, según
  [`docs/qa/evidencia/README.md`](qa/evidencia/README.md).
- **T-008:** ✅ tarea cerrada el
  2026-12-11 y archivada en
  [`tasks/done/008`](../tasks/done/008-pagina-piloto-elementor.md), con AJ-01/AJ-03
  aceptadas y AJ-02/04/05 pendientes en ese momento; AJ-02 y AJ-04 se resolvieron
  y AJ-05 se aceptó el 2026-12-11 en el hilo de ajustes tipográficos.

---

## Criterios de la fase final

- **Medición por sección y viewport:** EN/ES en **1440 / 1024 / 768 / 390 / 360**.
- **Carrusel excluido** (`#personal-training` / Swiper): no se mide ni se
  corrige.
- **Hero incluido** con tolerancia **solo tipográfica** y **aprobación del
  usuario** (AJ-06).
- **Sin umbral global de pixelmatch:** diffs **por región** y **revisión
  manual**.
- **Capturas y diffs fuera de Git:** conservarlos en almacenamiento accesible y
  controlado (no en el repositorio).
- Cierre por región: geometría ±2 CSS px fuera del carrusel, wrapping completo y
  legible, assets correctos, sin overflow ni errores.

---

## Estado de la fase

- **Revisión del Home de esta fase: cerrada** por decisión del usuario y
  dictamen del arquitecto (2026-12-08). No se reabre QA R4.
- **AJ-10: verificado y aprobado** (switcher accesible, B `1c7e81e`).
- **AJ-06: aprobado por el usuario** el 2026-12-11 (hero, desviación tipográfica
  aceptada).
- **AJ-01, AJ-03 y AJ-05: aceptadas como desviación** por el usuario el
  2026-12-11; no se corrigen (registro en
  [`docs/12`](12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11)).
- **AJ-02 y AJ-04: resueltos** el 2026-12-11 (pila tipográfica de A y wrapping
  del block 4 igual a A, sin recorte).
- **Copy del Home EN/ES: aprobado** por el usuario el 2026-12-11.
- **NF-7 resuelto (2026-12-12):** B carga solo `Open Sans:300` + `PT Sans:400`,
  alineado con A; el kit de Elementor no añade peticiones de Google Fonts.
- **Diferidos:** AJ-07, AJ-08 y AJ-09 (funcional/verificación).
- **T-008 (piloto del Home): cerrada el 2026-12-11** con evidencia en
  [`tasks/done/008`](../tasks/done/008-pagina-piloto-elementor.md). El cierre es
  del **piloto**, no una publicación: el Home sigue sin despliegue y faltan
  AJ-08/AJ-09 y el sign-off de la clienta.

---

## Detalles diferidos por página (fase final)

Registro consolidado de diferencias de detalle detectadas en About, Contact, Blog,
Videos y Terms. Se numeran desde **AJ-11** y se agrupan por página. **No
reabren** los AJ-01…AJ-10 ni cambian su semántica; se corrigen en la fase final
de ajustes, no en bucle ahora.

Criterio general: geometría **Δ ≤ ±2 CSS px** por región y viewport, sin overflow
ni errores. Cada fila indica su criterio específico.

### About — QA `/tmp/napt-qa-about-r1/` (B `c84b028`)

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-11 | About / contentTop (alto) | EN | 1440 | −44.41 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-12 | About / contentTop (alto) | EN | 1024 | −44.40 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-13 | About / contentTop (alto) | EN | 768 | −22.98 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-14 | About / contentTop (alto) | EN | 390 | −22.99 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-15 | About / contentTop (alto) | EN | 360 | −22.98 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-16 | About / contentTop (alto) | ES | 1440 | −44.40 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-17 | About / contentTop (alto) | ES | 1024 | −1.56 px | Δh ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-18 | About / contentTop (alto) | ES | 768 | −22.98 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-19 | About / contentTop (alto) | ES | 390 | −22.99 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-20 | About / contentTop (alto) | ES | 360 | −44.41 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-21 | About / imageTop (alto) | EN | 390 | −1.50 px | Δh ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-22 | About / imageTop (alto) | EN | 360 | +33.69 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-23 | About / imageTop (alto) | ES | 390 | −1.50 px | Δh ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-24 | About / imageTop (alto) | ES | 360 | +33.69 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-25 | About / contentBottom (alto) | EN | 360 | −1.50 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-26 | About / contentBottom (alto) | ES | 360 | +55.11 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-27 | About / imageBottom (alto) | EN | 390 | −24.50 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-28 | About / imageBottom (alto) | EN | 360 | −24.50 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-29 | About / imageBottom (alto) | ES | 390 | +22.19 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-30 | About / imageBottom (alto) | ES | 360 | −13.00 px | Δh ≤ ±2 px | — no medido (360; fuera de AC5) |
| AJ-31 | About / imagen de contentTop se estira y cambia el crop | EN/ES | 1440 | Crop distinto (sin Δh comparable) | Crop y proporción iguales a A; sin estiramiento | ✅ corregido (0 px) |
| AJ-32 | About / imagen de contentTop se estira y cambia el crop | EN/ES | 1024 | Crop distinto (sin Δh comparable) | Crop y proporción iguales a A; sin estiramiento | ✅ corregido (0 px) |
| AJ-33 | About / H1 (offset vertical) | EN/ES | 1440 | −1 px en `y` | Δy ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |

Notas About:

- Medido con la ejecución de QA sobre B `c84b028`; artefactos en
  `/tmp/napt-qa-about-r1/` (fuera de Git).
- El estiramiento/crop de la imagen de `contentTop` a 1440/1024 y el H1 1 px más
  arriba a 1440 se registran como detalle, no como bloqueo.

### Contact — QA `/tmp/napt-qa-contact-r1/` (B `da4be49`)

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-34 | Contact / header (alto) | EN/ES | Todos | −3 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-35 | Contact / H1 (offset vertical) | EN/ES | Todos | −1 px en `y` | Δy ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-36 | Contact / inicio de banda (`y`) | EN/ES | 1440 / 1024 / 768 | −10 px | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-37 | Contact / formulario (offset vertical) | EN/ES | Móvil (390/360) | +11 px en `y` | Δy ≤ ±2 px | ✅ aceptado ≤5 px (+3 px) |
| AJ-38 | Contact / redes sociales (offset vertical) | EN/ES | Móvil (390/360) | +11 px en `y` | Δy ≤ ±2 px | ✅ aceptado ≤5 px (+3 px) |
| AJ-39 | Contact / botón (ancho) | EN | Todos | +7 px (113 vs 106) | Δw ≤ ±2 px | ✅ corregido (0 px) |
| AJ-40 | Contact / botón (ancho) | ES | Todos | +7 px (108 vs 101) | Δw ≤ ±2 px | ✅ corregido (0 px) |
| AJ-41 | Contact / textarea (alto) | EN/ES | Todos | +5 px (205 vs 200) | Δh ≤ ±2 px | ✅ aceptado ≤5 px (+5 px) |
| AJ-42 | Contact / footer | EN/ES | Todos | ±1 px | Δ ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-43 | Contact / panel informativo (alto) | EN/ES | 1440 / 1024 | +292.48 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-44 | Contact / panel informativo (alto) | EN/ES | 768 | +321.06 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-45 | Contact / bloque informativo | EN/ES | Móvil (390/360) | +10.50 px | Δ ≤ ±2 px | ✅ aceptado ≤5 px (+3 px) |
| AJ-46 | Contact / formulario | EN/ES | Móvil (390/360) | −10.36 px | Δ ≤ ±2 px | ✅ dentro de tolerancia (−1.36 px) |
| AJ-47 | Contact / contenedor y columna del formulario | EN/ES | 1440 / 1024 / 768 | −10.36 px | Δ ≤ ±2 px | ✅ dentro de tolerancia (−1.36 px) |
| AJ-48 | Contact / inicio de banda (`y`) | EN/ES | Todos | −9.86 px | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-49 | Contact / footer ES (inicio) | ES | Todos | −9.86 px | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-50 | Contact / footer ES (alto) | ES | Todos | −0.5 px | Δh ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-51 | Contact / label oculto del textarea | ES | Todos | Label oculto dice “Message” y placeholder “Mensaje” | Label localizado a “Mensaje”, oculto visualmente y accesible | ✅ corregido (0 px) |

Notas Contact:

- Inicio de banda a 390/360: **0 px** (sin diferencia); no se registra como ítem.
- Medido con la ejecución de QA sobre B `da4be49`; artefactos en
  `/tmp/napt-qa-contact-r1/` (fuera de Git).
- AJ-51 no es un ajuste de geometría: es un defecto de etiqueta accesible en ES.

### Blog y Videos — QA sobre `cea20ef`

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-52 | Blog y Videos / header (alto) | EN/ES | Todos | −3 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-53 | Blog y Videos / H1 (offset vertical) | EN/ES | Todos | −1 px en `y` | Δy ≤ ±2 px | ✅ dentro de tolerancia (≤2 px) |
| AJ-54 | Blog y Videos / inicio de contenido (`y`) | EN/ES | Todos | −4 px | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-55 | Blog / contenedor (separación entre tarjetas) | EN/ES | 1440 | +80 px | Δ ≤ ±2 px | ✅ corregido (0 px) |
| AJ-56 | Blog / contenedor (separación entre tarjetas) | EN/ES | 390 | +27 px | Δ ≤ ±2 px | ✅ corregido (0 px) |
| AJ-57 | Blog / tarjeta (alto) | EN/ES | 390 | +4 px | Δh ≤ ±2 px | ✅ corregido (0 px) |
| AJ-58 | Videos / grid (offset vertical) | EN/ES | Todos | −4 px en `y` | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-59 | Blog y Videos / aviso externo de YouTube | EN | 1–2 viewports | `Permissions policy violation: compute-pressure` | **Observación externa**, no defecto propio | 👁 observación externa (no defecto propio) |

Notas Blog y Videos:

- **Imágenes de Blog:** 627×280 a 1440 y 360×280 a 390, **exactas** (sin ítem).
- **Grid de Videos:** anchos y alturas **exactos**; solo el `y` presenta −4 px
  (AJ-58).
- AJ-59 procede de YouTube, no del sitio: se registra como observación y no debe
  contarse como defecto propio ni bloquear la fase.

### QA HEAD `cea20ef` — pendiente de incorporar

- **Marcador.** Los puntos de Blog/Videos registrados arriba provienen de la nota
  de QA sobre `cea20ef`. **El informe completo de esa HEAD no está incorporado**
  en este documento: faltan artefactos, matriz por región/viewport y veredicto.
- **No se inventan datos**: no se añaden cifras, rutas de artefactos ni estados
  que no estén confirmados. Cuando exista el informe, se enlaza y se completan
  las filas AJ-52…AJ-59.

### Terms (75/76, vacías como A)

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-60 | Terms / ancho del `page-header` (AT-01) | EN/ES | 1440 / 768 / 390 | A sin `max-width` (1440: x15/w1410; 768: 738; 390: 360, padding 15 px); B `max-width:1170` (1440: x165/w1110; 768: 570; 390: 340, padding 10 px) | Δx y Δw ≤ ±2 px respecto a A | ✅ corregido (0 px) |
| AJ-61 | Terms / offset vertical del H1 (AT-02) | EN/ES | 1440 / 768 / 390 | A y=110 @1440 y y=50 @768/390; B y=130 en todos → **+20 px @1440 / +80 px @768 y 390** | Δy ≤ ±2 px | ✅ corregido (0 px) |
| AJ-62 | Terms / `padding-bottom` del header (AT-03) | EN/ES | Todos | A 9.5 px; B 0 | Δ ≤ ±2 px | ✅ corregido (0 px) |
| AJ-63 | Terms / pila tipográfica (AT-04) | EN/ES | Todos | A antepone “Myriad Pro Regular” como fallback; B arranca en Open Sans. Tamaño/peso/interlineado/color idénticos | Misma familia efectiva o fallback documentado | ✅ corregido (0 px) |
| AJ-64 | Terms / canonical (AT-05) | EN/ES | Todos | A emite `<link rel="canonical">`; B no lo emite (ligado a AJ-09) | Canonical emitido igual que A | ✅ resuelto en T-012 (canonical) |
| AJ-65 | Terms / falta el texto legal | EN/ES | Todos | A 132/473 y producción **sin contenido**; B 75/76 vacías | Texto aprobado por la clienta/legal aplicado en 75/76 | ⏳ diferido a T-020 (deferred) |

Notas Terms:

- **Falta el texto legal:** A 132/473 y producción no tienen contenido. El
  borrador interno vive en
  [`16-propuesta-terms.md`](16-propuesta-terms.md) y está **pendiente de revisión
  legal**; no debe publicarse ni tomarse como texto definitivo.
- AT-01…AT-05 se conservan como referencia de origen en cada fila.

### Coordinación con la caché

- `main.css` se sirve con `Cache-Control: max-age=315360000`, `Expires: 2037` y
  `?ver=0.1.0` fijo.
- Consecuencia: **los cambios de CSS no se ven hasta limpiar caché** (navegador,
  proxy o CDN), lo que puede falsear una comparación visual.
- **Pendiente de decidir:** bump del asset a `0.1.1` y/o versionado por
  `filemtime()` para invalidar de forma automática. No se aplica en este hilo.

---

## Medición T-010 (final, 2026-12-12)

Medición final de la ola 2 sobre `napt-next` `93e3243` (original) y `d0bbf37`
(cierre NF-7), workspace `f97f725` + commit de cierre de T-010; evidencia completa en
[`qa/evidencia/T-010/2026-12-12-b-ola2/`](qa/evidencia/T-010/2026-12-12-b-ola2/)
(`report.md`, `manifest.json`). Playwright 1.65.2 /
Chromium 158.0.8127.108, A vs B en 1440/1024/768/390 (AC5 no incluye 360), con
recursos externos bloqueados (método del baseline) y una segunda pasada con red
real para NF-7. Tolerancia de la ola 2: ≤5 px documentados.

| Grupo | Resultado final |
|---|---|
| **Corregidas (0 px)** | AJ-11…AJ-14, AJ-16, AJ-18, AJ-19 (About contentTop); AJ-27/AJ-29 (imageBottom); AJ-31/AJ-32 (media 350 px, `cover`/`50% 0%`); AJ-33/35/53 (H1); AJ-34/52 (header); AJ-36/48 (banda); AJ-39/AJ-40 (botón 103.80/99.70 px); AJ-43/AJ-44 (panel); AJ-49 (footer ES); AJ-51 (label ES); AJ-54/AJ-58 (contenido); AJ-55/AJ-56/AJ-57 (Blog); AJ-60/AJ-61/AJ-62/AJ-63 (Terms) |
| **Dentro de tolerancia (≤2 px)** | AJ-17, AJ-21, AJ-23, AJ-42, AJ-46, AJ-47, AJ-50 |
| **Aceptadas ≤5 px** | AJ-37 (+3), AJ-38 (+3), AJ-41 (+5), AJ-45 (+3) |
| **No medidas (360)** | AJ-15, AJ-20, AJ-22, AJ-24, AJ-25, AJ-26, AJ-28, AJ-30 (fuera de AC5; no se extrapolan) |
| **Diferidas** | AJ-65 → [`tasks/deferred/020`](../tasks/deferred/020-texto-legal-terms.md) |
| **Observación externa** | AJ-59: `console.error` de YouTube (`compute-pressure`), no defecto propio |

### NF-2 y NF-7 — tipografía y carga de fuentes

`main.css` fijaba `font-family: "Open Sans", …` en los namespaces de About,
Contact, Blog y Videos; la corrección G1 aplica la pila de A
`"Myriad Pro Regular", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`
sin tocar tamaños ni pesos. Además se repuso el HTML de About
(`<strong>` sueltos → `<p>`) y el divisor `::before` del `contentTop`.

**Myriad Pro Regular no está instalada en la máquina de medición** (se verificó
`system_profiler`/`fc-list`): ambos sitios caen en Open Sans. A carga solo
`Open Sans:300`; B cargaba `300,400,600,700,800,900`. Con recursos externos
bloqueados la comparación es determinista y da 0 px. Con Google Fonts reales, B
usaba 400/700 y cambiaba saltos de línea en 390/768/1024 (>5 px): **NF-7**.

**NF-7 resuelto el 2026-12-12.** B encola solo
`Open Sans:300%7CPT+Sans:400`; el kit de Elementor mantiene 400/600/700 como
pesos declarativos sobre la única cara 300 (negrita sintética, igual que A) y no
genera peticiones de Google Fonts. Medición con red real: 0 px de
`contentTop`/`textTop` y mismas líneas en About, Contact, Blog EN, Videos y
Terms; Blog ES sigue no comparable (NF-3). Block 4 del Home queda 10/10 en
wrapping tras retirar las compensaciones del 2026-12-11. Detalle y protocolo de
dos pasadas en
[`docs/12`](12-paridad-visual-1a1.md#nf-7--carga-de-fuentes-resuelto-2026-12-12).

### Hallazgos nuevos (resueltos en T-010)

- **NF-1 Videos 1024:** grid 970 px en 992–1199; Δw y Δx = 0.
- **NF-3 Blog ES:** A no lista artículos; B muestra las traducciones 156/157
  (estructura ES aprobada en T-012). No comparable 1:1 contra A.
- **NF-4 `<title>` Videos/Blog:** idéntico EN/ES en A y B; pendiente de decisión
  SEO, no bloqueante.
- **NF-5 header global 768:** Δh 64.31 → 0 (ítems de menú a 50 px).
- **NF-6 footer 1024:** Δh −22.42 → −1 (padding de columna 15 px).

