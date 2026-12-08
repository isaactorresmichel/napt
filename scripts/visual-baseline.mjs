/**
 * Captura baseline visual del sitio legacy (A) y genera `manifest.json`.
 *
 * Uso:
 *   node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 docs/visual-baseline
 *
 * Requiere:
 *   npm install
 *   npx playwright install chromium
 *
 * Reglas:
 *   - Cada página debe responder 200 antes de capturar (los 3xx se siguen,
 *     así que se valida el status final). Si alguna falla, el script termina
 *     con exit code 1 y lista las páginas fallidas.
 *   - La home ES canónica es /es/inicio/; /es/ es un alias 301.
 *   - `shop-es` NO se captura: la página ES del Shop (ID 480) está en borrador
 *     y sin slug, `/es/tienda/` es 404 en A y solo un objetivo de B.
 *   - Los productos usan la base de permalinks de WooCommerce: `/product/<slug>/`
 *     y `/es/product/<slug>/`. Sin esa base, `/es/una-persona/` responde 404.
 *   - `account` se captura en contexto anónimo y aislado; el destino final tras
 *     seguir redirects debe ser la ruta esperada de la página
 *     (`/my-account/` EN, `/es/mi-cuenta/` ES).
 *   - `checkout` se captura solo si hay un producto comprable en el carrito y el
 *     destino final es la ruta esperada de la página con status 200
 *     (`/checkout/` EN, `/es/caja/` ES). Si redirige al carrito, a login o a
 *     otra ruta, la entrada queda sin capturar y es fallo de aceptación.
 *   - Si NO se puede añadir el producto al carrito, el checkout no se puede
 *     preparar: eso es un fallo real (exit 1), no una no-captura silenciosa.
 *   - Cualquier entrada no capturada —force SSL, redirect a carrito/login u
 *     otra ruta, error de red o status distinto de 200— es fallo de aceptación
 *     y hace que el script termine con exit code 1.
 *   - Cada entrada del manifiesto documenta: página, breakpoint, URL
 *     solicitada, URL final, status, capturada sí/no, causa y razón.
 *   - El manifiesto incluye un `summary` con `captured`, `notCaptured` y
 *     `failures`, más `notCapturedByForceSsl`, que cuenta todas las entradas
 *     con causa `force-ssl` (capturadas o no).
 *
 * Baseline esperado de A: 23 páginas × 4 breakpoints = 92 entradas,
 * 92 capturadas, 0 no capturadas, 0 fallos y 0 force SSL. A local sirve HTTP
 * con `woocommerce_force_ssl_checkout=no` en la BD local importada; ese
 * override es solo local y no forma parte del snapshot de A.
 *
 * Exit code:
 *   - 1 si cualquier entrada queda sin capturar (error de red, status != 200,
 *     redirect de checkout/cuenta fuera de la ruta esperada, force SSL o
 *     carrito no preparable).
 *   - 0 solo si las 92 entradas se capturaron.
 */
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';

const base = (process.argv[2] || 'http://napt-legacy.localhost:8080').replace(/\/$/, '');
const outDir = process.argv[3] || 'docs/visual-baseline';

const breakpoints = [
  { name: '1440', width: 1440, height: 900 },
  { name: '1024', width: 1024, height: 900 },
  { name: '768', width: 768, height: 1024 },
  { name: '390', width: 390, height: 844 },
];

// Producto "One on One — 1 session" (ID 137), comprable y con stock.
const CART_PRODUCT_ID = 137;

/**
 * Páginas excluidas del baseline. No se solicitan ni se capturan; se
 * documentan en el manifiesto para que la ausencia sea explícita.
 */
const excluded = [
  {
    page: 'shop-es',
    url: '/es/tienda/',
    reason:
      'La página ES del Shop (ID 480) está en borrador y sin slug; ' +
      '`/es/tienda/` responde 404 en A. Es un objetivo de B, no una URL publicada de A.',
  },
];

