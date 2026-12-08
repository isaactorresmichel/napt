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

### Shop ES (excepción documentada)

`/es/tienda/` **no existe en A**: la página ES del Shop (ID 480) está en
borrador y sin slug, y la URL responde `404`. El baseline de A captura solo
`/shop/` (EN). No hay comparación 1:1 de Shop en ES: en B se crea la página con
`/es/tienda/` y se revisa visualmente tomando `/shop/` como referencia de
estructura. La excepción está aprobada y el script no solicita `shop-es`.

### Checkout y cuenta (estado controlado)

WooCommerce cambia el resultado según la sesión, así que estas páginas se
capturan con estado explícito y contexto aislado por página:

- **Cuenta (`account`)**: contexto **anónimo**; se siguen los redirects y se
  captura el destino final si responde `200`, registrando la URL final.
- **Checkout (`checkout`)**: se añade un producto comprable al carrito (ID 137)
  antes de navegar. Solo se guarda la captura si la URL final contiene
  `/checkout/` y el status es `200`. Si redirige al carrito u otra ruta, se
  registra el redirect y la entrada queda como **no capturada** (nunca se
  guarda como checkout).
- **Force SSL:** en A `woocommerce_force_ssl_checkout = yes`, así que
  `/checkout/` y `/my-account/` responden `302` a `https://…:8080`; A local solo
  sirve HTTP, por lo que ese destino no es navegable. El script no navega a
  HTTPS: registra `captured: false` con la razón (ver T-009).
- **Baseline aceptado:** **92 entradas** (23 páginas × 4 breakpoints) —
  **76 capturadas** y **16 no capturadas** por force SSL (checkout y cuenta
  EN/ES × 4 breakpoints). Esas 16 ausencias HTTPS están **aceptadas y
  documentadas**; el baseline no es "todas las páginas capturadas". Cualquier
  otra no captura es un fallo real (`exit 1`).

Cada ejecución deja `manifest.json` con página, breakpoint, URL solicitada, URL
final, status, capturada sí/no, causa y razón, más un `summary` con `captured`,
`notCaptured` y `failures`.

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
  137, destino final `/checkout/`). Si no se puede añadir el producto, cuenta
  como fallo real (`exit 1`).
- Exige `200` (status final tras redirects) antes de capturar cada página.
- Genera `manifest.json` con página, breakpoint, URL solicitada, URL final,
  status, capturada sí/no, causa y razón, más un `summary` (`captured`,
  `notCaptured`, `failures`, `notCapturedByForceSsl`).
- Si alguna página falla, termina con **exit code 1** y lista las fallidas. Las
  no capturadas por estado controlado (las 16 por force SSL) quedan en el
  manifiesto con su razón y no se confunden con páginas rotas.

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
| Force SSL en A bloquea checkout/cuenta | 16 ausencias HTTP→HTTPS aceptadas y documentadas; B se compara con capturas de referencia de producción cuando existan |

---

## Criterios de aceptación

- [ ] Baseline de A completo según el alcance aceptado: 92 entradas
      (23 páginas × 4 breakpoints), **76 capturadas** y **16 no capturadas**
      por force SSL (checkout/cuenta EN/ES), documentadas en `manifest.json`;
      home ES en `/es/inicio/`; `shop-es` excluida y documentada.
- [ ] Verificación del manifiesto: `summary.captured = 76`,
      `summary.notCaptured = 16`, `summary.failures = 0` y
      `summary.notCapturedByForceSsl = 16`.
- [ ] Capturas de B en los 4 breakpoints.
- [ ] Diff automático generado.
- [ ] Revisión manual documentada.
- [ ] Desviaciones aprobadas.
- [ ] Sin diferencias visibles no justificadas.
