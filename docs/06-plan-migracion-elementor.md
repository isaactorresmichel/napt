# 06 — Plan de migración a Elementor Pro

> **Diferido / congelado (2026-12-13).** El plan B con Elementor Pro queda pausado;
> la vía activa es el Plan C (GeneratePress free + tema hijo + Gutenberg), documentado
> en [`19-plan-c.html`](19-plan-c.html). Este documento se conserva como referencia
> histórica y no guía cambios nuevos.

## Principio

La migración es **reconstrucción asistida con paridad visual 1:1**, no conversión automática:

- No hay shortcodes de WPBakery en la BD.
- El contenido está en HTML de Gutenberg/HTML clásico.
- Los sliders son LayerSlider/MasterSlider; **LayerSlider se conserva** para el 1:1.
- Elementor Pro se usa para el contenido de las páginas y los formularios.
- El header/footer, blog, videos y WooCommerce se portan al **tema hijo**, no a Theme Builder.

La fuente de verdad visual es el tema legacy:

```text
public/content/themes/napt/src/scss/
├── common/_variables.scss
├── common/_global.scss
├── layouts/_header.scss
├── layouts/_footer.scss
├── layouts/_frontpage.scss
├── layouts/_pages.scss
├── layouts/_woocommerce.scss
├── components/_forms.scss
└── components/_buttons.scss
```

---

## Arquitectura de B

| Capa | Herramienta |
|---|---|
| Header/footer | Tema hijo `hello-elementor-napt` (PHP + SCSS portado) |
| Blog, videos, WooCommerce | Plantillas del tema hijo, portadas del legacy |
| Contenido de páginas | Elementor Pro (contenedores + widgets + CSS) |
| Formularios | Elementor Pro Form + CSS |
| Sliders | LayerSlider 9.0.2 |
| Idiomas | Polylang Pro + Polylang for WooCommerce + Connect Polylang for Elementor |
| Estilos globales | SCSS del tema hijo + kit de Elementor alineado al legacy |

**No se usa Elementor Theme Builder** para header/footer/plantillas globales. Razones en [ADR-005](adr/005-tema-hijo-vs-theme-builder.md).

---

## Sistema de diseño

Extraer del legacy y fijar en el tema hijo + Elementor:

- **Colores:** rojo `#de3e3e`, gris `#56585b`, gris claro `#aaafb3`, blanco, negro.
- **Tipografías:** las del legacy (Helvetica/Arial) o la misma familia disponible.
- **Anchos:** contenedor de 1200 px, gutters de Bootstrap 3.
- **Botones:** tamaños, padding y hover del legacy.
- **Formularios:** inputs con solo borde inferior, labels arriba, botón rojo.
- **Breakpoints:** 1440, 1200, 992, 768, 480 (los del legacy).
- **Imágenes:** mismas fotos de 2017, optimizadas a WebP/AVIF sin cambiar el encuadre.

---

## Inventario y olas

### Ola 0 — Base

1. B limpio (T-006) e instalación (T-007).
2. Tema hijo con header/footer y SCSS base.
3. Polylang EN/ES, menús, Elementor Pro, LayerSlider, WooCommerce.
4. Página esqueleto y kit de diseño.
5. Baseline visual de A (T-009).

### Ola 1 — Piloto

- **Home EN** (`/`) y **Home ES** (`/es/inicio/`; `/es/` es alias `301`).
- Hero con LayerSlider.
- Secciones de servicios, CTA y footer.
- Comparación 1:1 y aprobación de la clienta.
- Ajustar el sistema de diseño antes de escalar.

### Ola 2 — Corporativas

| EN | ES |
|---|---|
| `/about-us/` | `/es/nosotros/` |
| `/contact/` | `/es/contacto/` |
| `/videos/` | `/es/videos-es/` |
| `/terms-and-conditions/` | `/es/terminos-y-condiciones/` |
| `/blog/` | `/es/blog-es/` |

**Videos EN/ES — cerrado (2026-12-09).** Páginas `/videos/` y `/es/videos-es/`
(IDs 30/31 en B) con `template-videos.php`; CPT `videos` (`public=false`, sin
rewrite) con 9 entradas y orden por fecha descendente. Listado: 6 en la página 1
con patrón `1,2,3,1,3,2` y 3 en la página 2 con `1,2,3`, en EN y ES. Los iframes
llenan el 100 % de la tarjeta en 1440/1024/768/390/360 (el `[embed]` de
`wpautop` se corrige con CSS acotado). Los singles `/videos/<slug>/` y
`/es/videos-es/<slug>/` son **404 intencional** por paridad con A (ver
[`09-mapa-urls-y-redirects.md`](09-mapa-urls-y-redirects.md)). Sin regresión en
Home, About ni Contact. Queda pendiente el QA visual final de Videos.

### Ola 3 — Tienda

