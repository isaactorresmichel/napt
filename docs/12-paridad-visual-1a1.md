# 12 — Paridad visual 1:1

> **Vigente para los criterios 1:1 A↔C (2026-12-16).** Las mediciones y
> referencias históricas a B (`napt-next`) se conservan como registro; B está
> archivado en `archived/napt-next/` (ver `docs/adr/009-archivo-b.md`).

## Definición

**1:1 = paridad visual**, no HTML idéntico. El sitio nuevo debe verse igual que el legacy en:

- Layout, anchos, espaciados y alineación.
- Tipografías, tamaños, pesos y colores.
- Imágenes, recortes y proporciones.
- Header, footer, menús y widgets.
- Formularios, botones y estados hover/focus.
- Sliders (LayerSlider).
- Páginas de WooCommerce (shop, producto, carrito, checkout, cuenta).
- Blog y videos.

El HTML interno de Elementor será distinto; lo que importa es el resultado visual.

---

## Breakpoints

- **1440 px** desktop grande.
- **1024 px** tablet horizontal / laptop.
- **768 px** tablet vertical.
- **390 px** móvil.

Si el legacy tiene breakpoints propios (Bootstrap 3: 1200/992/768/480), revisar también esos anchos en los puntos críticos.

---

## Páginas a comparar

| EN | ES |
|---|---|
| `/` | `/es/inicio/` (canónica; `/es/` es alias `301`) |
| `/about-us/` | `/es/nosotros/` |
| `/services/` | `/es/servicios/` |
| `/videos/` | `/es/videos-es/` |
| `/contact/` | `/es/contacto/` |
| `/terms-and-conditions/` | `/es/terminos-y-condiciones/` |
| `/blog/` | `/es/blog-es/` |
| `/shop/` | — (no publicada en A; objetivo de B: `/es/tienda/`) |
| Producto | Producto ES |
| `/cart/` | `/es/carrito-de-compras/` |
| `/checkout/` | `/es/caja/` |
| `/my-account/` | `/es/mi-cuenta/` |

### Home ES

La home ES canónica es **`/es/inicio/`** en A y en B. `/es/` responde `301` a
`/es/inicio/` (mismo host, en ambos entornos), por lo que las capturas y las
pruebas usan siempre `/es/inicio/` y nunca la URL del alias.

