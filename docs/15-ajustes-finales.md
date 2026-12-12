# 15 — Ajustes finales del Home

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
- **Siguen diferidos:** AJ-02, AJ-04, AJ-05, AJ-08 y AJ-09. **AJ-01 y AJ-03
  aceptadas como desviación y AJ-06 aprobado por el usuario el 2026-12-11.**
- **El Home NO queda listo para producción:** AJ-02, AJ-04 y AJ-05 y el sign-off
  de la clienta de la página siguen abiertos; el copy y el hero (AJ-06) fueron
  aprobados el 2026-12-11.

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
| AJ-02 | Tipografía blocks 1–4, CTA y footer | EN/ES | 1440/1024/768/390/360 | **Medido 2026-12-11:** familia efectiva A `Myriad Pro Regular` (fallback Open Sans/PT Sans) vs B `Open Sans`; tamaño 15 px, peso 600 y `line-height` 31.5 px idénticos en bloques; footer 15 px/400/21.4286 px idéntico. Sin otro delta tipográfico medible. | `measure.json` (textBoxes/footer) | Ajuste final | Misma familia efectiva o fallback documentado; `line-height: 2.1` conservado | Developer | Fase final | ⏳ pendiente de decisión |
| AJ-03 | CTA | EN/ES | Todos | **Medido 2026-12-11:** `line-height` A **18.5714 px** vs B **15.6 px** (13 px/300 iguales) en los cinco viewports. | `measure.json` (cta.button) | **Aceptada como desviación** (no se corrige) | No aplica (desviación aprobada) | Usuario | Fase final | ✅ aceptada (2026-12-11) |
| AJ-04 | Wrapping | EN 1024/768/390/360; ES 768 | Ver idioma | **Medido 2026-12-11:** block 4 EN 1024 3→4 líneas, EN 768 4→5, EN 390/360 2→3, ES 768 4→5; resto de bloques igual. **Sin recorte ni texto oculto** (`scrollWidth`/`clientWidth` sin clipping en los 20 casos). | `measure.json` (lines + clip) | Ajuste final, no bloqueante | Wrapping completo y legible; sin recorte ni texto oculto | Developer | Fase final | ⏳ pendiente de decisión |
| AJ-05 | Blocks 2–4 ES | ES | 1440/1024/768/390/360 | **Medido 2026-12-11** (relativo al borde inferior del hero): −1.5 px en 1440/1024/768; en **390/360**: block 2 fin −3.5, block 3 inicio −3.5 y fin −5.5, block 4 −5.5. EN queda dentro de ±1.5 px. | `measure.json` (blocks) | Ajuste final, no bloqueante | Deriva ≤ ±2 CSS px desde el borde inferior del hero | Developer | Fase final | ⏳ pendiente de decisión |
| AJ-06 | Hero | EN/ES | 1440 / 390 | “Now Accepting clients!”: A **58.5** vs B **54 px** (1440); A **19.0125** vs B **17.55 px** (390). | `regions.csv` (hero), capturas hero | **Aprobada por el usuario** (desviación tipográfica aceptada) | Tamaño justificado y aprobado por el usuario, o corregido a A | Developer + usuario | Fase final | ✅ aprobado por el usuario (2026-12-11) |

Notas de las filas:

- **AJ-01 y AJ-03 no se corrigen:** son desviaciones **aprobadas por el usuario**
  el 2026-12-11 y quedan fuera del gate de ±2 px (registro en
  [`docs/12`](12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11)).
- **AJ-02** no autoriza a cambiar `line-height: 2.1` en párrafos de bloques: ese
  valor ya coincide con A y debe conservarse.
- **AJ-04** escala a bloqueante solo si el wrapping recorta u oculta texto; en la
  medición del 2026-12-11 no se detectó recorte en ninguno de los 20 casos.
- **AJ-06** no se cierra por medición: **aprobado por el usuario el 2026-12-11**
  con el tamaño actual de B (desviación tipográfica aceptada, no corregida).
- **AJ-02/04/05 quedan pendientes de decisión**: medidos el 2026-12-11 y **no
  aprobados** por este hilo.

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
  y desde `docs/12`.*
- **T-008 / [`tasks/backlog.md`](../tasks/backlog.md):** ✅ tarea cerrada el
  2026-12-11 y archivada en
  [`tasks/done/008`](../tasks/done/008-pagina-piloto-elementor.md), con AJ-01/AJ-03
  aceptadas y AJ-02/04/05 pendientes de decisión.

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
- **AJ-01 y AJ-03: aceptadas como desviación** por el usuario el 2026-12-11; no
  se corrigen (registro en [`docs/12`](12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11)).
