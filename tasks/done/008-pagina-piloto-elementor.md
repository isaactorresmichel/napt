# T-008 — Página piloto Elementor EN/ES

- **Estado:** ✅ done — cerrada el 2026-12-11 (verificación técnica, copy aprobado y AJ-01/AJ-03 aceptadas como desviación)
- **Prioridad:** alta
- **Depende de:** T-007 (instalación de B)
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../../docs/06-plan-migracion-elementor.md)

## Contexto

Antes de migrar todo el sitio, reconstruir la Home EN/ES como piloto para validar diseño, componentes y flujo de trabajo.

## Pasos

1. Extraer el copy de la Home EN (ID 15) y ES (ID 453) del legacy.
2. Inventariar imágenes y CTAs.
3. Definir el kit de diseño en Elementor (colores, tipografías, botones).
4. Construir la Home EN con contenedores y widgets nativos.
5. Duplicar/adaptar para ES y enlazar con Polylang.
6. Configurar header/footer en el tema hijo.
7. Reconstruir el carrusel de la home **ES** con **los dos slides** de A
   (“Entrenamiento personal” y “Coaching de running”); un hero estático de un
   solo slide **no cumple** el 1:1.
   - **Mecanismo de orden:** `menu_order ASC` sobre el CPT/elemento que alimente
     el carrusel, de modo que “Entrenamiento personal” quede antes que
     “Coaching de running”.
   - **Desempate:** si el orden primario puede empatar, añadir un criterio
     secundario **estable** (p. ej. `ID ASC` o `title ASC`) para que el
     resultado sea determinista.
   - Si el CPT no expone `menu_order`, **habilitar el control** (support
     `page-attributes`) o usar un **mapeo explícito de IDs** en el template.
     **No** usar fecha (`date`) ni orden aleatorio (`rand`).
   - El orden ES **no se extrapola a EN** sin evidencia: la home EN se replica
     contra su propia referencia de A.
   - Verificación por título/índice en 1440, 1024, 768 y 390 según
     [`docs/12-paridad-visual-1a1.md`](../../docs/12-paridad-visual-1a1.md#verificación-del-carrusel-es).
8. Revisar responsive, performance y accesibilidad.
9. Presentar a la clienta y registrar ajustes.

## Criterios de aceptación

- [x] Home EN y ES publicadas en local (200; 2026-12-11).
- [x] Copy aprobado por el usuario el 2026-12-11 (EN/ES, sin cambios
      adicionales).
- [x] Imágenes con `alt`: 14 imágenes por Home, 0 sin `alt` (2 `alt=""` =
      banderas decorativas del switcher, data-URI; 2026-12-11). La
      “optimización” de assets queda para la fase final, fuera del piloto.
- [x] Header/footer funcionando (`#main-header`/`#main-footer`, menús, 0 errores).
- [x] Carrusel ES con los dos slides y orden estable “Entrenamiento personal” →
      “Coaching de running” verificado en 1440/1024/768/390 (2026-12-11).
- [x] Switcher EN/ES (`current-lang`, hreflang; AJ-10 aprobado).
- [x] Sin errores de PHP/JS (logs limpios; 0 `console`/`pageerror`/request fallido).
- [x] Feedback de la clienta documentado: hero (AJ-06) aprobado, copy aprobado y
      AJ-01/AJ-03 aceptadas como desviación el 2026-12-11. **No hay sign-off de
      publicación de la página**: la Home no se despliega en este cierre.

## Evidencia

Fecha: 2026-12-08. Entorno B: `http://napt-next.localhost:8090` (sin cambios de red).

### Implementación

- **Tema hijo:** header/footer globales portados de Sage (`#main-header`,
  `#main-footer`), menús EN/ES con Polylang y SCSS/CSS acotado
  (`assets/css/main.css`). El header/footer no usan Theme Builder.
- **Portada:** `show_on_front=page`, `page_on_front=18`; ES por traducción
  `pll_get_post_translations(18) = {en:18, es:19}`. Sin cambiar slugs.
- **Menús:** `Main Menu EN` (38) y `Main Menu ES` (40), ítems de páginas WP
  (Home/Inicio + placeholders). `Social Networks` (42) para footer.
- **Placeholders locales:** About us 24/Nosotros 25, Services 26/Servicios 27,
  Blog 28/Blog ES 29, Videos 30/Videos ES 31, Contact 32/Contacto 33. Páginas
  publicadas solo en B local, idioma y traducción enlazados; contenido se
  reemplazará in situ.
- **Elementor:** Home 18/19 con plantilla `elementor_header_footer`, 8
  contenedores (hero, 4 bloques, galería, CTA y carrusel) y widgets nativos
  (shortcode de LayerSlider, editor de texto, imagen, botón y Slides). Sin HTML
  widget.
- **LayerSlider:** el import 6.1→9 es compatible; los fondos faltaban porque
  `backgroundId` apuntaba a adjuntos de A. Se remapearon a los adjuntos 20–23 de
  B y los 4 slides renderizan con textos, tiempos, parallax y responsive.
- **Carrusel:** widget Slides por idioma; ES fija
  “Entrenamiento personal” → “Coaching de running”; EN usa el mismo orden
  estable (A era aleatorio).
- **Formulario:** no se añadió a Home.

### Verificación

- `/` 200, `/es/inicio/` 200, `/es/` 301 → `/es/inicio/`, `/home/` 301 → `/`.
- Placeholders EN/ES 200; menús con `current-menu-item`; switcher
  EN/ES y `hreflang` correctos.
- Preview Elementor `?elementor-preview=18` y `=19` 200.
- Playwright 1440/1024/768/390/360: `overflow = 0`, 0 errores de consola,
  0 `pageerror`, 0 requests fallidos; 6/6 imágenes de galería cargadas.
- Carrusel ES: slide activo “Entrenamiento personal” en los 5 anchos; orden
  DOM no duplicado “Entrenamiento personal” → “Coaching de running”.

### Correcciones de QA (2026-12-08)

- Orden final: hero → bloques → **carrusel → galería → CTA Services**, igual
  que `template-frontpage.php:54-92`.
- Tipografía global unificada a **Open Sans + PT Sans**; kit Elementor sin
  Roboto/Roboto Slab y CSS sin “Myriad Pro”.
- Carrusel: autoplay **6000 ms**, `loop=true`, 2 bullets, inicio
  “Entrenamiento personal”.
- Switcher Polylang visible en header con banderas `ca`/`mx`; destinos
  `/` y `/es/inicio/`; sin overflow en 1440/1024/768/390/360.
- Locale: `html lang` `en-CA` / `es-MX`; hreflang correcto.
- Canonical local por entorno; meta description, OG/Twitter y JSON-LD sin
  descripción automática de Home.

### R3 — criterio del arquitecto (2026-12-08)

- **Carrusel:** heading 32 px/900/1.1/2 px/20 px en todos los anchos; párrafo
  15 px/600/21.43 px; contenido al 100% y padding 0; heading/párrafo 60% desktop
  y 90% ≤480; sección 350 px y 500 px ≤480.
- **Geometría:** galería 300 px a 768 exactos, 350 px en 390/360, 400 px a 1440.
  Bloques corregidos con la cascada de `_frontpage.scss` (padding 25 px y
  `min-height:180px` en móvil; footer con clearfix y columnas a 768).
- **Título SEO:** mismo `document.title` exacto de A en EN/ES.
- **Medición final (Δ B-A):** 768 EN 0 px total; 768 ES −2 px; 390/360 bloques
  y footer dentro de ±13 px; carrusel, galería y CTA exactos. Sin overflow,
  0 errores de consola/red en 1440/1024/768/390/360.
- No se editaron `docs/12`, `docs/06` ni el informe QA.

### R4 — geometría fuera del carrusel (2026-12-08)

- **Hero:** sin cambios. Mide 100vh exacto, copy/CTA/assets coinciden; la
  variación de glifos queda a aprobación del usuario.
- **Carrusel:** excluido; no se tocaron selectores, tipografía, orden,
  autoplay ni posición.
- **Antes/después (390 EN):** block-1 460→472, block-2 929→941,
  block-3 489→501, footer 732→744; ES queda en 555/929/479/766
  (A 556/931/481/765). **360 EN:** 523→535, 929→941, 489→501, 754→766;
  ES 555/929/479/787. **1024:** EN block-1 397→409, ES 460→429.
  **768:** EN exacto; ES −2 px. **1440:** todo exacto salvo footer −1 px.
- **Cascada de galería:** 300 px a 768, 350 px en 390/360, 400 px a 1440.
- Ajustes acotados al Home: cola EN de 12 px (equivalente al `<p>` vacío de A)
  y ancho ES 54% en 769–1199; footer con `padding-bottom:72px` en ≤767.
- Verificación: overflow 0, 0 errores de consola/red, links y previews 200.

### Verificación de cierre — 2026-12-11

Entorno: B `http://napt-next.localhost:8090`, compose up (sin rebuild). Workspace
`main` en `1e1b131`.

| Verificación | Resultado |
|---|---|
| `./scripts/smoke-test.sh http://napt-next.localhost:8090` | ✅ `Smoke test OK` (Home EN 200/98338 B; ES 200/98811 B; alias 301) |
| `/` · `/es/inicio/` · `/es/` · `/home/` | 200 · 200 · 301→`/es/inicio/` · 301→`/` |
| Logs `nginx` y `php-fpm` (`--tail=100`) | 0 errores; 0 `Fatal/Warning/Notice/Deprecated` PHP |
| PHP en HTML servido | 0 avisos PHP |
| Playwright 1440/1024/768/390 × EN/ES | overflow 0; 0 `console` error; 0 `pageerror`; 0 fallos de red |
| Secciones clave | `.napt-hero`, `.napt-block-1..4`, `.napt-gallery`, `.napt-services-cta`: 7/7 en las 8 combinaciones; `#main-header`/`#main-footer` presentes |
| Carrusel | ES `Entrenamiento personal` → `Coaching de running`, activo “Entrenamiento personal” en los 4 anchos; EN `Personal Training` → `RUNNING COACHING` |
| i18n | `hreflang` en/es, `html lang` `en-CA`/`es-MX`, canonical local por idioma |
| Imágenes | 14 por Home, 0 sin `alt`; 2 `alt=""` = banderas decorativas del switcher (data-URI) |
| Hero | 100vh (900 px en 1440×900); **aprobado por el usuario (AJ-06) el 2026-12-11** |
| `/favicon.ico` | 404 (AJ-07, excepción conocida del gate) |

### Residuales de Home — clasificación 2026-12-11

| ID | Estado | Criterio aplicado |
|---|---|---|
| AJ-01 | ✅ aceptada como desviación (2026-12-11) | Medido 2026-12-11: en **768** A 33.33 % (255.98 px; tiles 127.98/127.98/255.98) vs B 100 % (768 px; tiles 384/384/768), alto 300 px en ambos; 1440/1024 iguales; 390/360 sin delta (100 %/350 px). Aprobada por el usuario; registrada en `docs/12`. |
| AJ-02 | ⏳ pendiente de decisión | Medido 2026-12-11: familia efectiva A `Myriad Pro Regular` vs B `Open Sans`; 15 px/600/31.5 px y footer 15 px/400/21.4286 px idénticos. Delta solo de familia. |
| AJ-03 | ✅ aceptada como desviación (2026-12-11) | Medido 2026-12-11: `line-height` CTA **15.6 px** (A 18.5714 px) con 13 px/300 iguales, en los 5 viewports. Aprobada por el usuario; registrada en `docs/12`. |
| AJ-04 | ⏳ pendiente de decisión | Medido 2026-12-11: block 4 EN 1024 3→4, EN 768 4→5, EN 390/360 2→3, ES 768 4→5 líneas; resto igual. Sin recorte ni texto oculto. |
| AJ-05 | ⏳ pendiente de decisión | Medido 2026-12-11 relativo al borde inferior del hero: −1.5 px en 1440/1024/768; en 390/360 hasta −3.5/−5.5 px (ES). |
| AJ-06 | ✅ aprobado | Aprobación explícita del usuario el 2026-12-11. |
| AJ-07 | ⏸ diferido (no bloqueante) | 404 confirmado hoy; excepción única del gate de consola. |
| AJ-08 | ⏳ pendiente de decisión | `x.com` 404; no bloquea lo visual, requiere decisión de la clienta. |
| AJ-09 | ⏸ diferido | Schema SEO sin verificación en este hilo. |
| AJ-11…AJ-65 | fuera de alcance | Otras páginas; no afectan al Home. |

### Cierre de la tarea (2026-12-11)

- **Decisión del usuario (2026-12-11):** AJ-01 y AJ-03 se **aceptan como
  desviación** y el **copy del Home EN/ES se aprueba**. Con ello se cierra el
  piloto T-008.
- **Commit de verificación:** `4984bf3` (`docs(tasks): verificar Home EN/ES y
  registrar aprobación AJ-06`), workspace `main`.
- **Desviaciones aceptadas:** registradas en
  [`docs/12-paridad-visual-1a1.md`](../../docs/12-paridad-visual-1a1.md#desviaciones-aceptadas-2026-12-11)
  (AJ-01 galería en 768; AJ-03 `line-height` del CTA).
- **Medición A/B del cierre** (Playwright 1.65.2 / Chromium 158, 1440/1024/768/390/360,
  EN/ES, autoplay detenido): `overflow` 0 en los 20 casos; AJ-02 solo difiere en
  familia tipográfica; AJ-04 difiere en el wrapping de block 4 sin recorte;
  AJ-05 deriva ES de hasta −5.5 px en 390/360. Artefactos en
  `/tmp/napt-qa-t008-close/` (`measure.json`, `gallery-768-A.png`,
  `gallery-768-B.png`), fuera de Git.
- **AJ-02, AJ-04 y AJ-05 NO se aprueban en este cierre**: quedan medidos y
  pendientes de decisión (no bloquean el cierre del piloto).
- La tarea se archiva en `tasks/done/`; **el cierre es del piloto**, no una
  publicación. La Home no se despliega.

### Pendiente

- Decisión sobre AJ-02 (familia tipográfica), AJ-04 (wrapping) y AJ-05 (deriva
  ES móvil) en la fase final de ajustes.
- Revisión visual manual lado a lado contra baseline y sign-off de publicación
  de la Home por la clienta.
- Contenido real de las páginas placeholder (fuera del alcance del piloto).