/**
 * type:
 *   - 'content': página estándar; exige 200 y captura en la URL solicitada.
 *   - 'account': contexto anónimo; sigue redirects y exige 200 en `expectedPath`.
 *   - 'checkout': añade un producto al carrito antes; exige 200 en `expectedPath`.
 *
 * `expectedPath` es la ruta canónica que debe tener la URL final de la página;
 * solo se declara en las páginas con redirect controlado (checkout y cuenta).
 */
const pages = [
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

const entries = [];

const localPath = (url) => {
  try {
    const parsed = new URL(url);
    return parsed.pathname + parsed.search;
  } catch {
    return url;
  }
};

const isHttpsRedirect = (location) => /^https:\/\//i.test(location || '');

const normalizePath = (value) => {
  const cleaned = (value || '').split(/[?#]/)[0];
  return cleaned.length > 1 ? cleaned.replace(/\/+$/, '') : cleaned;
};

/** ¿La URL final corresponde a la ruta canónica esperada de la página? */
const matchesExpectedPath = (finalUrl, expectedPath) => {
  if (!expectedPath) return true;
  try {
    return normalizePath(new URL(finalUrl).pathname) === normalizePath(expectedPath);
  } catch {
    return false;
  }
};

/**
 * Añade un producto al carrito del contexto (cookies compartidas con el
 * navegador), simulando un carrito con un producto comprable.
 */
async function addProductToCart(context, productId) {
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

const browser = await chromium.launch();

for (const bp of breakpoints) {
  console.log(`\n→ ${bp.width}px`);

  for (const pageDef of pages) {
    const entry = {
      page: pageDef.name,
      breakpoint: bp.name,
      requestedUrl: `${base}${pageDef.url}`,
      finalUrl: null,
      status: null,
      captured: false,
      cause: null,
      reason: '',
    };

    // Contexto nuevo por página: carrito y sesión anónimos y aislados.
    const context = await browser.newContext({
      viewport: { width: bp.width, height: bp.height },
      deviceScaleFactor: 1,
    });

    try {
      if (pageDef.type === 'checkout') {
        const added = await addProductToCart(context, CART_PRODUCT_ID);
        if (!added.ok) {
          // Sin producto en el carrito no hay checkout que capturar: es un
          // fallo real del baseline, no una no-captura por estado controlado.
          const message =
            `no se pudo añadir el producto ${CART_PRODUCT_ID} al carrito ` +
            `(status ${added.status}${added.error ? `, ${added.error}` : ''}); ` +
            'el checkout no se puede preparar';
          entry.cause = 'cart-setup';
          entry.reason = message;
          entries.push(entry);
          console.error(`  ✗ ${pageDef.name}: ${message}`);
          continue;
        }
      }

      // Sonda sin seguir redirects: permite detectar destinos no servibles
      // (p. ej. HTTPS en A local) sin lanzar una navegación fallida.
      const probe = await context.request.get(entry.requestedUrl, {
        maxRedirects: 0,
        timeout: 30000,
        failOnStatusCode: false,
      });
      const probeStatus = probe.status();
      const location = probe.headers()['location'] || '';

      if (base.startsWith('http://') && isHttpsRedirect(location)) {
        entry.status = probeStatus;
        entry.finalUrl = new URL(location, `${base}/`).toString();
        entry.cause = 'force-ssl';
        entry.reason =
          `no capturada: redirige a ${entry.finalUrl} por ` +
          '`woocommerce_force_ssl_checkout=yes` y A local solo sirve HTTP ' +
          '(sin TLS); configura la BD local con ' +
          '`woocommerce_force_ssl_checkout=no` y repite el baseline';
        entries.push(entry);
        console.error(`  ✗ ${pageDef.name}: ${entry.reason}`);
        continue;
      }

      const page = await context.newPage();
      const response = await page.goto(entry.requestedUrl, { waitUntil: 'load', timeout: 60000 });
      const status = response ? response.status() : 0;
      entry.status = status;
      entry.finalUrl = page.url();

      if (status !== 200) {
        throw new Error(`HTTP ${status} en ${pageDef.url} (final ${entry.finalUrl})`);
      }

      if (!matchesExpectedPath(entry.finalUrl, pageDef.expectedPath)) {
        const finalPath = localPath(entry.finalUrl);
        entry.cause =
          pageDef.type === 'checkout' ? 'checkout-redirect' : 'account-redirect';
        if (/\/cart\/|\/carrito\//.test(finalPath)) {
          entry.reason =
            `redirige al carrito (${finalPath}); se esperaba ${pageDef.expectedPath}`;
        } else if (/\/my-account\/|\/mi-cuenta\/|\/login\//.test(finalPath)) {
          entry.reason =
            `redirige a cuenta/login (${finalPath}); se esperaba ${pageDef.expectedPath}`;
        } else {
          entry.reason =
            `destino final ${finalPath} no es la ruta esperada ${pageDef.expectedPath}`;
        }
        entries.push(entry);
        console.error(`  ✗ ${pageDef.name}: ${entry.reason}`);
        continue;
      }

      // Espera animaciones/sliders y recursos diferidos.
      await page.waitForTimeout(2000);
      const file = path.join(outDir, bp.name, `${pageDef.name}.png`);
      await fs.mkdir(path.dirname(file), { recursive: true });
      await page.screenshot({ path: file, fullPage: true });

      entry.captured = true;
      entry.reason =
        pageDef.type === 'account'
          ? `estado anónimo; destino final ${localPath(entry.finalUrl)}`
          : pageDef.type === 'checkout'
            ? `carrito con producto ${CART_PRODUCT_ID}; destino final ${localPath(entry.finalUrl)}`
            : `estado por defecto; destino final ${localPath(entry.finalUrl)}`;
      entries.push(entry);
      console.log(`  ✓ ${pageDef.name}`);
    } catch (error) {
      entry.cause = 'error';
      entry.reason = error.message;
      entries.push(entry);
      console.error(`  ✗ ${pageDef.name}: ${error.message}`);
    } finally {
      await context.close();
    }
  }
}

await browser.close();

const captured = entries.filter((entry) => entry.captured);
const notCaptured = entries.filter((entry) => !entry.captured);
// Toda entrada sin capturar es fallo de aceptación, sea cual sea la causa
// (force SSL, redirect de checkout/cuenta, carrito no preparable o error).
const failures = notCaptured.map((entry) => ({
  page: entry.page,
  breakpoint: entry.breakpoint,
  url: entry.requestedUrl,
  cause: entry.cause,
  error: entry.reason,
}));
// Cuenta todas las entradas con causa force SSL, capturadas o no.
const notCapturedByForceSsl = entries.filter((entry) => entry.cause === 'force-ssl');

const summary = {
  captured: captured.length,
  notCaptured: notCaptured.length,
  failures: failures.length,
  notCapturedByForceSsl: notCapturedByForceSsl.length,
};

const manifest = {
  generatedAt: new Date().toISOString(),
  base,
  productIdForCheckout: CART_PRODUCT_ID,
  breakpoints: breakpoints.map((bp) => bp.name),
  excluded,
  summary,
  entries,
};

await fs.mkdir(outDir, { recursive: true });
const manifestPath = path.join(outDir, 'manifest.json');
await fs.writeFile(manifestPath, `${JSON.stringify(manifest, null, 2)}\n`, 'utf8');

console.log(`\nManifest: ${manifestPath}`);
console.log(
  `Resumen: ${summary.captured} capturadas, ${summary.notCaptured} no capturadas ` +
    `(${summary.notCapturedByForceSsl} por force SSL), ${summary.failures} fallos`,
);
if (notCaptured.length > 0) {
  console.warn('Entradas sin capturar:');
  for (const entry of notCaptured) {
    console.warn(
      `  · ${entry.breakpoint}px ${entry.page} (${entry.requestedUrl} → ${entry.finalUrl}, ` +
        `status ${entry.status}, causa ${entry.cause}): ${entry.reason}`,
    );
  }
}

if (failures.length > 0) {
  console.error(`\n✗ Baseline incompleto: ${failures.length} captura(s) fallidas`);
  for (const failure of failures) {
    console.error(
      `  · ${failure.breakpoint}px ${failure.page} (${failure.url}, causa ${failure.cause}): ${failure.error}`,
    );
  }
  process.exit(1);
}

console.log(`\n✓ Baseline capturado: ${summary.captured} capturas en ${outDir}`);
