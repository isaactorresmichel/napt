# QA visual — primera pasada C vs A

**Fecha:** 2026-12-14 UTC
**Base C:** `http://napt-progressive.localhost:8100`
**Baseline A:** `docs/visual-baseline/`
**Salida:** `napt-progressive/content/qa/visual-first-pass/`

Sin gate de tolerancia. Solo se documentan diferencias observadas; no se corrige nada.

## Alcance y método

- 20 páginas × 4 viewports = **80 capturas full-page**.
- Viewports: 1440×900, 1024×768, 768×1024, 390×844.
- Todas las entradas terminaron en **HTTP 200**. 80/80 capturadas, 0 fallos.
- `cart-en` se capturó vacío; `checkout-en` con el producto 13 (`One on One - 1 session`) añadido en un contexto aislado. `account-en` anónimo.
- `shop-es`, `cart-es`, `checkout-es` y `account-es` no estaban en el alcance de esta pasada.
- No se bloquearon recursos externos (el baseline de A tampoco los bloquea); los iframes de YouTube cargan en vivo.
- El baseline de A usa 1024×900; esta pasada usa 1024×768, así que ese breakpoint no es comparable píxel a píxel.

## Incidencia de captura

La primera pasada se descartó: developer 1 seguía importando contenido y algunas secciones/CPT aparecían entre viewports. Se recapturó todo con conteos idénticos antes y después (páginas 24, posts 3, productos 33, videos 9, `sponsors_image` 4, adjuntos 30; último `post_modified` 2026-12-14 05:53:25). Este informe y el manifest corresponden a la segunda pasada estable.

## Diferencias globales (todas las páginas)

1. **Selector de idioma no visible.** A muestra banderas EN/ES en el header; C tiene el DOM de Polylang (`language-container`) pero en las capturas no se ve selector ni banderas.
2. **Footer inferior incompleto.** A muestra email, teléfono, iconos sociales y firma; C solo muestra `NUTRITION & PERSONAL TRAINING`. Faltan theme mods/contacto y el widget social.
3. **Footer superior sin traducir en ES.** En `/es/*`, C mantiene “THANKS FOR CONTACTING ME!” y “Call or e-mail…” en inglés; A muestra el texto en español.
4. **Body classes de GeneratePress.** C añade clases del tema padre (`right-sidebar`, `nav-float-right`, etc.) que A no tiene; no se observa un cambio de layout dominante, pero es una diferencia estructural.

## Diferencias por página

### Home (`/`, `/es/inicio/`)

- **Hero vacío.** C reserva un bloque blanco grande en `#landing`; A muestra el slider con imagen, titulares y CTA. Pendiente C-08-06 (sliders importados sin `styles`).
- **Slider de servicios con idioma mezclado.** En EN puede aparecer “COACHING DE RUNNING” en español (390 EN); en ES puede aparecer “RUNNING COACHING” en inglés (1440 ES). A muestra el idioma de la página. El orden aleatorio de A también cambia el slide, pero aquí además cambia el idioma.
- **Globales:** selector de idioma y footer inferior.

### About (`/about-us/`, `/es/nosotros/`)

- **Faltan las 4 imágenes de A.** `content-top` deja la columna izquierda vacía; `image-top` e `image-bottom` se ven como bloques grises. A muestra DSCN2241, run-compressed, IMG_0981-1 e IMG_0049-compressed.
- En 390, el hueco superior de `content-top` es muy visible.
- **Globales:** selector de idioma y footer inferior.

### Services (`/services/`, `/es/servicios/`)

- **C muestra solo el H1 “services”** y el footer. A muestra las 4 categorías WooCommerce con imagen, descripción, conteo y logo PayPal, más sidebar (Menu, Services, Cart).
- **Mapping invertido con Shop:** C `/shop/` muestra la parrilla de productos; A `/shop/` era un H1 vacío. En A la parrilla de categorías vivía en `/services/`.
- **Globales:** selector de idioma y footer inferior.

### Videos (`/videos/`, `/es/videos-es/`)

- La parrilla ya coincide en estructura con A: 6 elementos (`video-type-1/2/3`), 3 iframes visibles y “Older posts”.
- **Diferencia externa:** C muestra la UI de YouTube en inglés (“Watch on YouTube”); A la mostraba en español (“Mirar en YouTube”), por locale/carga externa.
- **Globales:** selector de idioma y footer inferior.

### Contact (`/contact/`, `/es/contacto/`)

- **Faltan los 3 iconos sociales** de A (Facebook, Twitter, YouTube).
- **Falta el bloque parallax** de A (montaña + “contact us / I’d love to be able to help you”).
- **Formulario distinto:** C muestra labels sobre el campo y botón `Submit` gris por defecto; A usa placeholders dentro del campo y botón negro redondeado. En ES, C traduce labels (`Nombre`, `E-mail`, `Mensaje`, `Enviar`), pero mantiene el estilo por defecto.
- **Globales:** selector de idioma y footer inferior.

