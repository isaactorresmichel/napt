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
- **Siguen diferidos:** AJ-01…AJ-06, AJ-08 y AJ-09.
- **El Home NO queda listo para producción:** los residuales visuales y la
  aprobación final del hero siguen en la fase de ajustes.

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

## Pendientes diferidos (Home)

Criterio de cierre común: **geometría ±2 CSS px fuera del carrusel**, wrapping
completo y legible, assets correctos, sin overflow ni errores.

| ID | Región | Idioma | Viewport | Hallazgo / Δ | Evidencia | Clasificación | Criterio de cierre | Responsable | Fase | Estado |
|---|---|---|---|---|---|---|---|---|---|---|
| AJ-01 | Galería | EN/ES | 768 / 390 / 360 | A primera parte 33.33 % / 300 px; B 100 % / 350 px. Crop del tercer tile difiere en 390/360. | `regions.csv` (galería), diffs de galería | Ajuste final, no bloqueante | Layout de la galería igual a A en 768; crop del tercer tile igual en 390/360 | Developer | Fase final | ⏳ diferido |
| AJ-02 | Tipografía blocks 1–4, CTA y footer | EN/ES | 1440/1024/768/390/360 | Pila no-hero distinta; B visualmente más pesado. **Mantener `line-height: 2.1`** en párrafos de bloques, que coincide con A. | `regions.csv`, capturas por región | Ajuste final | Tipografía y peso visual equivalentes a A fuera del hero; `line-height: 2.1` conservado | Developer | Fase final | ⏳ diferido |
| AJ-03 | CTA | EN/ES | Todos | `line-height` A **18.57 px** (`1.428571429` con 13 px) vs B **15.6 px**. Selector objetivo `.napt-services-cta .elementor-button`. | `regions.csv` (CTA), capturas CTA | Ajuste final | `line-height` del botón CTA igual a A (18.57 px) | Developer | Fase final | ⏳ diferido |
| AJ-04 | Wrapping | EN 1024/768/390; ES 1440/768/360 | Ver idioma | Saltos de línea distintos a A. | Capturas por idioma/viewport | Ajuste final, **salvo que recorte u oculte texto** (entonces bloqueante) | Wrapping completo y legible; sin recorte ni texto oculto | Developer | Fase final | ⏳ diferido |
| AJ-05 | Blocks 2–4 ES | ES | 390 / 360 | Desde el borde inferior del hero: Δ **−3.5**, **−5.5** y **−5.5 px**. | `regions.csv` (blocks 2–4 ES) | Ajuste final, no bloqueante | Deriva ≤ ±2 CSS px desde el borde inferior del hero | Developer | Fase final | ⏳ diferido |
| AJ-06 | Hero | EN/ES | 1440 / 390 | “Now Accepting clients!”: A **58.5** vs B **54 px** (1440); A **19.0125** vs B **17.55 px** (390). | `regions.csv` (hero), capturas hero | **Requiere aprobación del usuario antes del sign-off final** | Tamaño justificado y aprobado por el usuario, o corregido a A | Developer + usuario | Fase final | ⏳ pendiente de aprobación |

Notas de las filas:

- **AJ-02** no autoriza a cambiar `line-height: 2.1` en párrafos de bloques: ese
  valor ya coincide con A y debe conservarse.
- **AJ-04** escala a bloqueante solo si el wrapping recorta u oculta texto.
- **AJ-06** no se cierra por medición: exige decisión explícita del usuario.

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

- [`docs/12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md): registrar la
  excepción aprobada del carrusel y los residuales diferidos con su
  clasificación.
- **Informe QA R4:** incorporar el veredicto (**bloqueado**), la matriz de
  regiones y la referencia de artefactos. *El informe no está en el repositorio
  (vive en `/tmp/napt-qa-home-r4/report.md`); se referencia desde este documento
  y desde `docs/12`.*
- **T-008 / [`tasks/backlog.md`](../tasks/backlog.md):** registrar el cierre de
  la fase Home con los residuales diferidos.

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
- **Diferidos a la fase de ajustes:** AJ-01…AJ-06 (visual) y AJ-07, AJ-08,
  AJ-09 (funcional/verificación).
- **Home: NO listo para publicación ni aprobado.** Los residuales visuales y la
  aprobación final del hero (AJ-06) siguen abiertos.
