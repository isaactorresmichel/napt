# Diff textual A↔C — C-10-02 (Plan C)

**Generado:** 2026-12-14T16:16:18.939Z · **A:** http://napt-legacy.localhost:8080 · **C:** http://napt-progressive.localhost:8100 · **Vistas:** 96 (23 páginas × 4 viewports + 1 página extra × 4 viewports)

## Resumen

| Métrica | Valor |
|---|---:|
| Vistas clasificadas | 96 |
| Comparables (A y C 200) | 92 |
| Contenido `main` idéntico | 41 |
| Contenido `main` con diferencias | 51 |
| Footer global distinto (todas las comparables) | 92 |
| No comparable | 4 |

Clasificación por contenido:

| Clasificación | Vistas |
|---|---:|
| esperada | 51 |
| sin diferencia de contenido | 41 |

### Por viewport

| Viewport | Vistas | Contenido igual | Contenido difiere | No comparable |
|---|---:|---:|---:|---:|
| 1440 | 24 | 10 | 13 | 1 |
| 1024 | 24 | 10 | 13 | 1 |
| 768 | 24 | 10 | 13 | 1 |
| 390 | 24 | 11 | 12 | 1 |

### Por sección

| Sección | Vistas que difieren |
|---|---:|
| Header (`header#main-header`) | 0 |
| Contenido (`main.main`) | 51 |
| Footer (`footer#main-footer`) | 92 |

## Diferencia global del footer

Afecta a todas las vistas comparables: **C omite el bloque de contacto del footer (`E-mail:`, `carla@nutritionandpersonaltraining.com`, `CAN: +1(780)903 4801`) y la firma `Dr. Carla Rodríguez Dimitrescu`**. Es un defecto de contenido, no una diferencia de idioma.

| Viewport | Vistas afectadas | Vistas con contenido (`main`) distinto |
|---|---:|---:|
| 1440 | 23/23 | 13 |
| 1024 | 23/23 | 13 |
| 768 | 23/23 | 13 |
| 390 | 23/23 | 12 |

Diff del footer (muestra 1440):

```diff
- E-mail: carla@nutritionandpersonaltraining.com
- CAN: +1(780)903 4801
- Dr. Carla Rodríguez Dimitrescu
```

## Matriz por página

La matriz refleja el **contenido** (`main.main`): `=` idéntico · `≠` difiere · `–` no comparable. El footer difiere en todas las vistas comparables y se documenta aparte.

| Página | URL | 1440 | 1024 | 768 | 390 | Clasificación |
|---|---|---|---|---|---|---|
| `home-en` | `/` | ≠ | ≠ | ≠ | = | esperada |
| `home-es` | `/es/inicio/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `about-en` | `/about-us/` | = | = | = | = | sin diferencia de contenido |
| `about-es` | `/es/nosotros/` | = | = | = | = | sin diferencia de contenido |
| `services-en` | `/services/` | = | = | = | = | sin diferencia de contenido |
| `services-es` | `/es/servicios/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `videos-en` | `/videos/` | = | = | = | = | sin diferencia de contenido |
| `videos-es` | `/es/videos-es/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `contact-en` | `/contact/` | = | = | = | = | sin diferencia de contenido |
| `contact-es` | `/es/contacto/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `terms-en` | `/terms-and-conditions/` | = | = | = | = | sin diferencia de contenido |
| `terms-es` | `/es/terminos-y-condiciones/` | = | = | = | = | sin diferencia de contenido |
| `blog-en` | `/blog/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `blog-es` | `/es/blog-es/` | = | = | = | = | sin diferencia de contenido |
| `shop-en` | `/shop/` | = | = | = | = | sin diferencia de contenido |
| `product-en` | `/product/personal-training-one-on-one-10-sessions/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `product-es` | `/es/product/una-persona/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `cart-en` | `/cart/` | = | = | = | = | sin diferencia de contenido |
| `cart-es` | `/es/carrito-de-compras/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `checkout-en` | `/checkout/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `checkout-es` | `/es/caja/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `account-en` | `/my-account/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `account-es` | `/es/mi-cuenta/` | ≠ | ≠ | ≠ | ≠ | esperada |
| `shop-es` | `/es/tienda/` | – | – | – | – | — |

## Detalle de contenido (`main.main`)

### home-en @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/` (200) · URL C: `http://napt-progressive.localhost:8100/` (200)
- Líneas main: A 23 · C 22 · Δ −1/+0
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Home - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider de servicios aleatorio en A (`orderby=rand`) y orden fijo en C (excepción aprobada, docs/12). D-84 corregido: `.block-medium-2 .top` vuelve a renderizar el `<p>` con `<strong>` en línea y mayúsculas.

**Hunk 1**

```diff
- Coaching with Carla
```

### home-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/inicio/` (200) · URL C: `http://napt-progressive.localhost:8100/es/inicio/` (200)
- Líneas main: A 21 · C 22 · Δ −2/+3
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Inicio - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider ES aleatorio en A y orden estable en C «Entrenamiento personal → Coaching de running» (excepción aprobada, docs/12); C usa comillas angulares «» donde A usa comillas rectas (diferencia aprobada explícitamente por el usuario).

**Hunk 1**

```diff
- "LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA"-STEVE SMITH
- Sin trucos, sin "píldoras mágicas" sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
+ Entrenando con Carla
+ «LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA»-STEVE SMITH
+ Sin trucos, sin «píldoras mágicas» sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
```

### services-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/servicios/` (200) · URL C: `http://napt-progressive.localhost:8100/es/servicios/` (200)
- Líneas main: A 1 · C 13 · Δ −0/+12
- Títulos: A `Servicios – Nutrition & Personal Training` · C `Servicios - Nutrition and Personal Training`
- H1: A `servicios` · C `servicios`
- Clasificación: **esperada** — A sirve `/es/servicios/` sin contenido (solo el H1 `Servicios`); C muestra las 4 tarjetas ES. C es más completo por decisión de migración: diferencia esperada, no defecto.

**Hunk 1**

```diff
+ entrenamiento
+ personal
+ Sin importar cuáles sean tus objetivos, ya sea que te quieras poner en forma, quieras perder algunos kilos o estés entrenando para tu siguiente carreara; estoy aquí para ayudarte a que tengas el mayor de los éxitos
+ coaching
+ de running
+ Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta. Si estas pl…
+ consulta
+ de nutrición
+ Paquetes mensuales de coaching. Plan diario de comidas personalizado, recomendaciones y check-ins semanales.
+ otros
```

### videos-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/videos-es/` (200) · URL C: `http://napt-progressive.localhost:8100/es/videos-es/` (200)
- Líneas main: A 14 · C 14 · Δ −1/+1
- Títulos: A `Videos – Nutrition & Personal Training` · C `Videos - Nutrition and Personal Training`
- H1: A `videos` · C `videos`
- Clasificación: **esperada** — Traducción de la paginación: A `Artículos antiguos` vs C `Entradas anteriores` (WordPress/WooCommerce actualizado).

**Hunk 1**

```diff
- Artículos antiguos
+ Entradas anteriores
```

### contact-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/contacto/` (200) · URL C: `http://napt-progressive.localhost:8100/es/contacto/` (200)
- Líneas main: A 10 · C 10 · Δ −1/+1
- Títulos: A `Contacto – Nutrition & Personal Training` · C `Contacto - Nutrition and Personal Training`
- H1: A `contacto` · C `contacto`
- Clasificación: **esperada** — Traducción de Ninja Forms: A `Campos marcados con * son requeridos` vs C `Los campos marcados con * son obligatorios` (V-15/D-27, diferido); la banda `.contact-parallax` (D-83) ya coincide.

**Hunk 1**

```diff
- Campos marcados con * son requeridos
+ Los campos marcados con * son obligatorios
```

