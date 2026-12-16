/**
 * Fuente única del alcance de paridad A↔C para los scripts de QA del Plan C.
 *
 * A = napt-legacy (solo lectura, vía HTTP).
 * C = napt-progressive.
 *
 * 23 páginas equivalentes × 4 viewports = 92 vistas.
 * + 4 vistas extra de `/es/tienda/` (AUD-03) = 96 vistas de alcance.
 *
 * `/es/tienda/` responde 404 en A y en C (página ES de tienda no importada,
 * D-21/AUD-03): los scripts la solicitan igualmente y la clasifican como
 * `no comparable` para que la ausencia sea explícita y medible.
 */

export const A_BASE = (process.env.NAPT_A_BASE || 'http://napt-legacy.localhost:8080').replace(/\/$/, '');
export const C_BASE = (process.env.NAPT_C_BASE || 'http://napt-progressive.localhost:8100').replace(/\/$/, '');

export const VIEWPORTS = [
  { name: '1440', width: 1440, height: 900 },
  { name: '1024', width: 1024, height: 900 },
  { name: '768', width: 768, height: 1024 },
  { name: '390', width: 390, height: 844 },
];

/**
 * Producto comprable para preparar el checkout en contexto aislado.
 * A: 137 «One on One — 1 session». C: 13 «personal-training-one-on-one-1-session».
 */
export const CART_PRODUCT = { a: 137, c: 13 };

/**
 * type:
 *   - content:  exige 200.
 *   - account:  contexto anónimo; exige 200 en `expectedPath`.
 *   - checkout: añade producto al carrito; exige 200 en `expectedPath`.
 */
export const PAGES = [
  { name: 'home-en', url: '/', type: 'content' },
  { name: 'home-es', url: '/es/inicio/', type: 'content' },
  { name: 'about-en', url: '/about-us/', type: 'content' },
  { name: 'about-es', url: '/es/nosotros/', type: 'content' },
  { name: 'services-en', url: '/services/', type: 'content' },
  { name: 'services-es', url: '/es/servicios/', type: 'content' },
  { name: 'videos-en', url: '/videos/', type: 'content' },
  { name: 'videos-es', url: '/es/videos-es/', type: 'content' },
  { name: 'contact-en', url: '/contact/', type: 'content' },
  { name: 'contact-es', url: '/es/contacto/', type: 'content' },
  { name: 'terms-en', url: '/terms-and-conditions/', type: 'content' },
  { name: 'terms-es', url: '/es/terminos-y-condiciones/', type: 'content' },
  { name: 'blog-en', url: '/blog/', type: 'content' },
  { name: 'blog-es', url: '/es/blog-es/', type: 'content' },
  { name: 'shop-en', url: '/shop/', type: 'content' },
  { name: 'product-en', url: '/product/personal-training-one-on-one-10-sessions/', type: 'content' },
  { name: 'product-es', url: '/es/product/una-persona/', type: 'content' },
  { name: 'cart-en', url: '/cart/', type: 'content' },
  { name: 'cart-es', url: '/es/carrito-de-compras/', type: 'content' },
  { name: 'checkout-en', url: '/checkout/', type: 'checkout', expectedPath: '/checkout/' },
  { name: 'checkout-es', url: '/es/caja/', type: 'checkout', expectedPath: '/es/caja/' },
  { name: 'account-en', url: '/my-account/', type: 'account', expectedPath: '/my-account/' },
  { name: 'account-es', url: '/es/mi-cuenta/', type: 'account', expectedPath: '/es/mi-cuenta/' },
];

/**
 * Vistas extra del alcance aprobado (AUD-03). No hay equivalente en A: la
 * página ES de tienda no existe en ninguno de los dos entornos. Se solicitan
 * para dejar constancia del 404 y no inventar contenido.
 */
export const EXTRA_VIEWS = [
  {
    name: 'shop-es',
    url: '/es/tienda/',
    type: 'content',
    expectation:
      'AUD-03: `/es/tienda/` no existe en A ni en C (página ES de tienda sin importar, D-21); ' +
      'la vista se solicita y se clasifica como no comparable.',
  },
];

/**
 * Causas documentadas de las diferencias de CONTENIDO (`main.main`) por página.
 * `defect: true` marca que, además de la causa esperada, el diff contiene una
 * diferencia no justificada por lo aprobado que debe corregirse.
 * Las páginas ausentes que difieran se clasifican como `revisar`.
 */
