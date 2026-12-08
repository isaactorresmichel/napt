# QA A vs producción — 2026-12-08

**Objetivo:** comprobar que el respaldo congelado (**A**, `napt-legacy` en
`2f28bb2`) representa fielmente al sitio en producción antes de usarlo como
referencia 1:1 de B, y registrar las diferencias y variabilidades que la
comparación debe tolerar.

**Conclusión:** A es buena referencia de contenido, estructura y estilos. Las
diferencias detectadas son de **estado dinámico** (slider, relacionados) o de
**entorno** (HTTP local, plugins/versiones), no de diseño. **Decisión del
arquitecto: A es la fuente de verdad**; donde A y producción difieran, se
implementa lo que muestra A.

---

## Método

| Paso | Qué se hizo | Alcance |
|---|---|---|
| 1 | Descarga y análisis del **HTML** de 15 páginas de contenido (status, `<title>`, jerarquía de encabezados, metadatos, enlaces, presencia de secciones) | 15 páginas |
| 2 | Revisión en **navegador real** con render de CSS/JS, interacción y estados | 5 páginas |
| 3 | Verificación de **rutas de producto** (permalinks, idioma, 404/200) | Todas las rutas publicadas de producto |
| 4 | Revisión de **estado dinámico**: slider, productos relacionados, formularios | Home ES, producto EN/ES, contacto EN/ES |
| 5 | Comparación de **entorno** (HTTP/HTTPS, versiones, plugins) y límites | A local vs producción |

A se consultó en `http://napt-legacy.localhost:8080` con la BD local importada y
el override **solo local** de `woocommerce_force_ssl_checkout=no`
(ver [`07-entorno-a-legacy.md`](../07-entorno-a-legacy.md)). Producción se
consultó solo en lectura: **no se envió ningún formulario, no se creó ningún
pedido y no se modificó nada**.

### Las 15 páginas revisadas por HTML

| # | EN | # | ES |
|---:|---|---:|---|
| 1 | `/` | 2 | `/es/inicio/` |
| 3 | `/about-us/` | 4 | `/es/nosotros/` |
| 5 | `/services/` | 6 | `/es/servicios/` |
| 7 | `/videos/` | 8 | `/es/videos-es/` |
| 9 | `/contact/` | 10 | `/es/contacto/` |
| 11 | `/terms-and-conditions/` | 12 | `/es/terminos-y-condiciones/` |
| 13 | `/blog/` | 14 | `/es/blog-es/` |
| 15 | `/shop/` | — | (Shop ES no publicada en A; ver abajo) |

### Las 5 páginas revisadas en navegador

Se eligieron las que tienen comportamiento dinámico (render diferido, JS o
formularios), que es donde el HTML por sí solo no basta:

| Página | Motivo |
|---|---|
| `/es/inicio/` | Slider de la home ES (Swiper con autoplay y loop) |
| `/contact/` | Formulario Ninja Forms EN |
| `/es/contacto/` | Formulario Ninja Forms ES |
| `/product/personal-training-one-on-one-10-sessions/` | Producto EN: relacionados y estado de WooCommerce |
| `/es/product/una-persona/` | Producto ES: relacionados y estado de WooCommerce |

Las otras 10 páginas se validaron por HTML completo: mismo contenido, misma
estructura de secciones y mismos enlaces que producción.

---

## Rutas de producto

- Los productos se publican bajo la base de WooCommerce:
  **`/product/<slug>/`** (EN) y **`/es/product/<slug>/`** (ES).
- **Sin** esa base, la ruta ES responde `404`: `/es/una-persona/` **no** existe;
  la URL real es `/es/product/una-persona/`.
- El mapa completo de slugs EN/ES está en
  [`09-mapa-urls-y-redirects.md`](../09-mapa-urls-y-redirects.md); el baseline de
  A captura un producto por idioma usando la URL canónica.
- **Shop ES:** la página ES del Shop (ID 480) está en borrador y sin slug;
  `/es/tienda/` responde `404`. No es una URL de A: es un objetivo de B y se
  compara contra `/shop/`.

---

## Slider (home ES)

- **Qué se observó:** el slider de la home ES se renderiza con **Swiper**
  (`autoplay` + `loop`), no con LayerSlider. El slide visible depende del momento
  de la carga: dos capturas seguidas pueden mostrar slides distintos.
- **Diferencia / variabilidad:** es una diferencia de **estado**, no de diseño.
  El autoplay y el loop hacen que el frame capturado no sea determinista.
- **Referencia válida = A.** El **primer slide debe ser “Entrenamiento
  personal”** (decisión del arquitecto). Al construir y comparar B:
  1. Detener el autoplay.
  2. Fijar el slide inicial sin transición: `slideToLoop(0, 0, false)`.
  3. Capturar con el slider ya estable.