### Terms (`/terms-and-conditions/`, `/es/terminos-y-condiciones/`)

- El cuerpo coincide: solo H1, sin texto legal en A ni en C (D-05).
- **Globales:** selector de idioma y footer inferior.

### Blog (`/blog/`, `/es/blog-es/`)

- **Faltan las imágenes destacadas.** C muestra placeholders grises con el logo; A muestra las fotos de los posts.
- **Metadatos distintos:** C muestra fechas 2026 y autor `napt-admin`; A mostraba 2017 y `isaac`.
- **Blog ES vacío con textos en inglés:** C muestra “Sorry, no results were found.” y “Search …”; A mostraba “Lo sentimos, no se encontraron resultados.” y “Buscar …”.
- **Globales:** selector de idioma y footer inferior.

### Shop (`/shop/`)

- **C muestra 17 productos** con precios, “Sale”, “Add to cart”/“Read more”, ordenación y paginación. A `/shop/` era solo el H1 “shop”.
- No hay sidebar en C; A tampoco mostraba contenido en esa página.
- **Globales:** selector de idioma y footer inferior.

### Producto (`/product/personal-training-one-on-one-10-sessions/`, `/es/product/una-persona/`)

- **Falta la sidebar de A** (Menu, Services, Cart) en desktop; en móvil A la apila bajo related products.
- **Falta PayPal Buy Now** y el aviso de impuestos `(GST not included / GST no incluido)` de A.
- **C añade pestaña “Reviews (0)”**; A solo mostraba Description/Descripción.
- **Mezcla de idiomas en related products:** EN muestra productos ES (“Programa en línea…”, “Una persona”); ES muestra productos EN (“Group (max 2 people)…”).
- **UI ES sin traducir:** “Sale”, “Add to cart”, “Description”, “Related products”, “Reviews” siguen en inglés en `/es/product/una-persona/`; A traducía “Oferta”, “Añadir al carrito”, “Descripción”, “Productos Relacionados”.
- **Globales:** selector de idioma y footer inferior.

### Cart (`/cart/`)

- Mismo estado vacío, pero C lo presenta con borde/icono azul y caja de aviso; A usaba texto plano “Your cart is currently empty.”.
- **Globales:** selector de idioma y footer inferior.

### Checkout (`/checkout/`)

- **Sin métodos de pago:** C muestra “Sorry, it seems that there are no available payment methods…”. A ofrecía Cash on delivery y PayPal Express Checkout.
- **País/provincia por defecto:** C Canada/Alberta; A Mexico.
- **Campos obligatorios distintos:** C exige Country/Region, Street address, Town/City, Province y Postal code; A los mostraba opcionales.
- **Sin checkbox de Terms** en C; A lo mostraba.
- **Aviso de carrito añadido** (“has been added to your cart / View cart”) en C; A no lo mostraba.
- **Sin bloque “Returning customer? Click here to login”** en C; A sí.
- **Globales:** selector de idioma y footer inferior.

### My account (`/my-account/`)

- **Layout de login distinto:** C coloca “Remember me” al lado del botón Log in y añade el icono de mostrar/ocultar contraseña; A los coloca debajo del password, sin icono.
- **Globales:** selector de idioma y footer inferior.

## Fallos de captura

Ninguno: 80/80 entradas con status 200 y PNG existente. No hubo redirects inesperados ni páginas forzadas.

## Limitaciones

- 1024×768 solicitado frente a 1024×900 del baseline de A.
- YouTube y otros recursos externos cargan en vivo; el contenido de los iframes puede variar.
- El checkout se capturó con carrito (producto 13); el carrito se capturó vacío.
- La cuenta se capturó anónima (formulario de login), no autenticada.
- La primera pasada se descartó por importación en curso; ver “Incidencia de captura”.

## Deferred (solo lista, sin corregir)

1. Selector de idioma no visible en header.
2. Footer inferior: contacto, redes y firma.
3. Footer superior en inglés dentro de `/es/*`.
4. Hero LayerSlider vacío (C-08-06).
5. Slider de servicios con idioma mezclado (EN/ES).
6. Imágenes de About dependientes de DFI/medios.
7. Widget social de Contact y bloque parallax.
8. Estilos/labels del formulario de Contact.
9. Services vs Shop: mapping de la página WooCommerce y sidebar.
10. Producto: sidebar, PayPal, impuestos, Reviews, traducciones y related products mezclados.
11. Cart: presentación del estado vacío.
12. Checkout: métodos de pago, campos obligatorios, país/provincia, Terms y returning customer.
13. Account: orden de Remember me, password toggle.
14. Blog: imágenes destacadas, fechas/autor y textos del estado vacío ES.
15. Terms: cuerpo legal pendiente D-05.
