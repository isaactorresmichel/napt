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
| `/` | `/es/` |
| `/about-us/` | `/es/nosotros/` |
| `/services/` | `/es/servicios/` |
| `/videos/` | `/es/videos-es/` |
| `/contact/` | `/es/contacto/` |
| `/terms-and-conditions/` | `/es/terminos-y-condiciones/` |
| `/blog/` | `/es/blog-es/` |
| `/shop/` | `/es/tienda/` |
| Producto | Producto ES |
| `/cart/` | `/es/carrito-de-compras/` |
| `/checkout/` | `/es/caja/` |
| `/my-account/` | `/es/mi-cuenta/` |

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

---

## Proceso

1. **Baseline A**: con A corriendo e importado, capturar todas las páginas en los 4 breakpoints.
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

---

## Criterios de aceptación

- [ ] Baseline de A completo.
- [ ] Capturas de B en los 4 breakpoints.
- [ ] Diff automático generado.
- [ ] Revisión manual documentada.
- [ ] Desviaciones aprobadas.
- [ ] Sin diferencias visibles no justificadas.