- Cualquier diferencia de **orden de slides** se corrige contra A; la variación
  de autoplay entre capturas **no** cuenta como desviación.

---

## Productos relacionados (WooCommerce)

- **Qué se observó:** los relacionados se muestran **aleatorios** en cada carga
  (la selección y/o el orden cambian). Es comportamiento de WooCommerce, no un
  error de A ni de producción.
- **Implicación para el 1:1:** no se exige el mismo conjunto ni el mismo orden en
  B. Se compara **solo la presentación**: número de columnas, tamaños de imagen,
  tipografía, precios, botones, espaciados y responsive.
- En la revisión manual se documenta qué se comparó y con qué referencia; una
  diferencia de producto mostrado no se registra como desviación.

---

## Formularios (contacto EN/ES)

- **Plugin:** Ninja Forms (A). En B se recrean con **Elementor Pro Form**.
- **Render:** los formularios de A renderizan correctamente y son enviables (en
  QA no se enviaron: no se generó correo ni entrada).
- **Placeholders observados:**

| Idioma | Name | Email | Message | Botón |
|---|---|---|---|---|
| EN | `name` | `email` | `message` | (el del tema, en inglés) |
| ES | `Nombre` | `E-mail` | `Mensaje` | **Enviar** |

- **Labels visibles:** **no hay**. El formulario solo muestra placeholders; no se
  ven etiquetas sobre los campos.
- **Decisión:** en B se mantienen exactamente esos placeholders y se añaden
  **labels accesibles visualmente ocultos** (`for`/`id` o `aria-label`) para no
  alterar el diseño y no perder accesibilidad.

---

## Omisiones SEO compartidas

A y producción corren el mismo código y contenido, así que **comparten las
mismas omisiones SEO**; no se detectó ningún metadato presente en producción y
ausente en A (ni al revés). Por tanto:

- No son una **desviación A vs B**: se replican tal cual para el 1:1.
- Sí son **deuda de contenido/SEO** para B: se resuelven con Rank Math Pro
  (títulos, descripciones, canonical, `robots.txt`, sitemap) en una tarea
  posterior, sin cambiar el diseño visible.
- Queda registrado en [`09-mapa-urls-y-redirects.md`](../09-mapa-urls-y-redirects.md)
  (sitemap/robots) y en el plan de migración.

---

## Diferencias de entorno

| Aspecto | A (local) | Producción | Impacto en el QA |
|---|---|---|---|
| Protocolo | Solo HTTP (`:8080`) | HTTPS | Checkout/cuenta requieren override local de force SSL; no afecta al diseño |
| URL base | `napt-legacy.localhost:8080` | dominio de producción | Los enlaces absolutos pueden diferir; se compara el layout, no el host |
| PHP | 7.2 (imagen local) | el del hosting | Sin diferencias visuales observadas |
| Plugins | Versiones congeladas de 2019 | Pueden tener parches menores | Se compara el resultado renderizado |
| Datos | Dump de 2026-12-08 | Datos vivos | Productos/entradas nuevas en producción no están en A |
| Correo | No configurado (no se envía) | Operativo | Los formularios se revisan sin enviar |

---

## Límites de este QA

- **No** es una auditoría de SEO, rendimiento ni accesibilidad: solo cubre lo
  necesario para fijar la referencia 1:1.
- **No** se probaron flujos transaccionales reales (pago, cuenta con login,
  pedidos): checkout y cuenta se capturan con estado controlado (producto 137 en
  carrito / contexto anónimo).
- **No** se revisó el admin, el correo ni integraciones (PayPal, SMTP).
- **No** se comparó el responsive de producción en los 4 breakpoints; el
  baseline responsive de referencia es el de A
  (`docs/visual-baseline/`, 92/92).
- Las capturas de A contienen datos de contacto visibles: no se versionan.
- Producción puede cambiar después de esta fecha; A queda congelada en `2f28bb2`
  y es la referencia estable.

---

## Decisiones derivadas (arquitecto)

1. **A es la fuente de verdad** para contenido y diseño.
2. **Slider ES:** “Entrenamiento personal” primero; captura determinista con
   autoplay detenido y `slideToLoop(0, 0, false)`.
3. **Relacionados:** no se exige mismo conjunto ni orden; solo presentación.
4. **Formularios:** placeholders EN `name`/`email`/`message`, ES
   `Nombre`/`E-mail`/`Mensaje`; labels accesibles ocultos, sin labels visibles.
5. **Force SSL:** override **solo** en la BD local de A para capturar
   92/92; el snapshot no se modifica.