### blog-en @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/blog/` (200) · URL C: `http://napt-progressive.localhost:8100/blog/` (200)
- Líneas main: A 9 · C 9 · Δ −4/+4
- Títulos: A `Blog – Nutrition & Personal Training` · C `Blog - Nutrition and Personal Training`
- H1: A `blog` · C `blog`
- Clasificación: **esperada** — A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y `napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).

**Hunk 1**

```diff
- April 5, 2017
- By isaac
- February 10, 2017
- By isaac
+ December 14, 2026
+ By napt-admin
+ December 14, 2026
+ By napt-admin
```

### product-en @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/product/personal-training-one-on-one-10-sessions/` (200) · URL C: `http://napt-progressive.localhost:8100/product/personal-training-one-on-one-10-sessions/` (200)
- Líneas main: A 30 · C 31 · Δ −8/+9
- Títulos: A `One on One – Nutrition & Personal Training` · C `One on One - Nutrition and Personal Training`
- H1: A `One on One` · C `One on One`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Reviews (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Description Reviews (0)
```

**Hunk 2**

```diff
- Group (max 2 people) - 10 Sessions
- $270.00
- $265.00 (GST not included / GST no incluido)
- Add to cart
- Sale!
- Group (max 2 people) - Single session
- $45.00
- $38.00 (GST not included / GST no incluido)
+ Online 8-week program (options include: off-season, in-season training, core and balance, toning and strength and much more)
+ $80.00
+ $60.00 (GST not included / GST no incluido)
```

**Hunk 3**

```diff
+ Add to cart
+ Sale!
+ Group (max 2 people) - 10 Sessions
+ $270.00
+ $265.00 (GST not included / GST no incluido)
```

### product-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/product/una-persona/` (200) · URL C: `http://napt-progressive.localhost:8100/es/product/una-persona/` (200)
- Líneas main: A 30 · C 31 · Δ −11/+12
- Títulos: A `Una persona – Nutrition & Personal Training` · C `Una persona - Nutrition and Personal Training`
- H1: A `Una persona` · C `Una persona`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Valoraciones (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Descripción Valoraciones (0)
```

**Hunk 2**

```diff
- Productos Relacionados
- ¡Oferta!
- Una persona - 1 sesión
- $55.00
- $45.00 (GST not included / GST no incluido)
- Añadir al carrito
+ Productos relacionados
```

**Hunk 3**

```diff
- En línea (6 semanas)
- $140.00
- $120.00 (GST not included / GST no incluido)
- Añadir al carrito
- ¡Oferta!
```

**Hunk 4**

```diff
+ Añadir al carrito
+ ¡Oferta!
+ Una persona - 1 sesión
+ $55.00
+ $45.00 (GST not included / GST no incluido)
+ Añadir al carrito
+ ¡Oferta!
+ Grupo (max 2 personas) - 10 Sesiones
+ $270.00
+ $265.00 (GST not included / GST no incluido)
```

### cart-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/carrito-de-compras/` (200) · URL C: `http://napt-progressive.localhost:8100/es/carrito-de-compras/` (200)
- Líneas main: A 3 · C 3 · Δ −2/+2
- Títulos: A `Carrito de compras – Nutrition & Personal Training` · C `Carrito de compras - Nutrition and Personal Training`
- H1: A `carrito de compras` · C `carrito de compras`
- Clasificación: **esperada** — Traducciones actualizadas de WooCommerce: A `Tu carrito esta vacío.` / `Regresar a la tienda` vs C `Tu carrito está vacío.` / `Volver a la tienda`.

**Hunk 1**

```diff
- Tu carrito esta vacío.
- Regresar a la tienda
+ Tu carrito está vacío.
+ Volver a la tienda
```

### checkout-en @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/checkout/` (200) · URL C: `http://napt-progressive.localhost:8100/checkout/` (200)
- Líneas main: A 313 · C 294 · Δ −54/+35
- Títulos: A `Checkout – Nutrition & Personal Training` · C `Checkout - Nutrition and Personal Training`
- H1: A `checkout` · C `checkout`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- Returning customer? Click here to login
- First name *
- Last name *
- Company name (optional)
- Country (optional)
- Select a country...
- Åland Islands
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ First name
+ Last name
+ Country / Region
+ Select a country / region...
+ Åland Islands
```

**Hunk 2**

```diff
+ Eswatini
```

**Hunk 3**

```diff
+ Kosovo
```

**Hunk 4**

```diff
- Macao S.A.R., China
+ Macao
```

**Hunk 5**

```diff
- Swaziland
```

**Hunk 6**

```diff
- Turkey
+ Türkiye
```

**Hunk 7**

```diff
- Mexico
- Street address (optional)
- Town / City (optional)
- State / County (optional)
- Select an option...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canada
+ Street address
+ Town / City
+ Province
+ Alberta
+ British Columbia
+ Manitoba
+ New Brunswick
+ Newfoundland and Labrador
+ Northwest Territories
```

**Hunk 8**

```diff
- Product Total
+ Product Subtotal
```

**Hunk 9**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
+ PayPal
+ Pay via PayPal.
+ I have read and agree to the website terms and conditions
```

### checkout-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/caja/` (200) · URL C: `http://napt-progressive.localhost:8100/es/caja/` (200)
- Líneas main: A 313 · C 294 · Δ −78/+59
- Títulos: A `Caja – Nutrition & Personal Training` · C `Caja - Nutrition and Personal Training`
- H1: A `caja` · C `caja`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- ¿Ya te habías registrado? Inicia sesión con tu cuenta aquí
- ¿Tienes un cupón? Clic aquí para canjear tu código
- Dirección principal
- Nombre *
- Apellido *
- Empresa (opcional)
- País (opcional)
- Seleccione un país...
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ ¿Tienes un cupón? Haz clic aquí para introducir tu código
+ Detalles de facturación
+ Nombre
+ Apellidos
+ País / Región
+ Selecciona un país/región...
```

**Hunk 2**

```diff
- Anguilla
+ Anguila
```

**Hunk 3**

```diff
- Bélgica
```

**Hunk 4**

```diff
+ Bélgica
```

**Hunk 5**

```diff
- Costa Rica
+ Costa Rica
```

**Hunk 6**

```diff
- Estados Unidos (US)
+ Estados Unidos (EEUU)
+ Esuatini
```

**Hunk 7**

```diff
- Irán
- Ireland
- Isla Norfolk
- Isla Santa Elena
+ Irán
+ Irlanda
+ Isla Norfolk
+ Isla Santa Elena
```

**Hunk 8**

```diff
+ Islas de ultramar menores de Estados Unidos (EEUU)
```

**Hunk 9**

```diff
- Islas Pitcairn
+ Islas Vírgenes (Británicas)
+ Islas Vírgenes (EEUU)
```

**Hunk 10**

```diff
- Líbano
+ Kosovo
```

**Hunk 11**

```diff
+ Líbano
```

**Hunk 12**

```diff
- Mónaco
- México
- Malí
+ Macedonia del Norte
```

**Hunk 13**

```diff
+ Malí
```

**Hunk 14**

```diff
+ México
+ Mónaco
```

**Hunk 15**

```diff
- Níger
```

**Hunk 16**

```diff
- North Macedonia
+ Níger
```

**Hunk 17**

```diff
+ Pitcairn
```

**Hunk 18**

```diff
- San Martín (parte de Holanda)
+ San Martín (Países Bajos)
```

**Hunk 19**

```diff
- Suazilandia
```

**Hunk 20**

```diff
- Túnez
```

**Hunk 21**

```diff
- Territorios Francéses del Sur
+ Territorios australes franceses
```

**Hunk 22**

```diff
+ Túnez
```

**Hunk 23**

```diff
- United States (US) Minor Outlying Islands
```

**Hunk 24**

```diff
- Virgin Islands (British)
- Virgin Islands (US)
```

**Hunk 25**

```diff
- México
- Calle y número (opcional)
- Ciudad / Población (opcional)
- Estado (opcional)
- Selecciona una opción...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canadá
+ Dirección
+ Población
+ Provincia
+ Elige una opción...
+ Alberta
+ Columbia Británica
+ Manitoba
+ New Brunswick
+ Newfoundland y Labrador
```

**Hunk 26**

```diff
- Product Total
- One on One - 1 session × 1 $45.00
+ Producto Subtotal
+ Una persona - 1 sesión × 1 $45.00
```

**Hunk 27**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
- Place order
+ PayPal
+ Pay via PayPal.
+ He leído y estoy de acuerdo con los términos y condiciones de la web
+ Realizar el pedido
```

### account-en @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/my-account/` (200) · URL C: `http://napt-progressive.localhost:8100/my-account/` (200)
- Líneas main: A 7 · C 7 · Δ −2/+2
- Títulos: A `My account – Nutrition & Personal Training` · C `My account - Nutrition and Personal Training`
- H1: A `my account` · C `my account`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Username or email address *` vs C `Username or email address`).

**Hunk 1**

```diff
- Username or email address *
- Password *
+ Username or email address
+ Password
```

### account-es @ 1440 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/mi-cuenta/` (200) · URL C: `http://napt-progressive.localhost:8100/es/mi-cuenta/` (200)
- Líneas main: A 7 · C 7 · Δ −6/+6
- Títulos: A `Mi cuenta – Nutrition & Personal Training` · C `Mi cuenta - Nutrition and Personal Training`
- H1: A `mi cuenta` · C `mi cuenta`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Iniciar Sesión`/`Contraseña *` vs C `Acceder`/`Contraseña`).

**Hunk 1**

```diff
- Iniciar Sesión
- Nombre de Usuario o email *
- Contraseña *
- Recordarme
- Iniciar Sesión
- ¿Olvidaste tu contraseña?
+ Acceder
+ Nombre de usuario o correo electrónico
+ Contraseña
+ Recuérdame
+ Acceso
+ ¿Olvidaste la contraseña?
```

### home-en @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/` (200) · URL C: `http://napt-progressive.localhost:8100/` (200)
- Líneas main: A 23 · C 23 · Δ −2/+2
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Home - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider de servicios aleatorio en A (`orderby=rand`) y orden fijo en C (excepción aprobada, docs/12). D-84 corregido: `.block-medium-2 .top` vuelve a renderizar el `<p>` con `<strong>` en línea y mayúsculas.

**Hunk 1**

```diff
- RUNNING COACHING
- Whether you are looking to complete your first 5km, set a new PB or run an ultramarathon, my running coaching plan will help you to reach your goal. If you are planning more than a race, then the monthly program will be …
```

**Hunk 2**

```diff
+ RUNNING COACHING
+ Whether you are looking to complete your first 5km, set a new PB or run an ultramarathon, my running coaching plan will help you to reach your goal. If you are planning more than a race, then the monthly program will be …
```

### home-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/inicio/` (200) · URL C: `http://napt-progressive.localhost:8100/es/inicio/` (200)
- Líneas main: A 22 · C 21 · Δ −5/+4
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Inicio - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider ES aleatorio en A y orden estable en C «Entrenamiento personal → Coaching de running» (excepción aprobada, docs/12); C usa comillas angulares «» donde A usa comillas rectas (diferencia aprobada explícitamente por el usuario).

**Hunk 1**

```diff
- Entrenando con Carla
- "LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA"-STEVE SMITH
- Sin trucos, sin "píldoras mágicas" sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
+ «LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA»-STEVE SMITH
+ Sin trucos, sin «píldoras mágicas» sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
```

**Hunk 2**

```diff
- ENTRENAMIENTO PERSONAL
- No importa cuáles sean tus metas, ya sea ponerte en forma, perder algunas libras o entrenar para tu próxima carrera, ¡estoy aquí para ayudarte a tener éxito!
```

**Hunk 3**

```diff
+ ENTRENAMIENTO PERSONAL
+ No importa cuáles sean tus metas, ya sea ponerte en forma, perder algunas libras o entrenar para tu próxima carrera, ¡estoy aquí para ayudarte a tener éxito!
```

### services-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/servicios/` (200) · URL C: `http://napt-progressive.localhost:8100/es/servicios/` (200)
- Líneas main: A 1 · C 13 · Δ −0/+12
- Títulos: A `Servicios – Nutrition & Personal Training` · C `Servicios - Nutrition and Personal Training`
- H1: A `servicios` · C `servicios`
- Clasificación: **esperada** — A sirve `/es/servicios/` sin contenido (solo el H1 `Servicios`); C muestra las 4 tarjetas ES. C es más completo por decisión de migración: diferencia esperada, no defecto.

**Hunk 1**

```diff
+ entrenamiento
+ personal
+ Sin importar cuáles sean tus objetivos, ya sea que te quieras poner en forma, quieras perder algunos kilos o estés entrenando para tu siguiente carreara; estoy aquí para ayudarte a que tengas el mayor de los éxitos
+ coaching
+ de running
+ Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta. Si estas pl…
+ consulta
+ de nutrición
+ Paquetes mensuales de coaching. Plan diario de comidas personalizado, recomendaciones y check-ins semanales.
+ otros
```

### videos-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/videos-es/` (200) · URL C: `http://napt-progressive.localhost:8100/es/videos-es/` (200)
- Líneas main: A 14 · C 14 · Δ −1/+1
- Títulos: A `Videos – Nutrition & Personal Training` · C `Videos - Nutrition and Personal Training`
- H1: A `videos` · C `videos`
- Clasificación: **esperada** — Traducción de la paginación: A `Artículos antiguos` vs C `Entradas anteriores` (WordPress/WooCommerce actualizado).

**Hunk 1**

```diff
- Artículos antiguos
+ Entradas anteriores
```

### contact-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/contacto/` (200) · URL C: `http://napt-progressive.localhost:8100/es/contacto/` (200)
- Líneas main: A 10 · C 10 · Δ −1/+1
- Títulos: A `Contacto – Nutrition & Personal Training` · C `Contacto - Nutrition and Personal Training`
- H1: A `contacto` · C `contacto`
- Clasificación: **esperada** — Traducción de Ninja Forms: A `Campos marcados con * son requeridos` vs C `Los campos marcados con * son obligatorios` (V-15/D-27, diferido); la banda `.contact-parallax` (D-83) ya coincide.

**Hunk 1**

```diff
- Campos marcados con * son requeridos
+ Los campos marcados con * son obligatorios
```

### blog-en @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/blog/` (200) · URL C: `http://napt-progressive.localhost:8100/blog/` (200)
- Líneas main: A 9 · C 9 · Δ −4/+4
- Títulos: A `Blog – Nutrition & Personal Training` · C `Blog - Nutrition and Personal Training`
- H1: A `blog` · C `blog`
- Clasificación: **esperada** — A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y `napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).

**Hunk 1**

```diff
- April 5, 2017
- By isaac
- February 10, 2017
- By isaac
+ December 14, 2026
+ By napt-admin
+ December 14, 2026
+ By napt-admin
```

### product-en @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/product/personal-training-one-on-one-10-sessions/` (200) · URL C: `http://napt-progressive.localhost:8100/product/personal-training-one-on-one-10-sessions/` (200)
- Líneas main: A 30 · C 31 · Δ −8/+9
- Títulos: A `One on One – Nutrition & Personal Training` · C `One on One - Nutrition and Personal Training`
- H1: A `One on One` · C `One on One`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Reviews (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Description Reviews (0)
```

**Hunk 2**

```diff
+ Group (max 2 people) - Single session
+ $45.00
+ $38.00 (GST not included / GST no incluido)
+ Add to cart
+ Sale!
```

**Hunk 3**

```diff
- Online training (6 weeks)
- $140.00
- $120.00 (GST not included / GST no incluido)
+ Online 8-week program (options include: off-season, in-season training, core and balance, toning and strength and much more)
+ $80.00
+ $60.00 (GST not included / GST no incluido)
```

**Hunk 4**

```diff
- Add to cart
- Sale!
- Group (max 2 people) - Single session
- $45.00
- $38.00 (GST not included / GST no incluido)
```

### product-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/product/una-persona/` (200) · URL C: `http://napt-progressive.localhost:8100/es/product/una-persona/` (200)
- Líneas main: A 30 · C 31 · Δ −9/+10
- Títulos: A `Una persona – Nutrition & Personal Training` · C `Una persona - Nutrition and Personal Training`
- H1: A `Una persona` · C `Una persona`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Valoraciones (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Descripción Valoraciones (0)
```

**Hunk 2**

```diff
- Productos Relacionados
+ Productos relacionados
+ Programa en línea de 8 semanas (las opciones incluyen: off season, in season, entrenamiento de core, balance y equilibrio entre otras opciones)
+ $80.00
+ $60.00 (GST not included / GST no incluido)
+ Añadir al carrito
+ ¡Oferta!
```

**Hunk 3**

```diff
- En línea (6 semanas)
- $140.00
- $120.00 (GST not included / GST no incluido)
- Añadir al carrito
- ¡Oferta!
- Programa en línea de 8 semanas (las opciones incluyen: off season, in season, entrenamiento de core, balance y equilibrio entre otras opciones)
- $80.00
- $60.00 (GST not included / GST no incluido)
+ Grupo (max 2 personas) - 10 Sesiones
+ $270.00
+ $265.00 (GST not included / GST no incluido)
```

### cart-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/carrito-de-compras/` (200) · URL C: `http://napt-progressive.localhost:8100/es/carrito-de-compras/` (200)
- Líneas main: A 3 · C 3 · Δ −2/+2
- Títulos: A `Carrito de compras – Nutrition & Personal Training` · C `Carrito de compras - Nutrition and Personal Training`
- H1: A `carrito de compras` · C `carrito de compras`
- Clasificación: **esperada** — Traducciones actualizadas de WooCommerce: A `Tu carrito esta vacío.` / `Regresar a la tienda` vs C `Tu carrito está vacío.` / `Volver a la tienda`.

**Hunk 1**

```diff
- Tu carrito esta vacío.
- Regresar a la tienda
+ Tu carrito está vacío.
+ Volver a la tienda
```

### checkout-en @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/checkout/` (200) · URL C: `http://napt-progressive.localhost:8100/checkout/` (200)
- Líneas main: A 313 · C 294 · Δ −54/+35
- Títulos: A `Checkout – Nutrition & Personal Training` · C `Checkout - Nutrition and Personal Training`
- H1: A `checkout` · C `checkout`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- Returning customer? Click here to login
- First name *
- Last name *
- Company name (optional)
- Country (optional)
- Select a country...
- Åland Islands
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ First name
+ Last name
+ Country / Region
+ Select a country / region...
+ Åland Islands
```

**Hunk 2**

```diff
+ Eswatini
```

**Hunk 3**

```diff
+ Kosovo
```

**Hunk 4**

```diff
- Macao S.A.R., China
+ Macao
```

**Hunk 5**

```diff
- Swaziland
```

**Hunk 6**

```diff
- Turkey
+ Türkiye
```

**Hunk 7**

```diff
- Mexico
- Street address (optional)
- Town / City (optional)
- State / County (optional)
- Select an option...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canada
+ Street address
+ Town / City
+ Province
+ Alberta
+ British Columbia
+ Manitoba
+ New Brunswick
+ Newfoundland and Labrador
+ Northwest Territories
```

**Hunk 8**

```diff
- Product Total
+ Product Subtotal
```

**Hunk 9**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
+ PayPal
+ Pay via PayPal.
+ I have read and agree to the website terms and conditions
```

### checkout-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/caja/` (200) · URL C: `http://napt-progressive.localhost:8100/es/caja/` (200)
- Líneas main: A 313 · C 294 · Δ −78/+59
- Títulos: A `Caja – Nutrition & Personal Training` · C `Caja - Nutrition and Personal Training`
- H1: A `caja` · C `caja`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- ¿Ya te habías registrado? Inicia sesión con tu cuenta aquí
- ¿Tienes un cupón? Clic aquí para canjear tu código
- Dirección principal
- Nombre *
- Apellido *
- Empresa (opcional)
- País (opcional)
- Seleccione un país...
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ ¿Tienes un cupón? Haz clic aquí para introducir tu código
+ Detalles de facturación
+ Nombre
+ Apellidos
+ País / Región
+ Selecciona un país/región...
```

**Hunk 2**

```diff
- Anguilla
+ Anguila
```

**Hunk 3**

```diff
- Bélgica
```

**Hunk 4**

```diff
+ Bélgica
```

**Hunk 5**

```diff
- Costa Rica
+ Costa Rica
```

**Hunk 6**

```diff
- Estados Unidos (US)
+ Estados Unidos (EEUU)
+ Esuatini
```

**Hunk 7**

```diff
- Irán
- Ireland
- Isla Norfolk
- Isla Santa Elena
+ Irán
+ Irlanda
+ Isla Norfolk
+ Isla Santa Elena
```

**Hunk 8**

```diff
+ Islas de ultramar menores de Estados Unidos (EEUU)
```

**Hunk 9**

```diff
- Islas Pitcairn
+ Islas Vírgenes (Británicas)
+ Islas Vírgenes (EEUU)
```

**Hunk 10**

```diff
- Líbano
+ Kosovo
```

**Hunk 11**

```diff
+ Líbano
```

**Hunk 12**

```diff
- Mónaco
- México
- Malí
+ Macedonia del Norte
```

**Hunk 13**

```diff
+ Malí
```

**Hunk 14**

```diff
+ México
+ Mónaco
```

**Hunk 15**

```diff
- Níger
```

**Hunk 16**

```diff
- North Macedonia
+ Níger
```

**Hunk 17**

```diff
+ Pitcairn
```

**Hunk 18**

```diff
- San Martín (parte de Holanda)
+ San Martín (Países Bajos)
```

**Hunk 19**

```diff
- Suazilandia
```

**Hunk 20**

```diff
- Túnez
```

**Hunk 21**

```diff
- Territorios Francéses del Sur
+ Territorios australes franceses
```

**Hunk 22**

```diff
+ Túnez
```

**Hunk 23**

```diff
- United States (US) Minor Outlying Islands
```

**Hunk 24**

```diff
- Virgin Islands (British)
- Virgin Islands (US)
```

**Hunk 25**

```diff
- México
- Calle y número (opcional)
- Ciudad / Población (opcional)
- Estado (opcional)
- Selecciona una opción...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canadá
+ Dirección
+ Población
+ Provincia
+ Elige una opción...
+ Alberta
+ Columbia Británica
+ Manitoba
+ New Brunswick
+ Newfoundland y Labrador
```

**Hunk 26**

```diff
- Product Total
- One on One - 1 session × 1 $45.00
+ Producto Subtotal
+ Una persona - 1 sesión × 1 $45.00
```

**Hunk 27**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
- Place order
+ PayPal
+ Pay via PayPal.
+ He leído y estoy de acuerdo con los términos y condiciones de la web
+ Realizar el pedido
```

### account-en @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/my-account/` (200) · URL C: `http://napt-progressive.localhost:8100/my-account/` (200)
- Líneas main: A 7 · C 7 · Δ −2/+2
- Títulos: A `My account – Nutrition & Personal Training` · C `My account - Nutrition and Personal Training`
- H1: A `my account` · C `my account`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Username or email address *` vs C `Username or email address`).

**Hunk 1**

```diff
- Username or email address *
- Password *
+ Username or email address
+ Password
```

### account-es @ 1024 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/mi-cuenta/` (200) · URL C: `http://napt-progressive.localhost:8100/es/mi-cuenta/` (200)
- Líneas main: A 7 · C 7 · Δ −6/+6
- Títulos: A `Mi cuenta – Nutrition & Personal Training` · C `Mi cuenta - Nutrition and Personal Training`
- H1: A `mi cuenta` · C `mi cuenta`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Iniciar Sesión`/`Contraseña *` vs C `Acceder`/`Contraseña`).

**Hunk 1**

```diff
- Iniciar Sesión
- Nombre de Usuario o email *
- Contraseña *
- Recordarme
- Iniciar Sesión
- ¿Olvidaste tu contraseña?
+ Acceder
+ Nombre de usuario o correo electrónico
+ Contraseña
+ Recuérdame
+ Acceso
+ ¿Olvidaste la contraseña?
```

### home-en @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/` (200) · URL C: `http://napt-progressive.localhost:8100/` (200)
- Líneas main: A 23 · C 22 · Δ −3/+2
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Home - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider de servicios aleatorio en A (`orderby=rand`) y orden fijo en C (excepción aprobada, docs/12). D-84 corregido: `.block-medium-2 .top` vuelve a renderizar el `<p>` con `<strong>` en línea y mayúsculas.

**Hunk 1**

```diff
- Coaching with Carla
```

**Hunk 2**

```diff
- PERSONAL TRAINING
- No matter what your goals are, whether it is getting in shape, loosing some pounds or training for your next race I am here to help you to succeed!
```

**Hunk 3**

```diff
+ PERSONAL TRAINING
+ No matter what your goals are, whether it is getting in shape, loosing some pounds or training for your next race I am here to help you to succeed!
```

### home-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/inicio/` (200) · URL C: `http://napt-progressive.localhost:8100/es/inicio/` (200)
- Líneas main: A 22 · C 22 · Δ −4/+4
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Inicio - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider ES aleatorio en A y orden estable en C «Entrenamiento personal → Coaching de running» (excepción aprobada, docs/12); C usa comillas angulares «» donde A usa comillas rectas (diferencia aprobada explícitamente por el usuario).

**Hunk 1**

```diff
- "LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA"-STEVE SMITH
- Sin trucos, sin "píldoras mágicas" sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
+ «LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA»-STEVE SMITH
+ Sin trucos, sin «píldoras mágicas» sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
```

**Hunk 2**

```diff
- ENTRENAMIENTO PERSONAL
- No importa cuáles sean tus metas, ya sea ponerte en forma, perder algunas libras o entrenar para tu próxima carrera, ¡estoy aquí para ayudarte a tener éxito!
```

**Hunk 3**

```diff
+ ENTRENAMIENTO PERSONAL
+ No importa cuáles sean tus metas, ya sea ponerte en forma, perder algunas libras o entrenar para tu próxima carrera, ¡estoy aquí para ayudarte a tener éxito!
```

### services-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/servicios/` (200) · URL C: `http://napt-progressive.localhost:8100/es/servicios/` (200)
- Líneas main: A 1 · C 13 · Δ −0/+12
- Títulos: A `Servicios – Nutrition & Personal Training` · C `Servicios - Nutrition and Personal Training`
- H1: A `servicios` · C `servicios`
- Clasificación: **esperada** — A sirve `/es/servicios/` sin contenido (solo el H1 `Servicios`); C muestra las 4 tarjetas ES. C es más completo por decisión de migración: diferencia esperada, no defecto.

**Hunk 1**

```diff
+ entrenamiento
+ personal
+ Sin importar cuáles sean tus objetivos, ya sea que te quieras poner en forma, quieras perder algunos kilos o estés entrenando para tu siguiente carreara; estoy aquí para ayudarte a que tengas el mayor de los éxitos
+ coaching
+ de running
+ Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta. Si estas pl…
+ consulta
+ de nutrición
+ Paquetes mensuales de coaching. Plan diario de comidas personalizado, recomendaciones y check-ins semanales.
+ otros
```

### videos-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/videos-es/` (200) · URL C: `http://napt-progressive.localhost:8100/es/videos-es/` (200)
- Líneas main: A 14 · C 14 · Δ −1/+1
- Títulos: A `Videos – Nutrition & Personal Training` · C `Videos - Nutrition and Personal Training`
- H1: A `videos` · C `videos`
- Clasificación: **esperada** — Traducción de la paginación: A `Artículos antiguos` vs C `Entradas anteriores` (WordPress/WooCommerce actualizado).

**Hunk 1**

```diff
- Artículos antiguos
+ Entradas anteriores
```

### contact-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/contacto/` (200) · URL C: `http://napt-progressive.localhost:8100/es/contacto/` (200)
- Líneas main: A 10 · C 10 · Δ −1/+1
- Títulos: A `Contacto – Nutrition & Personal Training` · C `Contacto - Nutrition and Personal Training`
- H1: A `contacto` · C `contacto`
- Clasificación: **esperada** — Traducción de Ninja Forms: A `Campos marcados con * son requeridos` vs C `Los campos marcados con * son obligatorios` (V-15/D-27, diferido); la banda `.contact-parallax` (D-83) ya coincide.

**Hunk 1**

```diff
- Campos marcados con * son requeridos
+ Los campos marcados con * son obligatorios
```

### blog-en @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/blog/` (200) · URL C: `http://napt-progressive.localhost:8100/blog/` (200)
- Líneas main: A 9 · C 9 · Δ −4/+4
- Títulos: A `Blog – Nutrition & Personal Training` · C `Blog - Nutrition and Personal Training`
- H1: A `blog` · C `blog`
- Clasificación: **esperada** — A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y `napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).

**Hunk 1**

```diff
- April 5, 2017
- By isaac
- February 10, 2017
- By isaac
+ December 14, 2026
+ By napt-admin
+ December 14, 2026
+ By napt-admin
```

### product-en @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/product/personal-training-one-on-one-10-sessions/` (200) · URL C: `http://napt-progressive.localhost:8100/product/personal-training-one-on-one-10-sessions/` (200)
- Líneas main: A 30 · C 31 · Δ −8/+9
- Títulos: A `One on One – Nutrition & Personal Training` · C `One on One - Nutrition and Personal Training`
- H1: A `One on One` · C `One on One`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Reviews (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Description Reviews (0)
```

**Hunk 2**

```diff
+ One on One - 1 session
+ $55.00
+ $45.00 (GST not included / GST no incluido)
+ Add to cart
+ Sale!
```

**Hunk 3**

```diff
- Group (max 2 people) - 10 Sessions
- $270.00
- $265.00 (GST not included / GST no incluido)
- Add to cart
- Sale!
```

**Hunk 4**

```diff
- One on One - 1 session
- $55.00
- $45.00 (GST not included / GST no incluido)
+ Group (max 2 people) - 10 Sessions
+ $270.00
+ $265.00 (GST not included / GST no incluido)
```

### product-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/product/una-persona/` (200) · URL C: `http://napt-progressive.localhost:8100/es/product/una-persona/` (200)
- Líneas main: A 30 · C 31 · Δ −11/+12
- Títulos: A `Una persona – Nutrition & Personal Training` · C `Una persona - Nutrition and Personal Training`
- H1: A `Una persona` · C `Una persona`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Valoraciones (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Descripción Valoraciones (0)
```

**Hunk 2**

```diff
- Productos Relacionados
- ¡Oferta!
- Grupo (max 2 personas) - Sesión única
- $45.00
- $38.00 (GST not included / GST no incluido)
- Añadir al carrito
- ¡Oferta!
- Grupo (max 2 personas) - 10 Sesiones
- $270.00
- $265.00 (GST not included / GST no incluido)
+ Productos relacionados
```

**Hunk 3**

```diff
+ Grupo (max 2 personas) - Sesión única
+ $45.00
+ $38.00 (GST not included / GST no incluido)
+ Añadir al carrito
+ ¡Oferta!
```

**Hunk 4**

```diff
+ Añadir al carrito
+ ¡Oferta!
+ En línea (6 semanas)
+ $140.00
+ $120.00 (GST not included / GST no incluido)
```

### cart-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/carrito-de-compras/` (200) · URL C: `http://napt-progressive.localhost:8100/es/carrito-de-compras/` (200)
- Líneas main: A 3 · C 3 · Δ −2/+2
- Títulos: A `Carrito de compras – Nutrition & Personal Training` · C `Carrito de compras - Nutrition and Personal Training`
- H1: A `carrito de compras` · C `carrito de compras`
- Clasificación: **esperada** — Traducciones actualizadas de WooCommerce: A `Tu carrito esta vacío.` / `Regresar a la tienda` vs C `Tu carrito está vacío.` / `Volver a la tienda`.

**Hunk 1**

```diff
- Tu carrito esta vacío.
- Regresar a la tienda
+ Tu carrito está vacío.
+ Volver a la tienda
```

### checkout-en @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/checkout/` (200) · URL C: `http://napt-progressive.localhost:8100/checkout/` (200)
- Líneas main: A 313 · C 294 · Δ −54/+35
- Títulos: A `Checkout – Nutrition & Personal Training` · C `Checkout - Nutrition and Personal Training`
- H1: A `checkout` · C `checkout`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- Returning customer? Click here to login
- First name *
- Last name *
- Company name (optional)
- Country (optional)
- Select a country...
- Åland Islands
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ First name
+ Last name
+ Country / Region
+ Select a country / region...
+ Åland Islands
```

**Hunk 2**

```diff
+ Eswatini
```

**Hunk 3**

```diff
+ Kosovo
```

**Hunk 4**

```diff
- Macao S.A.R., China
+ Macao
```

**Hunk 5**

```diff
- Swaziland
```

**Hunk 6**

```diff
- Turkey
+ Türkiye
```

**Hunk 7**

```diff
- Mexico
- Street address (optional)
- Town / City (optional)
- State / County (optional)
- Select an option...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canada
+ Street address
+ Town / City
+ Province
+ Alberta
+ British Columbia
+ Manitoba
+ New Brunswick
+ Newfoundland and Labrador
+ Northwest Territories
```

**Hunk 8**

```diff
- Product Total
+ Product Subtotal
```

**Hunk 9**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
+ PayPal
+ Pay via PayPal.
+ I have read and agree to the website terms and conditions
```

### checkout-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/caja/` (200) · URL C: `http://napt-progressive.localhost:8100/es/caja/` (200)
- Líneas main: A 313 · C 294 · Δ −78/+59
- Títulos: A `Caja – Nutrition & Personal Training` · C `Caja - Nutrition and Personal Training`
- H1: A `caja` · C `caja`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- ¿Ya te habías registrado? Inicia sesión con tu cuenta aquí
- ¿Tienes un cupón? Clic aquí para canjear tu código
- Dirección principal
- Nombre *
- Apellido *
- Empresa (opcional)
- País (opcional)
- Seleccione un país...
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ ¿Tienes un cupón? Haz clic aquí para introducir tu código
+ Detalles de facturación
+ Nombre
+ Apellidos
+ País / Región
+ Selecciona un país/región...
```

**Hunk 2**

```diff
- Anguilla
+ Anguila
```

**Hunk 3**

```diff
- Bélgica
```

**Hunk 4**

```diff
+ Bélgica
```

**Hunk 5**

```diff
- Costa Rica
+ Costa Rica
```

**Hunk 6**

```diff
- Estados Unidos (US)
+ Estados Unidos (EEUU)
+ Esuatini
```

**Hunk 7**

```diff
- Irán
- Ireland
- Isla Norfolk
- Isla Santa Elena
+ Irán
+ Irlanda
+ Isla Norfolk
+ Isla Santa Elena
```

**Hunk 8**

```diff
+ Islas de ultramar menores de Estados Unidos (EEUU)
```

**Hunk 9**

```diff
- Islas Pitcairn
+ Islas Vírgenes (Británicas)
+ Islas Vírgenes (EEUU)
```

**Hunk 10**

```diff
- Líbano
+ Kosovo
```

**Hunk 11**

```diff
+ Líbano
```

**Hunk 12**

```diff
- Mónaco
- México
- Malí
+ Macedonia del Norte
```

**Hunk 13**

```diff
+ Malí
```

**Hunk 14**

```diff
+ México
+ Mónaco
```

**Hunk 15**

```diff
- Níger
```

**Hunk 16**

```diff
- North Macedonia
+ Níger
```

**Hunk 17**

```diff
+ Pitcairn
```

**Hunk 18**

```diff
- San Martín (parte de Holanda)
+ San Martín (Países Bajos)
```

**Hunk 19**

```diff
- Suazilandia
```

**Hunk 20**

```diff
- Túnez
```

**Hunk 21**

```diff
- Territorios Francéses del Sur
+ Territorios australes franceses
```

**Hunk 22**

```diff
+ Túnez
```

**Hunk 23**

```diff
- United States (US) Minor Outlying Islands
```

**Hunk 24**

```diff
- Virgin Islands (British)
- Virgin Islands (US)
```

**Hunk 25**

```diff
- México
- Calle y número (opcional)
- Ciudad / Población (opcional)
- Estado (opcional)
- Selecciona una opción...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canadá
+ Dirección
+ Población
+ Provincia
+ Elige una opción...
+ Alberta
+ Columbia Británica
+ Manitoba
+ New Brunswick
+ Newfoundland y Labrador
```

**Hunk 26**

```diff
- Product Total
- One on One - 1 session × 1 $45.00
+ Producto Subtotal
+ Una persona - 1 sesión × 1 $45.00
```

**Hunk 27**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
- Place order
+ PayPal
+ Pay via PayPal.
+ He leído y estoy de acuerdo con los términos y condiciones de la web
+ Realizar el pedido
```

### account-en @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/my-account/` (200) · URL C: `http://napt-progressive.localhost:8100/my-account/` (200)
- Líneas main: A 7 · C 7 · Δ −2/+2
- Títulos: A `My account – Nutrition & Personal Training` · C `My account - Nutrition and Personal Training`
- H1: A `my account` · C `my account`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Username or email address *` vs C `Username or email address`).

**Hunk 1**

```diff
- Username or email address *
- Password *
+ Username or email address
+ Password
```

### account-es @ 768 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/mi-cuenta/` (200) · URL C: `http://napt-progressive.localhost:8100/es/mi-cuenta/` (200)
- Líneas main: A 7 · C 7 · Δ −6/+6
- Títulos: A `Mi cuenta – Nutrition & Personal Training` · C `Mi cuenta - Nutrition and Personal Training`
- H1: A `mi cuenta` · C `mi cuenta`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Iniciar Sesión`/`Contraseña *` vs C `Acceder`/`Contraseña`).

**Hunk 1**

```diff
- Iniciar Sesión
- Nombre de Usuario o email *
- Contraseña *
- Recordarme
- Iniciar Sesión
- ¿Olvidaste tu contraseña?
+ Acceder
+ Nombre de usuario o correo electrónico
+ Contraseña
+ Recuérdame
+ Acceso
+ ¿Olvidaste la contraseña?
```

### home-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/inicio/` (200) · URL C: `http://napt-progressive.localhost:8100/es/inicio/` (200)
- Líneas main: A 22 · C 22 · Δ −2/+2
- Títulos: A `Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training.` · C `Inicio - Nutrition and Personal Training`
- H1: A `` · C ``
- Clasificación: **esperada** — Slider ES aleatorio en A y orden estable en C «Entrenamiento personal → Coaching de running» (excepción aprobada, docs/12); C usa comillas angulares «» donde A usa comillas rectas (diferencia aprobada explícitamente por el usuario).

**Hunk 1**

```diff
- "LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA"-STEVE SMITH
- Sin trucos, sin "píldoras mágicas" sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
+ «LA DIFERENCIA ENTRE UNA META Y UN SUEÑO ES UNA FECHA»-STEVE SMITH
+ Sin trucos, sin «píldoras mágicas» sólo conocimiento real sobre sistemas de entrenamiento y nutrición saludable con el objetivo de proporcionar energía apropiada a tu cuerpo y ayudarte a alcanzar cualquier meta que te pr…
```

### services-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/servicios/` (200) · URL C: `http://napt-progressive.localhost:8100/es/servicios/` (200)
- Líneas main: A 1 · C 13 · Δ −0/+12
- Títulos: A `Servicios – Nutrition & Personal Training` · C `Servicios - Nutrition and Personal Training`
- H1: A `servicios` · C `servicios`
- Clasificación: **esperada** — A sirve `/es/servicios/` sin contenido (solo el H1 `Servicios`); C muestra las 4 tarjetas ES. C es más completo por decisión de migración: diferencia esperada, no defecto.

**Hunk 1**

```diff
+ entrenamiento
+ personal
+ Sin importar cuáles sean tus objetivos, ya sea que te quieras poner en forma, quieras perder algunos kilos o estés entrenando para tu siguiente carreara; estoy aquí para ayudarte a que tengas el mayor de los éxitos
+ coaching
+ de running
+ Ya sea que quieras completar tus primeros 5km, establecer tu mejor marca o correr un ultra maratón, mi plan de entrenamiento diseñado específicamente a tus necesidades y objetivos te ayudará a lograr tu meta. Si estas pl…
+ consulta
+ de nutrición
+ Paquetes mensuales de coaching. Plan diario de comidas personalizado, recomendaciones y check-ins semanales.
+ otros
```

### videos-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/videos-es/` (200) · URL C: `http://napt-progressive.localhost:8100/es/videos-es/` (200)
- Líneas main: A 14 · C 14 · Δ −1/+1
- Títulos: A `Videos – Nutrition & Personal Training` · C `Videos - Nutrition and Personal Training`
- H1: A `videos` · C `videos`
- Clasificación: **esperada** — Traducción de la paginación: A `Artículos antiguos` vs C `Entradas anteriores` (WordPress/WooCommerce actualizado).

**Hunk 1**

```diff
- Artículos antiguos
+ Entradas anteriores
```

### contact-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/contacto/` (200) · URL C: `http://napt-progressive.localhost:8100/es/contacto/` (200)
- Líneas main: A 10 · C 10 · Δ −1/+1
- Títulos: A `Contacto – Nutrition & Personal Training` · C `Contacto - Nutrition and Personal Training`
- H1: A `contacto` · C `contacto`
- Clasificación: **esperada** — Traducción de Ninja Forms: A `Campos marcados con * son requeridos` vs C `Los campos marcados con * son obligatorios` (V-15/D-27, diferido); la banda `.contact-parallax` (D-83) ya coincide.

**Hunk 1**

```diff
- Campos marcados con * son requeridos
+ Los campos marcados con * son obligatorios
```

### blog-en @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/blog/` (200) · URL C: `http://napt-progressive.localhost:8100/blog/` (200)
- Líneas main: A 9 · C 9 · Δ −4/+4
- Títulos: A `Blog – Nutrition & Personal Training` · C `Blog - Nutrition and Personal Training`
- H1: A `blog` · C `blog`
- Clasificación: **esperada** — A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y `napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).

**Hunk 1**

```diff
- April 5, 2017
- By isaac
- February 10, 2017
- By isaac
+ December 14, 2026
+ By napt-admin
+ December 14, 2026
+ By napt-admin
```

### product-en @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/product/personal-training-one-on-one-10-sessions/` (200) · URL C: `http://napt-progressive.localhost:8100/product/personal-training-one-on-one-10-sessions/` (200)
- Líneas main: A 30 · C 31 · Δ −6/+7
- Títulos: A `One on One – Nutrition & Personal Training` · C `One on One - Nutrition and Personal Training`
- H1: A `One on One` · C `One on One`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Reviews (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Description Reviews (0)
```

**Hunk 2**

```diff
- One on One - 1 session
- $55.00
- $45.00 (GST not included / GST no incluido)
+ Group (max 2 people) - Single session
+ $45.00
+ $38.00 (GST not included / GST no incluido)
```

**Hunk 3**

```diff
- Group (max 2 people) - Single session
- $45.00
- $38.00 (GST not included / GST no incluido)
+ One on One - 1 session
+ $55.00
+ $45.00 (GST not included / GST no incluido)
```

### product-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/product/una-persona/` (200) · URL C: `http://napt-progressive.localhost:8100/es/product/una-persona/` (200)
- Líneas main: A 30 · C 31 · Δ −11/+12
- Títulos: A `Una persona – Nutrition & Personal Training` · C `Una persona - Nutrition and Personal Training`
- H1: A `Una persona` · C `Una persona`
- Clasificación: **esperada** — A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña Valoraciones (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).

**Hunk 1**

```diff
+ Descripción Valoraciones (0)
```

**Hunk 2**

```diff
- Productos Relacionados
- ¡Oferta!
- Una persona - 1 sesión
- $55.00
- $45.00 (GST not included / GST no incluido)
- Añadir al carrito
+ Productos relacionados
```

**Hunk 3**

```diff
- En línea (6 semanas)
- $140.00
- $120.00 (GST not included / GST no incluido)
- Añadir al carrito
- ¡Oferta!
```

**Hunk 4**

```diff
+ Añadir al carrito
+ ¡Oferta!
+ Una persona - 1 sesión
+ $55.00
+ $45.00 (GST not included / GST no incluido)
+ Añadir al carrito
+ ¡Oferta!
+ Grupo (max 2 personas) - Sesión única
+ $45.00
+ $38.00 (GST not included / GST no incluido)
```

### cart-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/carrito-de-compras/` (200) · URL C: `http://napt-progressive.localhost:8100/es/carrito-de-compras/` (200)
- Líneas main: A 3 · C 3 · Δ −2/+2
- Títulos: A `Carrito de compras – Nutrition & Personal Training` · C `Carrito de compras - Nutrition and Personal Training`
- H1: A `carrito de compras` · C `carrito de compras`
- Clasificación: **esperada** — Traducciones actualizadas de WooCommerce: A `Tu carrito esta vacío.` / `Regresar a la tienda` vs C `Tu carrito está vacío.` / `Volver a la tienda`.

**Hunk 1**

```diff
- Tu carrito esta vacío.
- Regresar a la tienda
+ Tu carrito está vacío.
+ Volver a la tienda
```

### checkout-en @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/checkout/` (200) · URL C: `http://napt-progressive.localhost:8100/checkout/` (200)
- Líneas main: A 313 · C 294 · Δ −54/+35
- Títulos: A `Checkout – Nutrition & Personal Training` · C `Checkout - Nutrition and Personal Training`
- H1: A `checkout` · C `checkout`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- Returning customer? Click here to login
- First name *
- Last name *
- Company name (optional)
- Country (optional)
- Select a country...
- Åland Islands
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ First name
+ Last name
+ Country / Region
+ Select a country / region...
+ Åland Islands
```

**Hunk 2**

```diff
+ Eswatini
```

**Hunk 3**

```diff
+ Kosovo
```

**Hunk 4**

```diff
- Macao S.A.R., China
+ Macao
```

**Hunk 5**

```diff
- Swaziland
```

**Hunk 6**

```diff
- Turkey
+ Türkiye
```

**Hunk 7**

```diff
- Mexico
- Street address (optional)
- Town / City (optional)
- State / County (optional)
- Select an option...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canada
+ Street address
+ Town / City
+ Province
+ Alberta
+ British Columbia
+ Manitoba
+ New Brunswick
+ Newfoundland and Labrador
+ Northwest Territories
```

**Hunk 8**

```diff
- Product Total
+ Product Subtotal
```

**Hunk 9**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
+ PayPal
+ Pay via PayPal.
+ I have read and agree to the website terms and conditions
```

### checkout-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/caja/` (200) · URL C: `http://napt-progressive.localhost:8100/es/caja/` (200)
- Líneas main: A 313 · C 294 · Δ −78/+59
- Títulos: A `Caja – Nutrition & Personal Training` · C `Caja - Nutrition and Personal Training`
- H1: A `caja` · C `caja`
- Clasificación: **esperada** — Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.

**Hunk 1**

```diff
- ¿Ya te habías registrado? Inicia sesión con tu cuenta aquí
- ¿Tienes un cupón? Clic aquí para canjear tu código
- Dirección principal
- Nombre *
- Apellido *
- Empresa (opcional)
- País (opcional)
- Seleccione un país...
+ "One on One - 1 session" has been added to your cart.
+ View cart
+ ¿Tienes un cupón? Haz clic aquí para introducir tu código
+ Detalles de facturación
+ Nombre
+ Apellidos
+ País / Región
+ Selecciona un país/región...
```

**Hunk 2**

```diff
- Anguilla
+ Anguila
```

**Hunk 3**

```diff
- Bélgica
```

**Hunk 4**

```diff
+ Bélgica
```

**Hunk 5**

```diff
- Costa Rica
+ Costa Rica
```

**Hunk 6**

```diff
- Estados Unidos (US)
+ Estados Unidos (EEUU)
+ Esuatini
```

**Hunk 7**

```diff
- Irán
- Ireland
- Isla Norfolk
- Isla Santa Elena
+ Irán
+ Irlanda
+ Isla Norfolk
+ Isla Santa Elena
```

**Hunk 8**

```diff
+ Islas de ultramar menores de Estados Unidos (EEUU)
```

**Hunk 9**

```diff
- Islas Pitcairn
+ Islas Vírgenes (Británicas)
+ Islas Vírgenes (EEUU)
```

**Hunk 10**

```diff
- Líbano
+ Kosovo
```

**Hunk 11**

```diff
+ Líbano
```

**Hunk 12**

```diff
- Mónaco
- México
- Malí
+ Macedonia del Norte
```

**Hunk 13**

```diff
+ Malí
```

**Hunk 14**

```diff
+ México
+ Mónaco
```

**Hunk 15**

```diff
- Níger
```

**Hunk 16**

```diff
- North Macedonia
+ Níger
```

**Hunk 17**

```diff
+ Pitcairn
```

**Hunk 18**

```diff
- San Martín (parte de Holanda)
+ San Martín (Países Bajos)
```

**Hunk 19**

```diff
- Suazilandia
```

**Hunk 20**

```diff
- Túnez
```

**Hunk 21**

```diff
- Territorios Francéses del Sur
+ Territorios australes franceses
```

**Hunk 22**

```diff
+ Túnez
```

**Hunk 23**

```diff
- United States (US) Minor Outlying Islands
```

**Hunk 24**

```diff
- Virgin Islands (British)
- Virgin Islands (US)
```

**Hunk 25**

```diff
- México
- Calle y número (opcional)
- Ciudad / Población (opcional)
- Estado (opcional)
- Selecciona una opción...
- Ciudad de México
- Jalisco
- Nuevo León
- Aguascalientes
- Baja California
+ Canadá
+ Dirección
+ Población
+ Provincia
+ Elige una opción...
+ Alberta
+ Columbia Británica
+ Manitoba
+ New Brunswick
+ Newfoundland y Labrador
```

**Hunk 26**

```diff
- Product Total
- One on One - 1 session × 1 $45.00
+ Producto Subtotal
+ Una persona - 1 sesión × 1 $45.00
```

**Hunk 27**

```diff
- Cash on delivery
- Pay with cash upon delivery.
- PayPal Express Checkout
- I have read and agree to the website terms and conditions *
- Place order
+ PayPal
+ Pay via PayPal.
+ He leído y estoy de acuerdo con los términos y condiciones de la web
+ Realizar el pedido
```

### account-en @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/my-account/` (200) · URL C: `http://napt-progressive.localhost:8100/my-account/` (200)
- Líneas main: A 7 · C 7 · Δ −2/+2
- Títulos: A `My account – Nutrition & Personal Training` · C `My account - Nutrition and Personal Training`
- H1: A `my account` · C `my account`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Username or email address *` vs C `Username or email address`).

**Hunk 1**

```diff
- Username or email address *
- Password *
+ Username or email address
+ Password
```

### account-es @ 390 — esperada

- URL A: `http://napt-legacy.localhost:8080/es/mi-cuenta/` (200) · URL C: `http://napt-progressive.localhost:8100/es/mi-cuenta/` (200)
- Líneas main: A 7 · C 7 · Δ −6/+6
- Títulos: A `Mi cuenta – Nutrition & Personal Training` · C `Mi cuenta - Nutrition and Personal Training`
- H1: A `mi cuenta` · C `mi cuenta`
- Clasificación: **esperada** — Traducciones de WooCommerce 11 en la pantalla de acceso (A `Iniciar Sesión`/`Contraseña *` vs C `Acceder`/`Contraseña`).

**Hunk 1**

```diff
- Iniciar Sesión
- Nombre de Usuario o email *
- Contraseña *
- Recordarme
- Iniciar Sesión
- ¿Olvidaste tu contraseña?
+ Acceder
+ Nombre de usuario o correo electrónico
+ Contraseña
+ Recuérdame
+ Acceso
+ ¿Olvidaste la contraseña?
```

## Títulos de documento

| Página | Título A | Título C | Estado |
|---|---|---|---|
| `home-en` | Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training. | Home - Nutrition and Personal Training | difiere |
| `home-es` | Nutrition & Personal Training – Nutrition and Personal training by Carla Rodriguez Dimitrescu specializes in healthy nutrition as well as competitive nutrition linked to personal training. | Inicio - Nutrition and Personal Training | difiere |
| `about-en` | About us – Nutrition & Personal Training | About us - Nutrition and Personal Training | difiere |
| `about-es` | Acerca de nosotros – Nutrition & Personal Training | Acerca de nosotros - Nutrition and Personal Training | difiere |
| `services-en` | Products – Nutrition & Personal Training | Services - Nutrition and Personal Training | difiere |
| `services-es` | Servicios – Nutrition & Personal Training | Servicios - Nutrition and Personal Training | difiere |
| `videos-en` | Videos – Nutrition & Personal Training | Videos - Nutrition and Personal Training | difiere |
| `videos-es` | Videos – Nutrition & Personal Training | Videos - Nutrition and Personal Training | difiere |
| `contact-en` | Contact – Nutrition & Personal Training | Contact - Nutrition and Personal Training | difiere |
| `contact-es` | Contacto – Nutrition & Personal Training | Contacto - Nutrition and Personal Training | difiere |
| `terms-en` | Terms and conditions – Nutrition & Personal Training | Terms and conditions - Nutrition and Personal Training | difiere |
| `terms-es` | Términos y condiciones – Nutrition & Personal Training | Términos y condiciones - Nutrition and Personal Training | difiere |
| `blog-en` | Blog – Nutrition & Personal Training | Blog - Nutrition and Personal Training | difiere |
| `blog-es` | Blog – Nutrition & Personal Training | Blog - Nutrition and Personal Training | difiere |
| `shop-en` | Shop – Nutrition & Personal Training | Shop - Nutrition and Personal Training | difiere |
| `product-en` | One on One – Nutrition & Personal Training | One on One - Nutrition and Personal Training | difiere |
| `product-es` | Una persona – Nutrition & Personal Training | Una persona - Nutrition and Personal Training | difiere |
| `cart-en` | Cart – Nutrition & Personal Training | Cart - Nutrition and Personal Training | difiere |
| `cart-es` | Carrito de compras – Nutrition & Personal Training | Carrito de compras - Nutrition and Personal Training | difiere |
| `checkout-en` | Checkout – Nutrition & Personal Training | Checkout - Nutrition and Personal Training | difiere |
| `checkout-es` | Caja – Nutrition & Personal Training | Caja - Nutrition and Personal Training | difiere |
| `account-en` | My account – Nutrition & Personal Training | My account - Nutrition and Personal Training | difiere |
| `account-es` | Mi cuenta – Nutrition & Personal Training | Mi cuenta - Nutrition and Personal Training | difiere |
| `shop-es` | — | — | igual |

El separador y el nombre del sitio difieren de forma global (`–` + `&` en A vs `-` + `and` en C) y la home EN de A usa un `<title>` largo tipo descripción; se registra como diferencia SEO, no como defecto visual.

## Normalización y exclusiones

- Entidades HTML: `innerText` ya las decodifica.
- Comillas tipográficas → rectas; `–`/`—`/`−` → `-`; `…` → `...`.
- NBSP, zero-width y espacios colapsados; saltos = fronteras de bloque (el wrapping no cuenta).
- Líneas vacías y duplicados consecutivos eliminados.
- Zonas volátiles excluidas del DOM:
  - `script,style,noscript,template` — código, no texto visible.
  - `#wpadminbar` — barra de administración.
  - `.lang-item,.language-container,.pll-switcher-flag,.polylang-item,.pll-switcher,.pll-switcher-select,.wpml-ls,.trp-language-switcher` — selector de idioma (implementación distinta, no es contenido).
  - `#cookie-law-info-bar,.cli-modal,.cli-modal-backdrop,.cky-consent-container,[class*=cookie-consent],[id*=cookie-law]` — aviso de cookies.
  - `input[type=hidden]` — nonces y tokens de formulario.
  - `.screen-reader-text,.sr-only,[class*=visually-hidden]` — texto oculto solo para lectores de pantalla (WooCommerce 9+ lo añade en precios).
- Líneas volátiles descartadas: nonces, hashes hexadecimales ≥16, horas sueltas y sellos de fecha/hora.
- Se compara por secciones para no mezclar el defecto global del footer con el contenido.

## No comparables

| Página | Viewport | A | C | Motivo |
|---|---|---:|---:|---|
| `shop-es` | 1440 | 404 | 404 | A: HTTP 404 en /es/tienda/ · C: HTTP 404 en /es/tienda/ |
| `shop-es` | 1024 | 404 | 404 | A: HTTP 404 en /es/tienda/ · C: HTTP 404 en /es/tienda/ |
| `shop-es` | 768 | 404 | 404 | A: HTTP 404 en /es/tienda/ · C: HTTP 404 en /es/tienda/ |
| `shop-es` | 390 | 404 | 404 | A: HTTP 404 en /es/tienda/ · C: HTTP 404 en /es/tienda/ |

## Criterio de aceptación

- Las 96 vistas quedan clasificadas: contenido `idéntico`, `difiere` o `no comparable`, y cada vista con diferencias queda etiquetada como `esperada`, `esperada + defecto` o `revisar`.
- El defecto del footer (contacto + firma ausentes) se reporta una sola vez y afecta a las 92 vistas comparables.
- `/es/tienda/` (4 vistas) queda `no comparable` porque responde 404 en A y en C; AUD-03 sigue abierto y no se inventa contenido para forzar la comparación.

