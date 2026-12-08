# QA A vs producción — 2026-12-08

**Objetivo:** comprobar que el respaldo congelado (**A**, `napt-legacy` en
`2f28bb2`) representa fielmente al sitio en producción antes de usarlo como
referencia 1:1 de B, y registrar las diferencias y variabilidades que la
comparación debe tolerar.

**Conclusión:** A es buena referencia de contenido, estructura y estilos. Las
diferencias detectadas son de **estado dinámico** (slider, relacionados) o de
**entorno** (HTTP local, plugins/versiones), no de diseño. **Decisión del
arquitecto: A es la fuente de verdad**; donde A y producción difieran, se
implementa lo que muestra A, con **una sola excepción documentada**: el orden de
slides del carrusel ES, que en A es aleatorio (`orderby=rand`) y en B se fija como
orden estable “Entrenamiento personal” → “Coaching de running” (ver
[Slider (home ES)](#slider-home-es)).

---

## Método

| Paso | Qué se hizo | Alcance |
|---|---|---|
| 1 | Descarga y análisis del **HTML** de 15 páginas de contenido (status, `<title>`, jerarquía de encabezados, metadatos, enlaces, presencia de secciones) | 15 páginas |
| 2 | Revisión en **navegador real** con render de CSS/JS, interacción y estados | 5 páginas |
| 3 | Verificación de **rutas de producto** (permalinks, idioma, 404/200) | Todas las rutas publicadas de producto |
| 4 | Revisión de **estado dinámico**: slider, productos relacionados, formularios | Home ES, producto EN/ES, contacto EN/ES |
| 5 | Comparación de **entorno** (HTTP/HTTPS, versiones, plugins) y límites | A local vs producción |
| 6 | **QA determinista del carrusel ES**: orden del DOM, slide activo y presentación de cada slide por título | Home ES × 4 viewports × A y producción |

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

### Causa del orden variable: `orderby=rand` en A

El orden de los slides **no** es una diferencia responsive ni un efecto del
viewport: viene del código de A.

- `napt-legacy/public/content/themes/napt/template-frontpage.php:54-63` pide los
  slides con
  `\Crayon\Entity\ServicesFrontSlider::getPostItems(-1, 'DESC', true)`; el tercer
  argumento (`$random = true`) es el que activa la aleatoriedad.
- `napt-legacy/src/crayon/Entity/ServicesFrontSlider.php:23-36` convierte ese flag
  en `$args['orderby'] = 'rand'`, así que **cada carga** de la home ES devuelve
  los dos slides (“Entrenamiento personal” y “Coaching de running”) en un orden
  distinto.

Por tanto, el orden observado en A cambia **entre cargas y entre viewports**
simplemente porque cada viewport es una carga nueva. No hay lógica responsive que
reordene slides.

### Resultados deterministas del QA del carrusel

Cada viewport se cargó una vez en A y una vez en producción, se registró el orden
del DOM **antes** de tocar nada y se capturó cada slide por título:

| Viewport | Orden A | Orden producción | Activo A | Activo producción |
|---|---|---|---|---|
| 1440 | Entrenamiento → Coaching | Entrenamiento → Coaching | Entrenamiento | Entrenamiento |
| 1024 | Coaching → Entrenamiento | Entrenamiento → Coaching | Coaching | Entrenamiento |
| 768 | Coaching → Entrenamiento | Entrenamiento → Coaching | Coaching | Entrenamiento |
| 390 | Entrenamiento → Coaching | Entrenamiento → Coaching | Entrenamiento | Entrenamiento |

- **No hubo diferencias de presentación** entre slides con el mismo título (A vs
  producción): mismo texto, misma tipografía, mismos tamaños y mismos recortes.
  La única diferencia es el orden, y su causa es `orderby=rand`.
- Evidencia: **24 capturas** en `/tmp/napt-qa-carousel/<viewport>/` (4 viewports ×
  {A home, producción home, A Entrenamiento, A Coaching, producción
  Entrenamiento, producción Coaching}), más `results.json` con el orden DOM, el
  estado de Swiper y la presentación medida de cada slide.
- La **pausa de autoplay** que aparece en esa evidencia fue **solo del test**
  (para estabilizar el frame); no es un cambio de A ni de producción.

### Excepción elegida para B

- **B usa un orden estable: “Entrenamiento personal” → “Coaching de running” en
  todos los viewports** (1440, 1024, 768 y 390), con “Entrenamiento personal”
  como slide inicial/activo.
- **No se reproduce la aleatoriedad de A.** Copiar `orderby=rand` haría que B
  fuera no determinista y que la comparación 1:1 no fuera verificable; además el
  orden aleatorio no es un rasgo de diseño, es un efecto colateral del código
  legacy.
- Es una **excepción documentada**: en este único punto B no replica el
  comportamiento de A, por decisión del arquitecto. Cualquier otra diferencia de
  orden de slides se corrige contra A.

### Procedimiento QA del carrusel (para B y para futuras comparaciones)

1. **Registrar el orden del DOM antes de manipular**: leer los `.swiper-slide`
   **no duplicados** (excluir `.swiper-slide-duplicate`) y anotar título y
   `data-swiper-slide-index` de cada uno, más `realIndex`, `activeIndex` y
   `animating` iniciales.
2. **Detener el autoplay** (`swiper.autoplay.stop()`) para que el frame no cambie
   durante la medición/captura.
3. **Seleccionar cada slide por título** (no por posición): localizar el slide no
   duplicado cuyo encabezado coincide con el título buscado y tomar su
   `data-swiper-slide-index`.
4. **Ir al slide con `slideToLoop(index, 0, false)`** (índice real, sin
   transición).
5. **Esperar a que el slider esté estable**: `realIndex === index` y
   `animating === false`, y comprobar que el título visible del slide activo
   coincide con el buscado.
6. Capturar y registrar la presentación medida (texto, tipografía, cajas,
   imágenes) para comparar A vs B.

### El baseline de A no es oráculo de orden

El baseline de A (`docs/visual-baseline/`, 92/92) sigue siendo válido como
referencia de layout, estilos y responsive. Pero sus **capturas de la home**
(`home-en`, `home-es`) son **una muestra del orden aleatorio** vigente en el
momento de la captura: no deben usarse como oráculo del orden de slides. Para
orden y slide activo, la referencia es la excepción de B descrita arriba.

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
  baseline responsive de referencia es el de A (`docs/visual-baseline/`,
  92/92). La única excepción es el **orden y slide activo del carrusel ES**, que sí
  se registró en los 4 viewports (ver tabla determinista arriba); no se
  compararon estilos responsive de producción fuera de eso.
- Las capturas de A contienen datos de contacto visibles: no se versionan.
- Producción puede cambiar después de esta fecha; A queda congelada en `2f28bb2`
  y es la referencia estable.

---

## Decisiones derivadas (arquitecto)

1. **A es la fuente de verdad** para contenido y diseño, con la excepción del
   orden de slides del carrusel ES (ver abajo).
2. **Slider ES:** A lo ordena con `orderby=rand` (`orderby` aleatorio en cada
   carga; ver causa arriba). **B usa orden estable “Entrenamiento personal” →
   “Coaching de running” en todos los viewports** y no reproduce la aleatoriedad;
   la verificación es determinista (autoplay detenido, slides por título,
   `slideToLoop(index, 0, false)` y espera de `realIndex`/`animating`).
3. **Relacionados:** no se exige mismo conjunto ni orden; solo presentación.
4. **Formularios:** placeholders EN `name`/`email`/`message`, ES
   `Nombre`/`E-mail`/`Mensaje`; labels accesibles ocultos, sin labels visibles.
5. **Force SSL:** override **solo** en la BD local de A para capturar
   92/92; el snapshot no se modifica.
