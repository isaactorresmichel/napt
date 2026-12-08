# 12 — Paridad visual 1:1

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

La home ES canónica es **`/es/inicio/`**. `/es/` responde `301` a
`/es/inicio/` (mismo host), por lo que la captura baseline usa siempre
`/es/inicio/` y nunca la URL del alias.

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

---

## Registro de desviaciones

Formato propuesto en `docs/12-paridad-visual-1a1.md` (o un anexo):

| Página | Breakpoint | Diferencia | Causa | Estado | Aprobado |
|---|---|---|---|---|---|
| `/` | 768 | ... | ... | Abierta/Corregida/Aceptada | Sí/No |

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