export const MAIN_EXPECTATIONS = {
  'home-en': {
    defect: true,
    defectRequiresText: ['NUTRITION & PERSONAL TRAINING addresses both'],
    reason:
      'Slider de servicios aleatorio en A (`orderby=rand`) y orden fijo en C (excepción aprobada, docs/12). ' +
      'D-84 corregido: `.block-medium-2 .top` vuelve a renderizar el `<p>` con `<strong>` en línea y mayúsculas.',
    defectReason:
      'Slider de servicios aleatorio en A (`orderby=rand`) y orden fijo en C (excepción aprobada, docs/12). ' +
      'Además, el bloque «NUTRITION & PERSONAL TRAINING…» se parte en 4 bloques en C y pierde las mayúsculas ' +
      'del original (D-84): diferencia de marcado/estilo a corregir.',
  },
  'home-es': {
    reason:
      'Slider ES aleatorio en A y orden estable en C «Entrenamiento personal → Coaching de running» ' +
      '(excepción aprobada, docs/12); C usa comillas angulares «» donde A usa comillas rectas ' +
      '(diferencia aprobada explícitamente por el usuario).',
  },
  'services-es': {
    reason:
      'A sirve `/es/servicios/` sin contenido (solo el H1 `Servicios`); C muestra las 4 tarjetas ES. ' +
      'C es más completo por decisión de migración: diferencia esperada, no defecto.',
  },
  'blog-es': {
    reason: 'A no lista artículos en `/es/blog-es/`; C muestra las traducciones (NF-3, aprobado).',
  },
  'videos-es': {
    reason:
      'Traducción de la paginación: A `Artículos antiguos` vs C `Entradas anteriores` (WordPress/WooCommerce actualizado).',
  },
  'contact-en': {
    defect: true,
    defectRequiresText: ['contact us', "I'd love to be able to help you"],
    reason: 'Sin diferencia de contenido tras restaurar la banda `.contact-parallax` (D-83).',
    defectReason:
      'C omite la banda `.contact-parallax` con el H1 `contact us` y el subtítulo ' +
      "`I'd love to be able to help you` que A muestra (D-83): defecto de contenido.",
  },
  'contact-es': {
    defect: true,
    defectRequiresText: ['contáctanos', 'Me encantaría poder ayudarte'],
    reason:
      'Traducción de Ninja Forms: A `Campos marcados con * son requeridos` vs C `Los campos marcados con * son obligatorios` ' +
      '(V-15/D-27, diferido); la banda `.contact-parallax` (D-83) ya coincide.',
    defectReason:
      'C omite la banda `.contact-parallax` con el H1 `contáctanos` y el subtítulo ' +
      '`Me encantaría poder ayudarte` que A muestra (D-83): defecto de contenido.',
  },
  'blog-en': {
    reason:
      'A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y ' +
      '`napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).',
  },
  'cart-es': {
    reason:
      'Traducciones actualizadas de WooCommerce: A `Tu carrito esta vacío.` / `Regresar a la tienda` vs C `Tu carrito está vacío.` / `Volver a la tienda`.',
  },
  'account-en': {
    reason:
      'Traducciones de WooCommerce 11 en la pantalla de acceso (A `Username or email address *` vs C `Username or email address`).',
  },
  'account-es': {
    reason:
      'Traducciones de WooCommerce 11 en la pantalla de acceso (A `Iniciar Sesión`/`Contraseña *` vs C `Acceder`/`Contraseña`).',
  },
  'product-en': {
    defect: true,
    defectRequiresText: ['GST not included'],
    reason:
      'A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña ' +
      'Reviews (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).',
    defectReason:
      'A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido). ' +
      'Además C omite el sufijo `(GST not included / GST no incluido)` de todos los precios (V-04): defecto.',
  },
  'product-es': {
    defect: true,
    defectRequiresText: ['GST not included'],
    reason:
      'A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido) y la pestaña ' +
      'Valoraciones (V-16 diferido). El sufijo `(GST not included / GST no incluido)` ya coincide (V-04 corregido).',
    defectReason:
      'A muestra PayPal Express y relacionados aleatorios (`orderby=rand`, T-019 diferido). ' +
      'Además C omite el sufijo `(GST not included / GST no incluido)` de todos los precios (V-04): defecto.',
  },
  'checkout-en': {
    reason:
      'Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa ' +
      'checkout por bloques + PayPal sandbox; E2E D-48/T-019.',
  },
  'checkout-es': {
    reason:
      'Checkout distinto por diseño: A usa el shortcode legacy con PayPal Express; C usa ' +
      'checkout por bloques + PayPal sandbox; E2E D-48/T-019.',
  },
  'shop-es': {
    reason: 'AUD-03: `/es/tienda/` responde 404 en A y en C; sin equivalente ni contenido.',
  },
};

/**
 * Causas esperadas de diferencia VISUAL (pixel/geometría) por página.
 * `defect: true` marca que la diferencia conocida es un defecto a corregir.
 */
