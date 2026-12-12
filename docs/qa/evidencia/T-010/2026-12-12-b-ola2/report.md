# T-010 — Cierre de la ola 2 (corporativas): verificación

- **Fecha:** 2026-12-12 (local).
- **Sitio:** `http://napt-next.localhost:8090` (B). Referencia: A `http://napt-legacy.localhost:8080`.
- **Versiones:** workspace `58793e5`; `napt-next` `460a0af`.
- **Herramientas:** Node v24.19.0, Playwright 1.65.2 / Chromium 158.0.8127.108.
- **Alcance:** 5 páginas EN/ES (About, Contact, Videos, Terms, Blog), 7 AC.

## Veredicto

**T-010 queda `in_progress`.** AC1–AC4 y AC7 pasan; **AC5 parcial** (40/40
capturadas, consola sin errores propios, pero 33 residuales fuera de ±2 px) y
**AC6 bloqueado** (residuales ⏳ sin decisión). No se aprueba ninguna desviación.

## Criterios de aceptación

| AC | Resultado | Comando / comprobación |
|---|---|---|
| 1. 10 rutas `200` | **pasa** (10/10) | `curl -o /dev/null -w "%{http_code}"` por ruta |
| 2. Parejas Polylang | **pasa** (10/10) | `curl | grep -qE 'href="[^"]*/pareja/"'` |
| 3. Blog 2 tarjetas EN/ES | **pasa** | `.napt-blog__card` = 2 y 2; 88→156, 89→157 (`lang=es`, `publish`); 4 enlaces recíprocos ok |
| 4. Contact a Mailpit | **pasa** | total 5→7 (+2); asuntos `New message from QA T-010 EN/ES`; nombre, `qa@example.test` y mensaje presentes; sin avisos PHP ni `mail() failed` |
| 5. QA 1:1 + consola | **parcial** | baseline B 92/92 (40/40 corporativas, `failures=0`); 0 `pageerror`, 0 recursos fallidos, 0 HTTP ≥400; 3 `console.error` de YouTube (`compute-pressure`); `favicon.ico` 404. Δ ≤ ±2 px: **33 residuales abiertos** |
| 6. Residuales AJ-11…AJ-65 | **bloqueado** | 55 filas: 7 resueltas/medidas, 3 dentro de tolerancia, 2 no medidas (360), 1 pendiente de aprobación, 1 observación externa, 41 abiertas |
| 7. Smoke test | **pasa** | `./scripts/smoke-test.sh …` → `exit 0` |

## Gate de consola (AC5)

- `pageerror`: **0**; recursos fallidos: **0**; respuestas HTTP ≥400 del sitio: **0**.
- `console.error`: **3**, todos `Permissions policy violation: compute-pressure`
  originados en `https://www.youtube.com/s/player/…/base.js` (iframes de Videos);
  coincide con AJ-59 (observación externa, no defecto propio).
- `favicon.ico`: **404** (AJ-07, única excepción aprobada).
- Warnings: `No available adapters` (48) y `Unrecognized feature: 'web-share'` (8),
  también de YouTube.

> Estrictamente, el gate admite solo `favicon.ico` como excepción; el error de
> consola de YouTube es externo y ya está registrado como AJ-59, pero **no está
> aprobado por el usuario**. Se reporta para decisión.

## Residuales: estado medido

Medición propia (A vs B, 1440/1024/768/390). El detalle por fila, región y
viewport está en `manifest.json`.