- 33 productos EN/ES con precios actuales.
- Shop, producto, carrito, checkout, mi cuenta.
- **Services EN/ES** (`/services/`, `/es/servicios/`): en A **no es una landing
  de Elementor**. `/services/` es la **página de tienda** de WooCommerce
  (`woocommerce_shop_page_id = 30`) y se renderiza con el **archivo de
  categorías de producto** (filas alternadas imagen/texto, badge PayPal y
  sidebar con menú, categorías y carrito); `/es/servicios/` (475) está vacía y
  solo muestra el H1. Se construye con la **plantilla de archivo Woo del tema
  hijo** cuando existan categorías/productos, no con contenido estático.
  Decisión de arquitectura (2026-12-08): diferida a esta ola.
- Plantillas Woo del tema hijo para 1:1.
- PayPal sandbox y luego live.
- Sin pedidos históricos.

### Ola 4 — Cierre

- Redirects 301.
- SEO (Rank Math), sitemap, robots, Search Console.
- QA visual y funcional.
- Performance (WP Rocket).

---

## Formularios

- Recrear los 2 formularios con **Elementor Pro Form**.
- Campos: Nombre, Correo, Mensaje, Enviar.
- Labels ES corregidos; EN se mantiene.
- Estilo 1:1: labels arriba, inputs con borde inferior, botón rojo.
- Sin importar los 91 envíos históricos.
- Antispam: honeypot/reCAPTCHA de Elementor Pro.
- Prueba con Mailpit en local y Resend/SMTP en staging.

---

## Sliders

1. En A, exportar los 2 sliders de LayerSlider.
2. En B, instalar **LayerSlider 9.0.2** e importar.
3. Verificar imágenes, textos, tiempos, parallax y responsive.
4. Si el formato 6.1 → 9.0 no es compatible, reconstruir con los mismos assets.
5. Insertar en Elementor con shortcode/widget.

---

## Medios

- Copiar solo los medios usados (29 adjuntos + imágenes de sliders).
- Optimizar a WebP/AVIF; mantener `alt`, `title`, `caption`.
- Renombrar archivos con nombres descriptivos.
- No copiar `uploads/sucuri`, `wc-logs`, `wpo_wcpdf`, GeoIP ni cachés.

---

## Multilenguaje

- Polylang Pro con EN default oculto y ES en `/es/`.
- Connect Polylang for Elementor para páginas de Elementor.
- Menús y widgets por idioma.
- Slugs actuales traducidos (ver [`09-mapa-urls-y-redirects.md`](09-mapa-urls-y-redirects.md)).
- Productos traducidos con Polylang for WooCommerce.

---

## Paridad visual 1:1

- Baseline de A en 1440/1024/768/390 para todas las páginas.
- Captura de B en los mismos breakpoints.
- Comparación con Playwright + pixelmatch y revisión manual.
- Tolerancia: sin diferencias visibles en layout, tipografía, colores e imágenes.
- Diferencias inevitables (render de fuentes, subpíxeles) se documentan.
- Cualquier cambio de diseño requiere aprobación; no se rediseña.

Ver [`12-paridad-visual-1a1.md`](12-paridad-visual-1a1.md).

---

## QA por página

- [ ] Copy completo y aprobado.
- [ ] Imágenes con alt y sin enlaces roscos.
- [ ] Responsive en 4 breakpoints.
- [ ] Enlaces internos/externos.
- [ ] Formulario envía y llega a Mailpit/Resend.
- [ ] Idioma EN/ES y switcher.
- [ ] Metadatos SEO.
- [ ] Performance (LCP, CLS, peso).
- [ ] Accesibilidad básica.
- [ ] Comparación visual 1:1.

---

## Estimación de esfuerzo (referencia)

| Ola | Páginas | Esfuerzo |
|---|---:|---:|
| 0 — Base | — | 2–3 días |
| 1 — Piloto Home | 2 | 3–5 días |
| 2 — Corporativas | 10 | 5–8 días |
| 3 — Tienda | 33 productos + 10 páginas | 8–12 días |
| 4 — SEO/QA/redirects | — | 3–4 días |

La paridad 1:1 aumenta el esfuerzo frente a un rediseño. No incluye tiempos de aprobación ni creación de contenido nuevo.

---

## Riesgos

| Riesgo | Mitigación |
|---|---|
| El SCSS legacy incluye Bootstrap 3 y choca con Elementor | Scopear/limpiar; cargar solo lo necesario |
| Elementor cambia markup/CSS | Comparación visual y CSS en tema hijo |
| WooCommerce actualiza plantillas | Portar solo lo mínimo; hooks/CSS; revisar en updates |
| LayerSlider 6.1 → 9.0 incompatible | Reconstruir sliders con los mismos assets |
| Polylang + Elementor | Connector gratuito; probar páginas y productos |
| GPL Club sin updates oficiales | Actualización mensual en staging, backup y rollback |
| 1:1 imposible en algún detalle | Documentar y aprobar desviación |