export const VISUAL_EXPECTATIONS = {
  'home-en': {
    defect: true,
    defectRequiresCheck: { key: 'homeStrongParagraph' },
    cause:
      'Slider de servicios aleatorio en A; C tiene orden fijo (excepción aprobada, docs/12). ' +
      'D-84 corregido: `.block-medium-2 .top` renderiza `<p>` con `<strong>` en línea y mayúsculas.',
    defectCause:
      'Slider de servicios aleatorio en A; C tiene orden fijo (excepción aprobada, docs/12). ' +
      'Además, el bloque «NUTRITION & PERSONAL TRAINING…» pierde el `<p>` y las mayúsculas (D-84): defecto.',
  },
  'home-es': {
    cause: 'Slider ES aleatorio en A; C tiene orden fijo (excepción aprobada, docs/12).',
  },
  'services-es': {
    cause: 'A sirve `/es/servicios/` vacío (solo H1); C muestra las 4 tarjetas ES.',
    structuralExempt: true,
  },
  'blog-es': {
    cause: 'A no lista artículos en `/es/blog-es/`; C muestra las traducciones (NF-3).',
  },
  'blog-en': {
    cause: 'A publica los posts con fecha 2017 y autor `isaac`; C los muestra con 2026-12-14 y `napt-admin` (V-18, diferido; sin impacto de layout; ver C-10-02).',
  },
  'videos-es': {
    cause: 'Etiqueta de paginación distinta (traducción).',
  },
  'product-en': {
    defect: true,
    defectRequiresCheck: { key: 'gstSuffix', contains: 'GST' },
    cause: 'Relacionados aleatorios en A (`orderby=rand`), PayPal Express (T-019) y pestaña Reviews (V-16 diferido); sufijo GST presente (V-04 corregido).',
    defectCause: 'Relacionados aleatorios en A (`orderby=rand`) y PayPal Express (T-019); C omite el sufijo de GST en precios (V-04 / ver C-10-02).',
  },
  'product-es': {
    defect: true,
    defectRequiresCheck: { key: 'gstSuffix', contains: 'GST' },
    cause: 'Relacionados aleatorios en A (`orderby=rand`), PayPal Express (T-019) y pestaña Valoraciones (V-16 diferido); sufijo GST presente (V-04 corregido).',
    defectCause: 'Relacionados aleatorios en A (`orderby=rand`) y PayPal Express (T-019); C omite el sufijo de GST en precios (V-04 / ver C-10-02).',
  },
  'cart-en': {
    cause: 'A renderiza PayPal Express en el carrito (plugin legacy); T-019.',
  },
  'cart-es': {
    cause: 'A renderiza PayPal Express y usa traducciones antiguas; T-019.',
  },
  'checkout-en': {
    cause: 'A usa checkout por shortcode con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.',
  },
  'checkout-es': {
    cause: 'A usa checkout por shortcode con PayPal Express; C usa checkout por bloques + PayPal sandbox; E2E D-48/T-019.',
  },
  'account-en': {
    cause: 'Etiquetas de WooCommerce 11 (traducción).',
  },
  'account-es': {
    cause: 'Etiquetas de WooCommerce 11 (traducción).',
  },
  'contact-en': {
    defect: true,
    blocking: true,
    defectRequiresCheck: { key: 'contactParallax' },
    cause:
      'Banda `.contact-parallax` restaurada 1:1 (D-83, 810 px a 1440 y 760 px a 390). El Δ de main (−14 px) ' +
      'restante es la altura del formulario Ninja Forms 3.16 vs 3.4 (V-15 diferido).',
    defectCause:
      'C omite la banda `.contact-parallax` con `contact us` / `I\'d love to be able to help you` que A sí muestra (D-83); bloqueante.',
  },
  'contact-es': {
    defect: true,
    blocking: true,
    defectRequiresCheck: { key: 'contactParallax' },
    cause:
      'Banda `.contact-parallax` restaurada 1:1 (D-83). El Δ de main (−14 px) restante es la altura del ' +
      'formulario Ninja Forms 3.16 vs 3.4 (V-15 diferido).',
    defectCause:
      'C omite la banda `.contact-parallax` con `contáctanos` / `Me encantaría poder ayudarte` que A sí muestra (D-83); bloqueante.',
  },
  'shop-es': {
    cause: 'AUD-03: `/es/tienda/` responde 404 en A y en C; sin equivalente ni contenido.',
  },
};

export const localPath = (url) => {
  try {
    const parsed = new URL(url);
    return parsed.pathname + parsed.search;
  } catch {
    return url;
  }
};

export const normalizePath = (value) => {
  const cleaned = (value || '').split(/[?#]/)[0];
  return cleaned.length > 1 ? cleaned.replace(/\/+$/, '') : cleaned;
};

export const matchesExpectedPath = (finalUrl, expectedPath) => {
  if (!expectedPath) return true;
  try {
    return normalizePath(new URL(finalUrl).pathname) === normalizePath(expectedPath);
  } catch {
    return false;
  }
};

export async function addProductToCart(context, base, productId) {
  try {
    const response = await context.request.get(`${base}/?add-to-cart=${productId}`, {
      maxRedirects: 5,
      timeout: 30000,
      failOnStatusCode: false,
    });
    return { ok: response.ok(), status: response.status(), url: response.url() };
  } catch (error) {
    return { ok: false, status: 0, url: '', error: error.message };
  }
}