- **Copy del Home EN/ES: aprobado** por el usuario el 2026-12-11.
- **Pendientes de decisión:** AJ-02 (familia tipográfica), AJ-04 (wrapping de
  block 4, sin recorte) y AJ-05 (deriva ES de hasta −5.5 px en 390/360).
- **Diferidos:** AJ-07, AJ-08 y AJ-09 (funcional/verificación).
- **T-008 (piloto del Home): cerrada el 2026-12-11** con evidencia en
  [`tasks/done/008`](../tasks/done/008-pagina-piloto-elementor.md). El cierre es
  del **piloto**, no una publicación: el Home sigue sin despliegue y AJ-02/04/05
  no están aprobados.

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
| AJ-11 | About / contentTop (alto) | EN | 1440 | −44.41 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-12 | About / contentTop (alto) | EN | 1024 | −44.40 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-13 | About / contentTop (alto) | EN | 768 | −22.98 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-14 | About / contentTop (alto) | EN | 390 | −22.99 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-15 | About / contentTop (alto) | EN | 360 | −22.98 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-16 | About / contentTop (alto) | ES | 1440 | −44.40 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-17 | About / contentTop (alto) | ES | 1024 | −1.56 px | Δh ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-18 | About / contentTop (alto) | ES | 768 | −22.98 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-19 | About / contentTop (alto) | ES | 390 | −22.99 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-20 | About / contentTop (alto) | ES | 360 | −44.41 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-21 | About / imageTop (alto) | EN | 390 | −1.50 px | Δh ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-22 | About / imageTop (alto) | EN | 360 | +33.69 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-23 | About / imageTop (alto) | ES | 390 | −1.50 px | Δh ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-24 | About / imageTop (alto) | ES | 360 | +33.69 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-25 | About / contentBottom (alto) | EN | 360 | −1.50 px | Δh ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-26 | About / contentBottom (alto) | ES | 360 | +55.11 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-27 | About / imageBottom (alto) | EN | 390 | −24.50 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-28 | About / imageBottom (alto) | EN | 360 | −24.50 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-29 | About / imageBottom (alto) | ES | 390 | +22.19 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-30 | About / imageBottom (alto) | ES | 360 | −13.00 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-31 | About / imagen de contentTop se estira y cambia el crop | EN/ES | 1440 | Crop distinto (sin Δh comparable) | Crop y proporción iguales a A; sin estiramiento | ⏳ diferido |
| AJ-32 | About / imagen de contentTop se estira y cambia el crop | EN/ES | 1024 | Crop distinto (sin Δh comparable) | Crop y proporción iguales a A; sin estiramiento | ⏳ diferido |
| AJ-33 | About / H1 (offset vertical) | EN/ES | 1440 | −1 px en `y` | Δy ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |

Notas About:

- Medido con la ejecución de QA sobre B `c84b028`; artefactos en
  `/tmp/napt-qa-about-r1/` (fuera de Git).
- El estiramiento/crop de la imagen de `contentTop` a 1440/1024 y el H1 1 px más
  arriba a 1440 se registran como detalle, no como bloqueo.

### Contact — QA `/tmp/napt-qa-contact-r1/` (B `da4be49`)

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-34 | Contact / header (alto) | EN/ES | Todos | −3 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-35 | Contact / H1 (offset vertical) | EN/ES | Todos | −1 px en `y` | Δy ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-36 | Contact / inicio de banda (`y`) | EN/ES | 1440 / 1024 / 768 | −10 px | Δy ≤ ±2 px | ⏳ diferido |
| AJ-37 | Contact / formulario (offset vertical) | EN/ES | Móvil (390/360) | +11 px en `y` | Δy ≤ ±2 px | ⏳ diferido |
| AJ-38 | Contact / redes sociales (offset vertical) | EN/ES | Móvil (390/360) | +11 px en `y` | Δy ≤ ±2 px | ⏳ diferido |
| AJ-39 | Contact / botón (ancho) | EN | Todos | +7 px (113 vs 106) | Δw ≤ ±2 px | ⏳ diferido |
| AJ-40 | Contact / botón (ancho) | ES | Todos | +7 px (108 vs 101) | Δw ≤ ±2 px | ⏳ diferido |
| AJ-41 | Contact / textarea (alto) | EN/ES | Todos | +5 px (205 vs 200) | Δh ≤ ±2 px | ⏳ diferido |
| AJ-42 | Contact / footer | EN/ES | Todos | ±1 px | Δ ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-43 | Contact / panel informativo (alto) | EN/ES | 1440 / 1024 | +292.48 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-44 | Contact / panel informativo (alto) | EN/ES | 768 | +321.06 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-45 | Contact / bloque informativo | EN/ES | Móvil (390/360) | +10.50 px | Δ ≤ ±2 px | ⏳ diferido |
| AJ-46 | Contact / formulario | EN/ES | Móvil (390/360) | −10.36 px | Δ ≤ ±2 px | ⏳ diferido |
| AJ-47 | Contact / contenedor y columna del formulario | EN/ES | 1440 / 1024 / 768 | −10.36 px | Δ ≤ ±2 px | ⏳ diferido |
| AJ-48 | Contact / inicio de banda (`y`) | EN/ES | Todos | −9.86 px | Δy ≤ ±2 px | ⏳ diferido |
| AJ-49 | Contact / footer ES (inicio) | ES | Todos | −9.86 px | Δy ≤ ±2 px | ⏳ diferido |
| AJ-50 | Contact / footer ES (alto) | ES | Todos | −0.5 px | Δh ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-51 | Contact / label oculto del textarea | ES | Todos | Label oculto dice “Message” y placeholder “Mensaje” | Label localizado a “Mensaje”, oculto visualmente y accesible | ⏳ diferido (a11y/i18n) |