El carrusel de la home ES tiene una **excepción de orden**: A lo sirve aleatorio
(`orderby=rand`) y B lo fija en “Entrenamiento personal” → “Coaching de running”
para todos los viewports. Ver [Slider ES](#verificación-del-carrusel-es).

### Shop ES (excepción documentada)

`/es/tienda/` **no existe en A**: la página ES del Shop (ID 480) está en
borrador y sin slug, y la URL responde `404`. El baseline de A captura solo
`/shop/` (EN). No hay comparación 1:1 de Shop en ES: en B se crea la página con
`/es/tienda/` y se revisa visualmente tomando `/shop/` como referencia de
estructura. La excepción está aprobada y el script no solicita `shop-es`.

### Checkout y cuenta (estado controlado)

WooCommerce cambia el resultado según la sesión, así que estas páginas se
capturan con estado explícito y contexto aislado por página:

- **Cuenta (`account`)**: contexto **anónimo**; se sigue el redirect y se exige
  que la URL final sea la ruta canónica (`/my-account/` EN, `/es/mi-cuenta/` ES)
  con status `200`.
- **Checkout (`checkout`)**: se añade un producto comprable al carrito (ID 137)
  antes de navegar. Se exige que la URL final sea la ruta canónica
  (`/checkout/` EN, `/es/caja/` ES) con status `200`. Si redirige al carrito, a
  login u otra ruta, la entrada queda **no capturada** y es **fallo de
  aceptación** (`exit 1`).
- **Force SSL (solo local):** el snapshot de A trae
  `woocommerce_force_ssl_checkout = yes`, que manda esas rutas a
  `https://…:8080`; A local solo sirve HTTP. El baseline se ejecuta con un
  **override de la BD local** a `no` (ver
  [`07-entorno-a-legacy.md`](07-entorno-a-legacy.md)); el código y el snapshot
  de A no cambian. Si aparece un redirect HTTPS, la entrada cuenta como
  `force-ssl`, sin capturar y como fallo (el script sale con `exit 1`).
- **Baseline aceptado:** **92 entradas** (23 páginas × 4 breakpoints) —
  **92 capturadas, 0 no capturadas, 0 fallos, 0 force SSL** (2026-12-08, A en
  `2f28bb2` + override local).

Cada ejecución deja `manifest.json` con página, breakpoint, URL solicitada, URL
final, status, capturada sí/no, causa y razón, más un `summary` con `captured`,
`notCaptured`, `failures` y `notCapturedByForceSsl`.

### Slider, relacionados y formularios (comportamiento de A)

Son elementos dinámicos: la comparación 1:1 exige **determinismo**, no una
captura idéntica de un frame aleatorio.

- **Slider ES (home):** usa **Swiper** con autoplay y loop. El orden de los
  slides en A **es aleatorio en cada carga** (`orderby=rand`:
  `template-frontpage.php` llama `ServicesFrontSlider::getPostItems(..., true)` y
  `ServicesFrontSlider.php` lo traduce a `$args['orderby'] = 'rand'`). No es un
  comportamiento responsive. **B usa un orden estable: “Entrenamiento personal” →
  “Coaching de running” en todos los viewports** (1440, 1024, 768, 390), con
  “Entrenamiento personal” como slide inicial/activo, y **no reproduce la
  variación aleatoria de A** (excepción documentada, aprobada por el arquitecto).
  Para verificar, ver
  [Verificación del carrusel ES](#verificación-del-carrusel-es).
- **Productos relacionados (WooCommerce):** A los muestra **aleatorios** en
  cada carga (mismo conjunto general, orden y selección variables). No se exige
  el mismo conjunto ni el mismo orden en B: solo la misma **presentación**
  (columnas, tamaños, tipografía, botones y espaciados). Se documenta la
  variabilidad y se compara con la referencia de A.
- **Formularios (Ninja Forms en A):** EN con placeholders `name`, `email`,
  `message`; ES con `Nombre`, `E-mail`, `Mensaje`; **sin labels visibles**. En
  B (Elementor Pro Form) se mantienen los placeholders indicados y se añaden
  labels accesibles **visualmente ocultos** (asociación `for`/`id` o
  `aria-label`), para no alterar el diseño.

#### Verificación del carrusel ES

El carrusel se verifica **por título e índice**, nunca por la captura de un frame
arbitrario:

1. **Registrar el orden del DOM antes de manipular**: títulos y
   `data-swiper-slide-index` de los `.swiper-slide` **no duplicados** (excluir
   `.swiper-slide-duplicate`), más `realIndex`, `activeIndex` y `animating`.
2. **Detener el autoplay** (`swiper.autoplay.stop()`).
3. **Seleccionar cada slide por título**, no por posición.
4. **Ir al slide con `slideToLoop(index, 0, false)`**, usando el índice real del
   slide encontrado.
5. **Esperar `realIndex === index` y `animating === false`**, y confirmar que el
   título visible del slide activo es el buscado.
6. **Comparar la presentación** (texto, tipografía, tamaños, imágenes) de cada
   slide por título; el orden esperado en B es Entrenamiento personal → Coaching
   de running en los 4 breakpoints.

El baseline de A sirve como referencia de layout/estilos, pero **sus capturas de
home son una muestra del orden aleatorio de A**: no se usan como oráculo de orden
ni de slide activo.

---

## Herramientas

- **Playwright** (Node 24 disponible) para capturas automatizadas.
- **pixelmatch** para diff pixel a pixel.
- Revisión manual lado a lado.
- Capturas guardadas por página, idioma y breakpoint.

Script inicial:

```bash
npm install
npx playwright install chromium
node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 docs/visual-baseline
```

El script:

- Usa `/es/inicio/` como home ES (no `/es/`, que es `301`).
- Excluye `shop-es` (`/es/tienda/` es `404` en A; ver excepción).
- Controla el estado de cuenta (anónimo) y checkout (carrito con el producto
  137) y valida la **ruta canónica** de cada una: `/checkout/` y
  `/my-account/` (EN), `/es/caja/` y `/es/mi-cuenta/` (ES). Si no se puede
  añadir el producto, es fallo real (`exit 1`).
- Exige `200` (status final tras redirects) antes de capturar cada página.
- Genera `manifest.json` con página, breakpoint, URL solicitada, URL final,
  status, capturada sí/no, causa y razón, más un `summary` (`captured`,
  `notCaptured`, `failures`, `notCapturedByForceSsl`).
- Trata **cualquier entrada no capturada** (force SSL, redirect a
  carrito/login, error de red o status distinto de 200) como **fallo de
  aceptación**: termina con **exit code 1** y lista las entradas. Un baseline
  válido es `92/92`, con `notCaptured = 0`, `failures = 0` y
  `notCapturedByForceSsl = 0`.

---

## Proceso

1. **Baseline A**: con A corriendo e importado, capturar el alcance aceptado (23 páginas × 4 breakpoints = 92 entradas) en los 4 breakpoints. Antes, `./scripts/smoke-test.sh http://napt-legacy.localhost:8080` debe pasar en verde (garantiza HTML sin avisos y redirects correctos).
2. **Construir B** página por página.
3. **Captura B** en los mismos breakpoints.
4. **Diff automático** + revisión manual.
5. **Documentar desviaciones**:
   - Captura A vs B.
   - Breakpoint.
   - Causa (markup, CSS, fuente, imagen, Elementor, Woo).
   - ¿Se puede corregir? Sí/No.
   - Decisión y aprobación.
6. **Iterar** hasta que no haya diferencias visibles.
7. Si algo no se puede igualar sin un hack, se documenta y se aprueba.

---

## Tolerancia

- Sin diferencias visibles en layout, tipografía, colores e imágenes.
- Diferencias inevitables por render de fuentes/subpíxeles se documentan.
- No se aceptan diferencias de estructura, tamaños, márgenes o elementos faltantes.
- Cualquier cambio de diseño debe ser aprobado; no se rediseña.

### Política de tolerancia de la ola 2 (2026-12-12)

Vigente para las páginas corporativas de T-010:

- **Deltas ≤5 CSS px** por región y viewport se **documentan en la evidencia** y
  **no bloquean el cierre**.
- **Excepción:** un delta ≤5 px **sí bloquea** si cambia saltos de línea, recorta
  contenido, provoca overflow o altera la estructura (orden, columnas, elementos
  faltantes).
- **Deltas >5 px** se corrigen o quedan registrados como bloqueo/decisión; no se
  aprueban en silencio.
- La medición de referencia de T-010 se ejecuta con **recursos externos
  bloqueados** (Google Fonts, YouTube), igual que el baseline que originó los
  residuales. Así A y B renderizan con la misma pila local y la comparación es
  determinista entre corridas.
- **Protocolo de dos pasadas (NF-7):** la pasada determinista (externos
  bloqueados) mide geometría fina y se repite entre corridas; la pasada de
  **red real** (sin bloquear Google Fonts/YouTube) valida la carga de fuentes y
  el wrapping. Ambas se registran y el cierre exige que la red real no cambie
  líneas ni supere la tolerancia.
- **NF-7 resuelto (2026-12-12):** B encola solo `Open Sans:300` + `PT Sans:400`,
  igual que A. El kit de Elementor mantiene los pesos declarativos 400/600/700
  (negrita sintética sobre la única cara 300, como A) y **no** añade peticiones
  de Google Fonts.

---

## Registro de desviaciones

Formato propuesto en `docs/12-paridad-visual-1a1.md` (o un anexo):

| Página | Breakpoint | Diferencia | Causa | Estado | Aprobado |
|---|---|---|---|---|---|
| `/` | 768 | ... | ... | Abierta/Corregida/Aceptada | Sí/No |

### Ola 2 — corporativas (medición final 2026-12-12)

Medición A vs B sobre `napt-next` `d0bbf37` y workspace `f97f725` + commit de cierre de T-010, en 1440/1024/768/390, EN/ES. La pasada determinista
bloquea recursos externos; la pasada de red real se registra en la sección
NF-7. Evidencia completa en
[`qa/evidencia/T-010/2026-12-12-b-ola2/`](qa/evidencia/T-010/2026-12-12-b-ola2/).
Las filas AJ-11…AJ-65 quedan resueltas o aceptadas ≤5 px; **NF-7 resuelto**, sin
bloqueos abiertos.

| Página | Resultado final | Estado |
|---|---|---|
| About EN/ES | `contentTop`/`textTop`/imágenes 0 px; media 350 px con `cover`/`50% 0%`; H1 Δy 0. | **Corregido** (G1/G2) |
| Contact EN/ES | header/H1/banda/footer 0; panel +3 px; formulario −1.36 px; textarea +5 px; botón 0 (103.80/99.70 px). | **Corregido**; +3 y +5 aceptados ≤5 (G3/G4) |
| Blog / Videos EN | header/H1/contenido 0; separación de tarjetas 0 (1440 y 390); tarjeta 0; grid Videos 970 px a 1024; paginación igual a A. | **Corregido** (G1/G3/G5) |
| Blog ES | A no lista artículos; B muestra las traducciones 156/157 (T-012). No comparable 1:1. | **Aprobado** (NF-3) |
| Terms EN/ES | `page-header` a ancho completo, padding 15/9.5 y borde; H1 Δy 0; canonical de T-012. | **Corregido** (G5); AJ-65 diferido a T-020 |

**Residuales aceptados (≤5 px):** AJ-37/AJ-38 (+3 px, móvil), AJ-41
(textarea +5 px), AJ-43/AJ-44/AJ-45 (+3 px). **No aceptados:** ninguno dentro del
protocolo determinista. **Bloqueos abiertos:** ninguno; NF-7 resuelto (ver abajo).

**Hallazgos nuevos (2026-12-12):**

| Ref | Página | Medición | Estado |
|---|---|---|---|
| NF-1 | Videos 1024 | grid A 970 px (x27) vs B 1024 px (x0); Δw +54, Δx −27. | **Corregido**: contenedor 970 px en 992–1199, Δ0. |
| NF-2 | About/Contact/Videos/Blog/Terms | widgets en Open Sans vs pila con Myriad de A. | **Corregido** con la pila de A en los namespaces de página. |
| NF-3 | Blog ES | A `/es/blog-es/` no lista artículos; B 2 tarjetas. | **Aprobado** (estructura ES de T-012). |
| NF-4 | Videos/Blog `<title>` | EN/ES idénticos (también en A). | **Abierto, no bloqueante**: paridad con A; mejora SEO pendiente de decisión. |
| NF-5 | Header global 768 | A 340 px vs B 275.69 px (Δ −64.31). | **Corregido**: ítems de menú a 50 px (340 px). |
| NF-6 | Footer 1024 | A 598.2 px vs B 575.78 px (Δ −22.42). | **Corregido**: padding de columna 15 px; Δ −1. |
| NF-7 | About/Blog/Contact/Home con Google Fonts reales | A carga `Open Sans:300`; B `300–900`. Con red, B usaba 400/700 reales y añadía líneas (About contentTop +21.42 px; Blog +21.42 px). **Corregido:** B encola solo `Open Sans:300` + `PT Sans:400`; red real 2026-12-12: 0 px y mismas líneas en About/Contact/Blog/Videos/Terms; block 4 del Home 10/10. | **Resuelto** (2026-12-12) |


### NF-7 — carga de fuentes (resuelto 2026-12-12)

**Cambio aplicado:** `functions.php` encola
`https://fonts.googleapis.com/css?family=Open+Sans:300%7CPT+Sans:400&display=swap`.
El kit de Elementor conserva `system_typography` con pesos 400/600/700, pero son
declaraciones CSS sobre la única cara 300 (negrita sintética); no generan
peticiones a Google Fonts. El único `<link>` de fuentes del sitio es
`napt-fonts-css`.

**Protocolo de dos pasadas:**

1. **Determinista:** bloqueo de `fonts.googleapis.com`, `fonts.gstatic.com` y
   YouTube; se usa para geometría fina entre corridas.
2. **Red real:** sin bloqueos, `document.fonts.ready`; valida la carga real y el
   wrapping. Se registran las peticiones de fuentes y `document.fonts.check()`.

**Medición con red real (A vs B, 2026-12-12):**

| Página | Δ `contentTop` (máx.) | Líneas A/B (390/768/1024/1440) | Estado |
|---|---|---|---|
| About EN | 0 | 36/36 · 22/22 · 29/29 · 25/25 | ✅ |
| About ES | 0 | 41/41 · 23/23 · 31/31 · 28/28 | ✅ |
| Contact EN | 0 | 7/7 · 7/7 · 6/6 · 6/6 | ✅ |
| Contact ES | 0 | 7/7 · 7/7 · 6/6 · 6/6 | ✅ |
| Blog EN | 0 | 7/7 · 4/4 · 6/6 · 5/5 | ✅ |
| Blog ES | 0 | N/A (A no lista artículos; NF-3) | ✅ aprobado |
| Videos EN/ES | 0 | 18/18 · 18/18 · 12/12 · 12/12 | ✅ |
| Terms EN/ES | 0 | 0/0 (solo H1 en ambos) | ✅ |
| Home (block 4) | −1.5; ES 390 −5.5 (AJ-05 aceptada) | EN 4/4 · 7/7 · 5/5 · 4/4; ES 5/5 · 8/8 · 6/6 · 4/4 | ✅ AJ-04 |

- **Red de B:** solo `https://fonts.googleapis.com/css?family=Open+Sans:300%7CPT+Sans:400&display=swap`
  y el woff2 de Open Sans 300 (más Roboto de los iframes de YouTube en Videos).
  Cero peticiones de Elementor o de pesos 400/700 de Open Sans.
- **`document.fonts.check('300 15px "Open Sans"')`:** `true` en B.
- **Home:** el bloque central del block 4 conserva un desfase vertical del logo
  (A usa un `::before` de altura fluida y un divisor de 1 px; B fija 100 px y
  oculta el divisor), ajeno a NF-7 y fuera del alcance de T-010. El wrapping del
  párrafo sí queda igual a A en los 10 casos EN/ES × 360/390/768/1024/1440.


---

## Registro de desviaciones — Ola 3 (tienda, 2026-12-12)

Medición con `scripts/visual-qa-woo.mjs` (A vs B, 1440/1024/768/390, EN/ES):
40/40 capturas de B, `failures=0`, `consoleErrors=0`, sin overflow horizontal.
Evidencia en
[`qa/evidencia/T-011/2026-12-12-b-plantillas/`](qa/evidencia/T-011/2026-12-12-b-plantillas/).

| Página | Resultado | Estado |
|---|---|---|
| Shop (`/shop/`, `/es/tienda/`) | `page-header`, `main`, footer Δ ≤ 0.5 px (ES 390 +21.9 solo por longitud del texto ES del footer) | **Corregido** (ancho completo como A) |
| Producto | Título, precio, tabs y panel 0 px; carrito lateral, relacionados y bloque inferior dependen de PayPal Express (T-019) y de relacionados aleatorios | **Diferido T-019** + relacionados aceptados |
| Carrito | Tabla, filas y cabecera 0 px; totales 122 px más bajos que A por el botón PayPal Express del carrito | **Diferido T-019**; etiqueta `Total` restaurada |
| Checkout | Formulario, campos opcionales y `Your order` Δ ≤ 6 px; falta la sección de pago (sin pasarelas) | **Diferido T-019** |
| Cuenta | Login 0 px; footer Δ 1.5 px | **Corregido** |

Notas:

- A no publica shop ES (`/es/tienda/` = `404`); B se compara con `/shop/`
  (excepción ya aprobada arriba).
- A renderiza PayPal Express (plugin antiguo) en producto y carrito; B usará
  PayPal Payments. Esas diferencias se cierran en T-019 y se vuelven a medir.
- `main` se compara por su **caja de contenido**: A usa `margin-top` en el
  wrapper y B `padding-top` en `main`; el contenido coincide.
- Relacionados de WooCommerce en A son aleatorios (`orderby=rand`): solo se
  compara la presentación de la tarjeta, no el conjunto ni la altura total.

### Aprobación de desviaciones (usuario, 2026-12-12)

El usuario **aceptó el 2026-12-12** las desviaciones residuales de la ola 3 con
su medición, incluidas las de **hasta 13.5 px**, y aprobó cerrar el QA con ellas:

| Medición aceptada | Caso | Causa |
|---|---|---|
| +6 px | fila de la tabla del carrito en 768/390 (`cartForm`/`cartTable`) | tabla responsive de Woo 11 |
| +13.5 px | posición del bloque de totales en 390 (`totalsTable`) | cross-sells aleatorios de A (más altos) desplazan el bloque |
| +21.9 px | footer ES de `/es/tienda/` a 390 frente a `/shop/` EN | se compara contra EN por la excepción de shop ES; el footer ES difiere por longitud de texto |
| Δ ≤ 1.5 px | cuenta, carrito, cabeceras y `page-header` | — |
| Caja `main` (41–207 px de alto, 0 px de ancho/x) | carrito, cuenta, checkout ≤768 | A usa `margin-top` en el wrapper y B `padding-top` en `main`; el contenido coincide |

Las diferencias de **pago** (PayPal Express en producto/carrito y métodos en
checkout) **no** se aceptan aquí: siguen delegadas a T-019 y se volverán a medir.

---

## Riesgos

| Riesgo | Mitigación |
|---|---|
| Bootstrap 3 del legacy choca con Elementor | Scopear CSS y cargar solo lo necesario |
| Elementor añade wrappers y estilos | Reset/override en tema hijo |
| Fuentes no idénticas | Usar la misma familia o fallback documentado |
| Imágenes con recortes distintos | Mismos tamaños/objetos; revisar `object-fit` |
| WooCommerce actual cambia markup | Plantillas del tema hijo + CSS |
| LayerSlider 6.1 vs 9.0 | Importar o reconstruir con los mismos assets |
| Responsive distinto | Probar 4 breakpoints y ajustar |
| `/es/tienda/` no existe en A | Baseline solo de `/shop/`; en B se crea `/es/tienda/` y se compara contra `/shop/` |
| Force SSL en A bloquea checkout/cuenta | Override **solo local** de `woocommerce_force_ssl_checkout` a `no` en la BD importada (el snapshot de A no cambia); baseline 92/92 |
| Slider con autoplay aleatorio | Autoplay detenido y estado estable antes de capturar; en B, orden fijo “Entrenamiento personal” → “Coaching de running” (A usa `orderby=rand`; excepción documentada) |
| Relacionados aleatorios en WooCommerce | No exigir mismo conjunto/orden; comparar solo presentación |

---

## Criterios de aceptación

- [ ] Baseline de A completo según el alcance aceptado: 92 entradas
      (23 páginas × 4 breakpoints) con **92 capturadas**, `notCaptured = 0`,
      `failures = 0` y `notCapturedByForceSsl = 0`, documentadas en
      `manifest.json`; home ES en `/es/inicio/`; `shop-es` excluida y
      documentada.
- [ ] Capturas de B en los 4 breakpoints.
- [ ] Sin scroll horizontal a 390 px en las homes EN/ES (`scrollWidth` =
      `innerWidth`); el fix de `box-sizing` del tema hijo está en
      `web/app/themes/hello-elementor-napt/assets/css/main.css`.
- [ ] Carrusel ES verificado por título/índice en los 4 breakpoints: orden estable
      “Entrenamiento personal” → “Coaching de running”, sin reproducir la
      aleatoriedad de A.
- [ ] Diff automático generado.
- [ ] Revisión manual documentada.
- [ ] Desviaciones aprobadas.
- [ ] Sin diferencias visibles no justificadas.

---

## Ajustes finales del Home (2026-12-08)

La revisión del Home de esta fase **se cerró por decisión del usuario**
(2026-12-08) y sus residuales se trasladan a una **fase final de ajustes**.
Detalle completo, evidencia y responsables en
[`15-ajustes-finales.md`](15-ajustes-finales.md).

**“Diferido” no significa “corregido”:** el Home **no queda listo para
publicación**; los pendientes siguen abiertos hasta resolverse o aprobarse.

**Cierre de la fase de revisión:** cerrada por dictamen del arquitecto el
2026-12-08 (no se reabre QA R4). AJ-10 queda **verificado y aprobado**; AJ-01,
AJ-03 y AJ-05 se **aceptan como desviación** y AJ-06 queda **aprobado**
(2026-12-11); **AJ-02 y AJ-04 quedan resueltos** el 2026-12-11 con la pila
tipográfica de A y la medición del block 4; AJ-07, AJ-08 y AJ-09 permanecen
diferidos.

### Gate de consola

- **Cero `pageerror`.**
- **Cero errores JS** en consola.
- **Cero fallos de recursos de página.**
- **Única excepción conocida y diferida:** el `404` de `/favicon.ico` (AJ-07),
  presente también en A.
- **Ningún otro `404` queda excluido** por esta excepción.

### Excepción aprobada: carrusel `#personal-training`

- **Aprobado por el usuario** y **excluido** de revisiones, pixelmatch y
  correcciones.
- **No modificar** su `line-height` de **31.5 px**, su offset ni su estilo.
- Solo se usa su borde inferior como origen de medida para galería, CTA y
  footer; su autoplay se detiene durante la medición.

Esta excepción es independiente de la [excepción de orden del carrusel
ES](#verificación-del-carrusel-es) ya documentada.

### Desviaciones aceptadas (2026-12-11)

Desviaciones 1:1 **aprobadas por el usuario el 2026-12-11**. No se corrigen en
la fase final y quedan fuera del gate de geometría ±2 CSS px. Medición propia de
ese día con Playwright **1.65.2** / Chromium **158.0.8127.108** en 1440/1024/768/390/360,
A `http://napt-legacy.localhost:8080` vs B `http://napt-next.localhost:8090`,
autoplay detenido y `document.fonts.ready` esperado antes de medir.

| ID | Página / breakpoint | Diferencia medida (B vs A) | Causa / efecto visual | Estado | Aprobado |
|---|---|---|---|---|---|
| AJ-01 | Home EN/ES · galería · **768** | Parte 1 de la galería: A **33.33 % (255.98 px)**, B **100 % (768 px)**. Tiles: A **127.98 / 127.98 / 255.98 px**, B **384 / 384 / 768 px**. Alto de la sección **300 px** en ambos. En **1440/1024** A y B coinciden (33.33 %); en **390/360** ambos al **100 % (350 px)** con `background-position` del tercer tile idéntico (`50 % 100 %`), sin delta medible. | A oculta `.part` 2 y 3 en 768/390/360 y deja la primera parte al 33.33 % en 768, con ~66 % del ancho vacío; B extiende la primera parte al 100 %. Efecto: en 768 la galería llena el ancho y cada tile **triplica** su ancho en px; composición (3 tiles), assets y orden se conservan. | **Aceptada como desviación** (no se corrige) | Sí — usuario, 2026-12-11 |
| AJ-03 | Home EN/ES · CTA `.napt-services-cta .elementor-button` · 1440/1024/768/390/360 | `line-height`: A **18.5714 px** (`1.428571429` × 13 px) vs B **15.6 px**. `font-size` **13 px** y `font-weight` **300** iguales en ambos. Alto de la sección CTA **190 px** idéntico en A y B. | El botón CTA de B es **2.97 px más bajo** (caja de línea) con el mismo texto, color y padding. No cambia el alto de la sección; la posición hereda la deriva de AJ-05. | **Aceptada como desviación** (no se corrige) | Sí — usuario, 2026-12-11 |
| AJ-05 | Home ES · blocks 2–4 · 1440/1024/768/390/360 | Posición relativa al borde inferior del hero (B − A): **−1.5 px** en 1440/1024/768; en **390/360**: block 2 fin **−3.5 px**, block 3 inicio **−3.5 px** y fin **−5.5 px**, block 4 **−5.5 px**. EN dentro de ±1.5 px. | Deriva vertical acumulada de la columna ES por las diferencias de wrapping de los blocks 2–4; no cambia el contenido, el orden ni los assets. | **Aceptada como desviación** (no se corrige) | Sí — usuario, 2026-12-11 |

> Medición: `/tmp/napt-qa-t008-close/measure.json` y `gallery-768-A.png` /
> `gallery-768-B.png` (fuera de Git). Los valores de esta tabla **sustituyen** a
> los de QA R4 para AJ-01/AJ-03; en 390/360 ya no hay delta de galería. AJ-05 se
> remedió el 2026-12-11 con el mismo método (borde inferior del hero) y conserva
> los valores registrados en [`docs/15`](15-ajustes-finales.md).

### Residuales del Home (AJ-01 a AJ-06)

| ID | Región | Hallazgo / Δ | Clasificación | Estado |
|---|---|---|---|---|
| AJ-01 | Galería | 768: A parte 1 33.33 %/255.98 px vs B 100 %/768 px (tiles 127.98/127.98/255.98 vs 384/384/768); 390/360 sin delta (100 %/350 px). | Aceptada como desviación | ✅ aceptada (2026-12-11) |
| AJ-02 | Tipografía blocks 1–4, CTA y footer | **Resuelto 2026-12-11:** `body` y `h1–h6` de B declaran `"Myriad Pro Regular", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`, la pila de A (A declara literalmente `"Myriad Pro Regular"` primero). Sin `@font-face` ni archivos de fuente; desde NF-7 el enqueue carga solo `Open Sans:300` + `PT Sans:400`. Tamaño 15 px, peso 600 y `line-height` 31.5 px iguales; footer 15 px/400/21.4286 px igual. | Resuelto | ✅ resuelto (2026-12-11) |
| AJ-03 | CTA | `line-height` A 18.5714 px vs B 15.6 px (13 px/300 iguales). Selector `.napt-services-cta .elementor-button`. | Aceptada como desviación | ✅ aceptada (2026-12-11) |
| AJ-04 | Wrapping | Block 4: mismo número de líneas que A en los 10 casos EN/ES × viewport (tabla abajo). **Re-medido 2026-12-12 con red real** tras NF-7: se retiraron `width: 102 %` y `font-size: 14.9 px`, ya innecesarios; A y B comparten ancho (437/305/224/370/342 px) y líneas. Sin recorte ni texto oculto; 0 overflow. | Resuelto | ✅ resuelto (2026-12-12) |
| AJ-05 | Blocks 2–4 ES | Relativo al borde inferior del hero: −1.5 px en 1440/1024/768; en 390/360 hasta **−3.5 / −5.5 px**. | Aceptada como desviación | ✅ aceptada (2026-12-11) |
| AJ-06 | Hero | “Now Accepting clients!”: A 58.5 vs B 54 px (1440); A 19.0125 vs B 17.55 px (390). | Aprobación del usuario | ✅ aprobado (2026-12-11) |

#### Medición AJ-02/AJ-04 (2026-12-11)

Playwright **1.65.2** / Chromium **158.0.8127.108**, A vs B, `document.fonts.ready`
y autoplay detenido. Líneas del párrafo completo del block 4 medidas con
`Range.getClientRects()` agrupando cajas por línea (>2 px de tolerancia); los
valores absolutos del registro previo (3/4/2) usaban otro criterio y quedan
sustituidos por esta medición homogénea A/B.

| Viewport | EN A | EN B | ES A | ES B |
|---|---|---|---|---|
| 1440 | 4 | 4 | 4 | 4 |
| 1024 | 5 | 5 | 6 | 6 |
| 768 | 7 | 7 | 8 | 8 |
| 390 | 4 | 4 | 5 | 5 |
| 360 | 5 | 5 | 5 | 5 |

- Antes del ajuste B tenía **+1 línea** en EN 1024/768/390 y ES 1440/768/360.
- Corrección original (2026-12-11): `width: 102 %` en el párrafo del block 4
  (>480 px) y `width: 100 %` + `font-size: 14.9 px` (≤480 px).
- **Re-medición 2026-12-12 (NF-7, red real):** al cargar B solo
  `Open Sans:300`, las compensaciones de ancho y cuerpo dejaron de ser válidas y
  se retiraron. El párrafo vuelve al ancho de A (`95 %` y 15 px) y rompe en las
  mismas líneas en 10/10 casos; `scrollWidth === clientWidth` y
  `document.scrollWidth === innerWidth` en todos.
- Verificación: `scrollWidth`/`clientWidth` sin recorte, tinta del texto dentro
  del viewport y `document.scrollWidth === innerWidth` en los 10 casos.

#### Nota sobre la pila tipográfica (AJ-02)

- B declara `"Myriad Pro Regular", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`
  en `body` y `h1–h6`, **sin** `@font-face` ni archivos de fuente.
- A declara literalmente `"Myriad Pro Regular"` como primera familia. Ninguno de
  los dos sirve Myriad: si el visitante tiene Myriad instalada, el navegador
  resuelve la familia y la muestra; si no, cae en **Open Sans**. El pixel-diff
  depende de las fuentes instaladas en cada máquina y no es estable entre
  equipos.
- El kit de Elementor (`post-4`, tipografías `primary/secondary/text/accent`)
  se alineó el 2026-12-11 a la misma pila: `typography_font_family` pasó de
  `Open Sans` a `"Myriad Pro Regular", "Open Sans", "PT Sans", Helvetica, Arial, sans-serif`
  en las 4 tipografías globales, sin tocar tamaño, peso, color ni interlineado.
  Elementor envuelve el valor en comillas (`font-family:""Myriad Pro Regular", …`),
  por lo que esa declaración del kit es inválida y los widgets caen en la pila de
  `body` del tema, que es idéntica. Verificado: widget Elementor, botón y
  `.ls-wp-container` computan la pila completa; sin cambios de layout.

#### Decisión A: pila del kit (2026-12-11)

Se **mantiene la pila completa** en el kit aunque el CSS emitido sea inválido: el quirk es
que Elementor aplica `font-family: "{{VALUE}}"` a cada tipografía global, así que una pila
completa queda entrecomillada y el navegador descarta la declaración. Consecuencia
esperada: los widgets heredan la pila de `body`, que es idéntica, y el resultado es
correcto con o sin Myriad instalada; además la decisión sigue siendo válida si una versión
futura de Elementor deja de entrecomillar. Se descarta guardar solo `Myriad Pro Regular`
porque perdería el fallback: sin Myriad en la máquina del visitante caería en la fuente por
defecto del navegador en vez de Open Sans. Commits: `1a5d6b5` (napt-next, kit) y `deedb16`
(workspace, documentación).

### Pendientes funcionales y de verificación (AJ-07 a AJ-10)

| ID | Punto | Estado |
|---|---|---|
| AJ-07 | `/favicon.ico` 404 en A y B | **Diferido, no bloqueante.** Servir favicon de marca en B; no replicar el defecto de A. Única excepción del gate de consola (ver arriba); ningún otro 404 queda excluido. |
| AJ-08 | Enlace social `x.com` 404 (FB/YouTube 200) | Requiere decisión de la clienta (URL vigente o retirar); no inventar destino. Diferido. |
| AJ-09 | Schema SEO | Verificación separada; no bloquea la revisión visual. Diferido. |
| AJ-10 | Accesibilidad del switcher | **Verificado y aprobado** (2026-12-08). B `1c7e81e0c7a3ef985c8d4eae46f864664cc3583d`; workspace `0fdc5a994b9707fb9d68a672c86ce44754938214`. Evidencia `/tmp/napt-qa-switcher-r2/` (`report.md`, `aj10-r2.json`, `network-check.json`, `geometry-vs-r4.csv`, `header-and-switcher.csv`). Nombres accesibles exactos “English”/“Español”; Tab, foco y Enter correctos; label visualmente oculto; header sin cambios; geometría vs R4 con **0 px** en las 10 combinaciones idioma × viewport. |

### Criterio de cierre de la fase final

- Medición por **sección y viewport**: EN/ES en 1440/1024/768/390/360.
- **Carrusel excluido**; **hero incluido** con tolerancia solo tipográfica y
  aprobación del usuario.
- **Sin umbral global de pixelmatch:** diffs por región y revisión manual.
- Capturas y diffs **fuera de Git**; conservarlos en almacenamiento accesible y
  controlado. La ruta, qué se versiona (`report.md` y `manifest.json`) y el
  límite de `/tmp` están en
  [`docs/qa/evidencia/README.md`](qa/evidencia/README.md).
- Geometría **±2 CSS px** fuera del carrusel, wrapping completo y legible,
  assets correctos, sin overflow ni errores.
