# T-010 — Cierre de la ola 2 (corporativas): verificación final

- **Fecha:** 2026-12-12 (local).
- **Sitio:** `http://napt-next.localhost:8090` (B). Referencia: A `http://napt-legacy.localhost:8080`.
- **Versiones:** medición original workspace `f97f725`, `napt-next` `93e3243`;
  cierre NF-7 workspace `f97f725` + commit de cierre de T-010, `napt-next` `d0bbf37`.
- **Herramientas:** Node v24.19.0, Playwright 1.65.2 / Chromium 158.0.8127.108.
- **Método:** A vs B en 1440/1024/768/390, EN/ES, `document.fonts.ready` y
  **recursos externos bloqueados** (Google Fonts/YouTube), igual que el baseline
  que originó los residuales. La medición con red real se registra aparte (NF-7).

## Veredicto

**AC1–AC4 y AC7: pasan.** **AC5 y AC6: pasan con la política de tolerancia de la
ola 2** (≤5 px documentados): 40/40 capturadas, 0 fallos y **0 residuales fuera de
tolerancia** en el protocolo determinista. Quedan **3 px** en el panel de Contact,
**5 px** en el textarea y **0 px** en el resto de regiones de página.

**T-010 se cierra el 2026-12-12:** NF-7 (carga de fuentes con red real) se
resolvió alineando el enqueue con A y se re-midió con red real; ver
[“Cierre NF-7”](#cierre-nf-7-2026-12-12) al final. El resto del trabajo ya estaba
completo.

## Criterios de aceptación

| AC | Resultado | Comprobación |
|---|---|---|
| 1. 10 rutas `200` | **pasa** (10/10) | `curl -o /dev/null -w "%{http_code}"` |
| 2. Parejas Polylang | **pasa** (10/10) | `curl | grep -qE 'href="[^"]*/pareja/"'` |
| 3. Blog 2 tarjetas EN/ES | **pasa** | `.napt-blog__card` = 2 y 2; 88→156, 89→157; 4 enlaces recíprocos |
| 4. Contact a Mailpit | **pasa** (verificado 2026-12-12) | total 5→7 (+2); asuntos EN/ES; sin avisos PHP ni `mail() failed` |
| 5. QA 1:1 + consola | **pasa (≤5 px)** | 40/40; 0 `pageerror`; 0 recursos fallidos; `favicon.ico` 404 (AJ-07); 3 `console.error` de YouTube (AJ-59) |
| 6. Residuales AJ-11…AJ-65 | **pasa** | 0 sin decisión: corregidos, ≤5, no medidos 360 o diferidos (AJ-65→T-020) |
| 7. Smoke test | **pasa** | `./scripts/smoke-test.sh …` → `exit 0` |

## Correcciones aplicadas (grupos G1–G5)

| Grupo | Cambio | Resultado (B−A) |
|---|---|---|
| G1 | Pila `"Myriad Pro Regular", "Open Sans", "PT Sans", …` en About/Contact/Blog/Videos (sin tocar tamaños ni pesos); HTML de About (`<strong>` → `<p>`) y divisor `::before` | textTop/contentTop 0 px a 1440/1024/768/390 |
| G2 | `.napt-about__media` a 350 px, `align-self:flex-start`, `cover`/`50% 0%` | media 350 px; crop igual a A |
| G3 | `page-header` de 84.89 px (márgenes 21/10.5, borde 1 px); header 768 con ítems de 50 px | header Δ0; site header 768 Δ0 (antes −64.31) |
| G4 | Columnas de Contact sin estirar; último párrafo sin margen; textarea 205; wrapper de campos sin −10 | panel +3 px; formulario −1.36; textarea +5 |
| G5 | `.page-header` full width, padding 15/9.5, borde; Terms `.site-main` sin contenedor; Blog/Videos 970 px a 1024 y paginación de A; Blog sin margen entre tarjetas | Terms 0; Blog/Videos 0 |

## Residuales (protocolo determinista)

| ID | Página / región | Δ final | Estado |
|---|---|---|---|
| AJ-37 / AJ-38 | Contact / formulario y redes, 390 | +3 px | Aceptado ≤5 |
| AJ-41 | Contact / textarea, todos | +5 px (205 vs 200) | Aceptado ≤5 |
| AJ-45 | Contact / panel, 390 | +3 px | Aceptado ≤5 |
| AJ-15/20/22/24/25/26/28/30 | About, 360 | no medidos | Fuera de AC5 (no se extrapola) |
| AJ-65 | Terms / texto legal | — | Diferido a [`tasks/deferred/020`](../../../../tasks/deferred/020-texto-legal-terms.md) |
| AJ-59 | YouTube | `console.error` externo | Observación, no defecto propio |

Resto de filas AJ-11…AJ-64: corregidas o dentro de ≤2 px. Detalle en
`manifest.json` (`.final.geometry` y `.residuals[].finalStatus`).

## Hallazgos nuevos

| Ref | Medición | Estado |
|---|---|---|
| NF-1 | Videos 1024: grid 970 px (Δw/Δx 0) | Corregido |
| NF-2 | Pila tipográfica y HTML de About | Corregido |
| NF-3 | Blog ES no comparable (A sin artículos) | Aprobado (T-012) |
| NF-4 | `<title>` Videos/Blog idéntico EN/ES (también en A) | Abierto, no bloqueante |
| NF-5 | Header 768: A 340 vs B 340 (antes 275.69) | Corregido |
| NF-6 | Footer 1024: Δ −1 (antes −22.42) | Corregido |
| NF-7 | Con Google Fonts reales: About +21.42 (390/768 EN; 1024 ES +42.84), Blog +21.42 (390) | **Resuelto** (2026-12-12) |

### NF-7 (detalle)

A carga **solo** `Open Sans:300`; B carga `300,400,600,700,800,900`. Myriad Pro
Regular **no está instalada** en la máquina de medición (verificado con
`system_profiler`/`fc-list`), así que A renderiza con Open Sans 300 y B con 400/700
reales → más ancho y una línea extra en textos largos. Con recursos externos
bloqueados ambos usan la misma pila local y la geometría coincide (0 px).

Opciones para el arquitecto: (a) alinear el enqueue de B con A (`Open Sans:300`
también en las páginas corporativas), o (b) aceptar la variante con red real como
desviación documentada. No se aplica en T-010.

## Gate de consola

- `pageerror`: **0**; recursos fallidos: **0**; HTTP ≥400 del sitio: **0**.
- `console.error`: **3**, de `https://www.youtube.com/s/player/…/base.js`
  (`compute-pressure`), AJ-59.
- `favicon.ico`: **404** (AJ-07, única excepción aprobada).

## Evidencia

- `docs/qa/evidencia/T-010/2026-12-12-b-ola2/report.md` (este archivo).
- `docs/qa/evidencia/T-010/2026-12-12-b-ola2/manifest.json` (AC, consola,
  geometría final A/B, 55 residuales, hallazgos, `finalNF7` con la pasada de red
  real).
- Capturas del baseline B: `docs/visual-baseline-b/` (ignorado por Git).

## Cierre NF-7 (2026-12-12)

**Decisión aplicada:** enqueue global con solo `Open Sans:300` + `PT Sans:400`,
igual que A. `functions.php` → `family=Open+Sans:300%7CPT+Sans:400&display=swap`.
El kit de Elementor conserva `system_typography` con pesos 400/600/700, pero son
declaraciones CSS sobre la única cara 300 (negrita sintética); no generan
peticiones a Google Fonts. No se modificó la BD; el respaldo del postmeta quedó
en `/tmp` fuera de Git.

**Protocolo:** segunda pasada del protocolo de dos pasadas — red real (sin
bloquear Google Fonts/YouTube), `document.fonts.ready` — sobre A y B en
1440/1024/768/390, EN/ES, Home + 5 corporativas. La primera pasada
(externos bloqueados) sigue siendo la referencia de geometría fina.

### Medición con red real (Δ B−A)

| Página | Δ `contentTop` | Δ `textTop` | Líneas A/B (390/768/1024/1440) |
|---|---|---|---|
| About EN | 0 | 0 | 36/36 · 22/22 · 29/29 · 25/25 |
| About ES | 0 | 0 | 41/41 · 23/23 · 31/31 · 28/28 |
| Contact EN | 0 | 0 | 7/7 · 7/7 · 6/6 · 6/6 |
| Contact ES | 0 | 0 | 7/7 · 7/7 · 6/6 · 6/6 |
| Blog EN | 0 | 0 | 7/7 · 4/4 · 6/6 · 5/5 |
| Blog ES | 0 | — | N/A: A no lista artículos (NF-3) |
| Videos EN/ES | 0 | 0 | 18/18 · 18/18 · 12/12 · 12/12 |
| Terms EN/ES | 0 | 0 | 0/0 (solo H1 en ambos) |
| Home (block 4) | −1.5; ES 390 −5.5 (AJ-05 aceptada) | desfase de logo preexistente | EN 4/4 · 7/7 · 5/5 · 4/4; ES 5/5 · 8/8 · 6/6 · 4/4 |

- **Red de B:** solo el CSS `Open Sans:300|PT Sans:400` y el woff2 de Open Sans
  300; Roboto aparece únicamente en `/videos/` por los iframes de YouTube. Cero
  peticiones de Elementor o de pesos 400/700 de Open Sans.
- **`document.fonts.check('300 15px "Open Sans"')`:** `true` en B.
- **AJ-04:** block 4 con las mismas líneas que A en 10/10 (360/390/768/1024/1440,
  EN/ES), mismo ancho por viewport (437/305/224/370/342 px), sin recorte ni
  overflow. Se retiraron `width: 102 %` y `font-size: 14.9 px`.
- **Home:** el block 4 conserva un desfase vertical del logo (`::before` de
  altura fluida + divisor de 1 px en A; 100 px fijos y sin divisor en B), ajeno a
  NF-7 y fuera del alcance de T-010. El wrapping sí queda igual a A.
- **Regresiones:** 10/10 rutas `200`; smoke test `exit 0`; header/footer sin
  cambios atribuibles a fuentes (Δ ≤2 px, footer ≤1 px; Blog ES no comparable).