Notas Contact:

- Inicio de banda a 390/360: **0 px** (sin diferencia); no se registra como ítem.
- Medido con la ejecución de QA sobre B `da4be49`; artefactos en
  `/tmp/napt-qa-contact-r1/` (fuera de Git).
- AJ-51 no es un ajuste de geometría: es un defecto de etiqueta accesible en ES.

### Blog y Videos — QA sobre `cea20ef`

| ID | Página / Región | Idioma | Viewport | Diferencia (Δ B−A) | Criterio de cierre | Estado |
|---|---|---|---|---|---|---|
| AJ-52 | Blog y Videos / header (alto) | EN/ES | Todos | −3 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-53 | Blog y Videos / H1 (offset vertical) | EN/ES | Todos | −1 px en `y` | Δy ≤ ±2 px | ⏳ diferido (dentro de tolerancia) |
| AJ-54 | Blog y Videos / inicio de contenido (`y`) | EN/ES | Todos | −4 px | Δy ≤ ±2 px | ⏳ diferido |
| AJ-55 | Blog / contenedor (separación entre tarjetas) | EN/ES | 1440 | +80 px | Δ ≤ ±2 px | ⏳ diferido |
| AJ-56 | Blog / contenedor (separación entre tarjetas) | EN/ES | 390 | +27 px | Δ ≤ ±2 px | ⏳ diferido |
| AJ-57 | Blog / tarjeta (alto) | EN/ES | 390 | +4 px | Δh ≤ ±2 px | ⏳ diferido |
| AJ-58 | Videos / grid (offset vertical) | EN/ES | Todos | −4 px en `y` | Δy ≤ ±2 px | ⏳ diferido |
| AJ-59 | Blog y Videos / aviso externo de YouTube | EN | 1–2 viewports | `Permissions policy violation: compute-pressure` | **Observación externa**, no defecto propio | 👁 observación |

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
| AJ-60 | Terms / ancho del `page-header` (AT-01) | EN/ES | 1440 / 768 / 390 | A sin `max-width` (1440: x15/w1410; 768: 738; 390: 360, padding 15 px); B `max-width:1170` (1440: x165/w1110; 768: 570; 390: 340, padding 10 px) | Δx y Δw ≤ ±2 px respecto a A | ⏳ diferido |
| AJ-61 | Terms / offset vertical del H1 (AT-02) | EN/ES | 1440 / 768 / 390 | A y=110 @1440 y y=50 @768/390; B y=130 en todos → **+20 px @1440 / +80 px @768 y 390** | Δy ≤ ±2 px | ⏳ diferido |
| AJ-62 | Terms / `padding-bottom` del header (AT-03) | EN/ES | Todos | A 9.5 px; B 0 | Δ ≤ ±2 px | ⏳ diferido |
| AJ-63 | Terms / pila tipográfica (AT-04) | EN/ES | Todos | A antepone “Myriad Pro Regular” como fallback; B arranca en Open Sans. Tamaño/peso/interlineado/color idénticos | Misma familia efectiva o fallback documentado | ⏳ diferido |
| AJ-64 | Terms / canonical (AT-05) | EN/ES | Todos | A emite `<link rel="canonical">`; B no lo emite (ligado a AJ-09) | Canonical emitido igual que A | ⏳ diferido |
| AJ-65 | Terms / falta el texto legal | EN/ES | Todos | A 132/473 y producción **sin contenido**; B 75/76 vacías | Texto aprobado por la clienta/legal aplicado en 75/76 | ⏳ pendiente de aprobación |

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