| Página | Abiertos (Δ actual) | Resueltos / dentro de tolerancia |
|---|---|---|
| About | AJ-11 −44.41, AJ-12 −44.40, AJ-13 −22.98, AJ-14 −22.99, AJ-16 −44.40, AJ-18 −22.98, AJ-19 −22.99 (contentTop Δh); AJ-27 −24.50, AJ-29 +22.19 (imageBottom Δh); AJ-31/AJ-32 crop estirado (media-top B 607.64/693.33 vs A 350) | AJ-17 (−1.56), AJ-21/AJ-23 (−1.50), AJ-33 (Δy −1) |
| Contact | AJ-34 header −2.5; AJ-36/AJ-48 banda −9.86; AJ-37 +11, AJ-38 +11 (móvil/1440); AJ-41 textarea +5; AJ-43 +292.48, AJ-44 +321.06, AJ-45 +10.5 (panel); AJ-46/AJ-47 −10.36 (formulario); AJ-39 +6.63, AJ-40 +6.7 (botón); AJ-49 footer ES −9.86 | AJ-35 (Δy −1), AJ-42/AJ-50 (±1); **AJ-51 resuelto 2026-12-12** (label ES `Message`→`Mensaje`) |
| Blog / Videos | AJ-52 header −2.5; AJ-54 contenido −3.5; AJ-55 separación tarjetas +20 (1440); AJ-57 tarjeta +4.42 (390); AJ-58 grid −3.5 | AJ-53 (Δy −1); **AJ-56 resuelto** (separación 390 = 30/30, Δ0); AJ-59 observación externa |
| Terms | AJ-60 x +150 / w −300 (1440), +84/−168 (768), +10/−20 (390); AJ-61 +59 (768/390); AJ-62 padding-bottom 0 vs 9.5 | **AJ-63 resuelto** (misma pila tipográfica que A); **AJ-64 resuelto en T-012** (canonical emitido); AJ-65 pendiente de aprobación (texto legal) |

**No medidos (360 px):** AJ-15, AJ-20, AJ-22, AJ-24, AJ-25, AJ-26, AJ-28, AJ-30.
AC5 solo exige 1440/1024/768/390; no se extrapolan valores.

**Resueltos en esta pasada:** AJ-51 (i18n del label), AJ-56 (geometría), AJ-63
(tipografía Terms), AJ-64 (canonical, cerrado por T-012). Dentro de tolerancia
desde el origen: AJ-17, AJ-21, AJ-23, AJ-33, AJ-35, AJ-42, AJ-50, AJ-53.

## Hallazgos nuevos (sin ID; requieren decisión)

| Ref | Página | Medición | Nota |
|---|---|---|---|
| NF-1 | Videos 1024 | grid A 970 px (x27) vs B 1024 px (x0): **Δw +54, Δx −27** | No figuraba en `docs/15`. Diferencia de ancho de contenedor a 1024. |
| NF-2 | About/Contact/Videos/Blog | h1 y párrafos B `"Open Sans", …` vs A `"Myriad Pro Regular", "Open Sans", …`; Myriad **está instalada** en la máquina de medición | `.napt-about/.napt-contact/.napt-videos/.napt-blog` en `main.css` fijan Open Sans. Causa probable de los Δ de About; contradice el cierre de AJ-02 (que solo cubrió `body` y `h1–h6`). Decisión de tipografía/kit. |
| NF-3 | Blog ES | A `/es/blog-es/` = 0 artículos; B = 2 tarjetas (156/157, T-012) | No comparable 1:1 contra A; la estructura ES es un añadido aprobado en T-012. |
| NF-4 | Videos/Blog `<title>` | EN y ES idénticos (`Videos - …`, `Blog - …`) | El paso 5 pide `<title>` distinto EN/ES; A también los tiene idénticos. Paridad vs criterio: requiere decisión. |

## Correcciones aplicadas

- **AJ-51:** `_elementor_data` de la página 33 (ES Contact), `field_label`
  `"Message"` → `"Mensaje"`; JSON validado, `wp elementor flush-css`, HTTP 200.
  Copia previa en `.tmp/t010/es-33-elementor-data.bak.json` (fuera de Git).
- Enlaces internos: 22 únicos en las 10 rutas, **0 rotos** (status < 400).
- `alt`: solo vacíos en las banderas decorativas del switcher (correcto).

## Evidencia

- `docs/qa/evidencia/T-010/2026-12-12-b-ola2/report.md` (este archivo).
- `docs/qa/evidencia/T-010/2026-12-12-b-ola2/manifest.json` (AC, consola,
  geometría A/B completa, 55 residuales, 4 hallazgos).
- Capturas del baseline B: `docs/visual-baseline-b/` (ignorado por Git).
