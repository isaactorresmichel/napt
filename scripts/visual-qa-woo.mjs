/**
 * QA visual de las 5 plantillas WooCommerce (T-011): captura A y B en
 * 1440/1024/768/390 y mide geometría de regiones equivalentes.
 *
 * Uso:
 *   node scripts/visual-qa-woo.mjs http://napt-legacy.localhost:8080 \
 *     http://napt-next.localhost:8090 docs/qa/evidencia/T-011/<run> /tmp/napt-t011-shots
 *
 * Requiere: npm install && npx playwright install chromium.
 *
 * Reglas:
 *   - 5 plantillas × EN/ES × 4 breakpoints = 40 capturas de B. A aporta 36
 *     (no existe shop ES; se compara B `/es/tienda/` con A `/shop/`, excepción
 *     aprobada en docs/12).
 *   - `cart` y `checkout` añaden un producto al carrito antes de navegar; el
 *     ID se toma de A y B por separado (no son comparables entre sitios).
 *   - `account` se captura anónima y debe terminar en la ruta canónica.
 *   - Ninguna entrada de B puede quedar sin capturar (exit 1). Las deltas de
 *     geometría se informan y clasifican contra la tolerancia (5 CSS px); no
 *     cambian el exit code, salvo que falte un selector en un solo lado.
 *   - Las capturas no se versionan: van al directorio de artefactos.
 */
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';

const baseA = (process.argv[2] || 'http://napt-legacy.localhost:8080').replace(/\/$/, '');
const baseB = (process.argv[3] || 'http://napt-next.localhost:8090').replace(/\/$/, '');
const outDir = process.argv[4] || 'docs/qa/evidencia/T-011/2026-12-12-b-plantillas';
const shotsDir = process.argv[5] || path.join(outDir, 'shots');

const TOLERANCE = 5;
const CART_ID_A = Number(process.env.NAPT_CART_ID_A || 137);
const CART_ID_B = Number(process.env.NAPT_CART_ID_B || 121);

const breakpoints = [
  { name: '1440', width: 1440, height: 900 },
  { name: '1024', width: 1024, height: 900 },
  { name: '768', width: 768, height: 1024 },
  { name: '390', width: 390, height: 844 },
];

/**
 * Páginas comparables. `esCompare` permite comparar una ruta ES de B con una
 * ruta EN de A cuando A no publica la versión ES.
 */
const templates = [
  {
    name: 'shop',
    paths: { en: '/shop/', es: '/es/tienda/' },
    esCompare: 'shop',
    note: 'A no publica shop ES (/es/tienda/ = 404); B se compara con /shop/ (docs/12).',
  },
  {
    name: 'product',
    paths: {
      en: '/product/personal-training-one-on-one-10-sessions/',
      es: '/es/product/una-persona/',
    },
  },
  { name: 'cart', paths: { en: '/cart/', es: '/es/carrito-de-compras/' }, cart: true },
  {
    name: 'checkout',
    paths: { en: '/checkout/', es: '/es/caja/' },
    expected: { en: '/checkout/', es: '/es/caja/' },
    cart: true,
  },
  {
    name: 'account',
    paths: { en: '/my-account/', es: '/es/mi-cuenta/' },
    expected: { en: '/my-account/', es: '/es/mi-cuenta/' },
  },
];

const langs = ['en', 'es'];

/** Regiones equivalentes en A y B (se comparan las cajas del primer match). */
const regions = [
  ['header', '#main-header'],
  ['pageHeader', '.page-header'],
  ['h1', 'h1'],
  ['main', 'main'],
  ['sidebar', 'aside.sidebar, .napt-woo__sidebar'],
  ['products', 'ul.products'],
  ['categoryCard', 'ul.products li.product-category, ul.products li.product'],
  ['productTitle', '.product_title'],
  ['productPrice', 'div.product p.price'],
  ['tabs', '.woocommerce-tabs'],
  ['tabList', '.woocommerce-tabs ul.tabs'],
  ['tabPanel', '.woocommerce-tabs .panel'],
  ['relatedHeading', '.related h2, h2.related'],
  ['cartForm', 'form.woocommerce-cart-form'],
  ['cartRow', 'tr.woocommerce-cart-form__cart-item'],
  ['cartThumb', 'tr.woocommerce-cart-form__cart-item td.product-thumbnail img'],
  ['cartQty', 'tr.woocommerce-cart-form__cart-item input.qty'],
  ['cartTable', 'table.shop_table'],
  ['cartTotals', '.cart_totals'],
  ['totalsTable', '.cart_totals table.shop_table'],
  ['checkoutForm', 'form.checkout'],
  ['payment', '#payment'],
  ['accountForm', 'form.woocommerce-form-login'],
  ['footer', '#main-footer'],
];

const normalizePath = (value) => {
  const cleaned = (value || '').split(/[?#]/)[0];
  return cleaned.length > 1 ? cleaned.replace(/\/+$/, '') : cleaned;
};

const localPath = (url) => {
  try {
    const parsed = new URL(url);
    return parsed.pathname + parsed.search;
  } catch {
    return url;
  }
};

async function addProductToCart(context, base, productId) {
  const response = await context.request.get(`${base}/?add-to-cart=${productId}`, {
    maxRedirects: 5,
    timeout: 30000,
    failOnStatusCode: false,
  });
  return { ok: response.ok(), status: response.status() };
}

async function measure(page) {
  return page.evaluate((regionList) => {
    const out = {};
    for (const [key, selector] of regionList) {
      const el = document.querySelector(selector);
      if (!el) {
        out[key] = null;
        continue;
      }
      const r = el.getBoundingClientRect();
      if (key === 'main') {
        // Caja de contenido: A usa margin-top en el wrapper y B padding-top en
        // main; el borde exterior no es comparable, el contenido sí.
        const cs = getComputedStyle(el);
        const padL = parseFloat(cs.paddingLeft) || 0;
        const padR = parseFloat(cs.paddingRight) || 0;
        const padT = parseFloat(cs.paddingTop) || 0;
        const padB = parseFloat(cs.paddingBottom) || 0;
        out[key] = {
          x: Math.round((r.x + el.clientLeft + padL) * 100) / 100,
          y: Math.round((r.y + window.scrollY + el.clientTop + padT) * 100) / 100,
          w: Math.round((el.clientWidth - padL - padR) * 100) / 100,
          h: Math.round((el.clientHeight - padT - padB) * 100) / 100,
        };
        continue;
      }
      out[key] = {
        x: Math.round(r.x * 100) / 100,
        y: Math.round((r.y + window.scrollY) * 100) / 100,
        w: Math.round(r.width * 100) / 100,
        h: Math.round(r.height * 100) / 100,
      };
    }
    out.__document = {
      scrollWidth: document.documentElement.scrollWidth,
      innerWidth: window.innerWidth,
      scrollHeight: document.documentElement.scrollHeight,
    };
    return out;
  }, regions);
}

function deltas(a, b) {
  if (!a || !b) return null;
  return {
    dx: Math.round((b.x - a.x) * 100) / 100,
    dy: Math.round((b.y - a.y) * 100) / 100,
    dw: Math.round((b.w - a.w) * 100) / 100,
    dh: Math.round((b.h - a.h) * 100) / 100,
  };
}

const entries = [];
const browser = await chromium.launch();

/** Captura una entrada (sitio + plantilla + idioma + breakpoint). */
async function capture({ site, base, template, lang, bp }) {
  const entry = {
    site,
    template: template.name,
    lang,
    breakpoint: bp.name,
    requestedUrl: `${base}${template.paths[lang]}`,
    finalUrl: null,
    status: null,
    captured: false,
    cause: null,
    reason: '',
    screenshot: null,
    geometry: null,
    consoleErrors: [],
  };

  const context = await browser.newContext({
    viewport: { width: bp.width, height: bp.height },
    deviceScaleFactor: 1,
  });

  try {
    if (template.cart) {
      const id = site === 'a' ? CART_ID_A : CART_ID_B;
      const added = await addProductToCart(context, base, id);
      if (!added.ok) {
        entry.cause = 'cart-setup';
        entry.reason = `no se pudo añadir el producto ${id} al carrito (status ${added.status})`;
        return entry;
      }
    }

    const page = await context.newPage();
    page.on('pageerror', (error) => entry.consoleErrors.push(`pageerror: ${error.message}`));
    page.on('console', (message) => {
      if (message.type() === 'error') {
        entry.consoleErrors.push(`console: ${message.text()}`);
      }
    });

    // Con producto recién añadido, Woo muestra el aviso "added to your cart"
    // una sola vez; una primera carga lo consume y la captura queda limpia
    // (A también lo consume, pero no siempre en la misma petición).
    if (template.cart) {
      await page.goto(entry.requestedUrl, { waitUntil: 'load', timeout: 60000 });
      await page.waitForTimeout(300);
    }

    const response = await page.goto(entry.requestedUrl, { waitUntil: 'load', timeout: 60000 });
    entry.status = response ? response.status() : 0;
    entry.finalUrl = page.url();

    if (entry.status !== 200) {
      entry.cause = 'http';
      entry.reason = `HTTP ${entry.status} en ${entry.finalUrl}`;
      return entry;
    }

    if (template.expected) {
      const expected = template.expected[lang];
      if (normalizePath(localPath(entry.finalUrl)) !== normalizePath(expected)) {
        entry.cause = 'redirect';
        entry.reason = `destino final ${localPath(entry.finalUrl)}; se esperaba ${expected}`;
        return entry;
      }
      entry.reason = `destino final ${localPath(entry.finalUrl)}`;
    }

    await page.waitForTimeout(1500);
    await page.addStyleTag({
      content: '*,*::before,*::after{animation:none!important;transition:none!important}',
    });

    entry.geometry = await measure(page);

    const file = path.join(shotsDir, site, bp.name, `${template.name}-${lang}.png`);
    await fs.mkdir(path.dirname(file), { recursive: true });
    await page.screenshot({ path: file, fullPage: true });
    entry.screenshot = path.relative(process.cwd(), file);
    entry.captured = true;
    return entry;
  } catch (error) {
    entry.cause = 'error';
    entry.reason = error.message;
    return entry;
  } finally {
    await context.close();
  }
}

for (const bp of breakpoints) {
  console.log(`\n→ ${bp.width}px`);
  for (const template of templates) {
    for (const lang of langs) {
      if (template.name === 'shop' && lang === 'es') {
        entries.push({
          site: 'a',
          template: 'shop',
          lang,
          breakpoint: bp.name,
          requestedUrl: `${baseA}/es/tienda/`,
          finalUrl: null,
          status: null,
          captured: false,
          cause: 'not-published',
          reason: 'A no publica shop ES (404); B se compara con /shop/ (docs/12).',
          screenshot: null,
          geometry: null,
        });
      } else {
        entries.push(await capture({ site: 'a', base: baseA, template, lang, bp }));
      }
      entries.push(await capture({ site: 'b', base: baseB, template, lang, bp }));
      const last = entries[entries.length - 1];
      console.log(`  ${last.captured ? '✓' : '✗'} b ${template.name}-${lang}`);
    }
  }
}

await browser.close();

/** Referencia de A para una entrada de B (shop ES usa shop EN de A). */
const referenceFor = (entry) => {
  const template = templates.find((t) => t.name === entry.template);
  const compareLang =
    entry.lang === 'es' && template.esCompare ? 'en' : entry.lang;
  return entries.find(
    (candidate) =>
      candidate.site === 'a' &&
      candidate.template === entry.template &&
      candidate.lang === compareLang &&
      candidate.breakpoint === entry.breakpoint &&
      candidate.captured,
  );
};

for (const entry of entries.filter((e) => e.site === 'b')) {
  const ref = referenceFor(entry);
  entry.reference = ref ? `${ref.template}-${ref.lang}` : null;
  entry.deltas = {};
  entry.missingRegions = [];
  if (!ref || !entry.geometry) continue;

  for (const [key] of regions) {
    const delta = deltas(ref.geometry[key], entry.geometry[key]);
    if (!delta) {
      const inA = Boolean(ref.geometry[key]);
      const inB = Boolean(entry.geometry[key]);
      if (inA !== inB) entry.missingRegions.push({ region: key, inA, inB });
      continue;
    }
    entry.deltas[key] = delta;
  }
  const over = Object.entries(entry.deltas).filter(([, d]) =>
    Math.max(Math.abs(d.dx), Math.abs(d.dy), Math.abs(d.dw), Math.abs(d.dh)) > TOLERANCE,
  );
  entry.overTolerance = over.map(([region, d]) => ({
    region,
    ...d,
    max: Math.max(Math.abs(d.dx), Math.abs(d.dy), Math.abs(d.dw), Math.abs(d.dh)),
  }));
}

const bEntries = entries.filter((e) => e.site === 'b');
const aEntries = entries.filter((e) => e.site === 'a');
const failures = bEntries.filter((e) => !e.captured);
const overTolerance = bEntries.flatMap((e) =>
  (e.overTolerance || []).map((item) => ({
    template: e.template,
    lang: e.lang,
    breakpoint: e.breakpoint,
    ...item,
  })),
);
const missing = bEntries.flatMap((e) =>
  (e.missingRegions || []).map((item) => ({
    template: e.template,
    lang: e.lang,
    breakpoint: e.breakpoint,
    ...item,
  })),
);
const clipped = bEntries.filter(
  (e) => e.geometry && e.geometry.__document.scrollWidth > e.geometry.__document.innerWidth,
);

const summary = {
  bCaptured: bEntries.filter((e) => e.captured).length,
  bNotCaptured: failures.length,
  aCaptured: aEntries.filter((e) => e.captured).length,
  failures: failures.length,
  overTolerance: overTolerance.length,
  missingRegions: missing.length,
  horizontalOverflow: clipped.length,
  consoleErrors: bEntries.reduce((sum, e) => sum + (e.consoleErrors || []).length, 0),
  tolerancePx: TOLERANCE,
};

const manifest = {
  generatedAt: new Date().toISOString(),
  baseA,
  baseB,
  productIds: { a: CART_ID_A, b: CART_ID_B },
  breakpoints: breakpoints.map((bp) => bp.name),
  tolerancePx: TOLERANCE,
  summary,
  overTolerance,
  missingRegions: missing,
  entries,
};

await fs.mkdir(outDir, { recursive: true });
const manifestPath = path.join(outDir, 'manifest.json');
await fs.writeFile(manifestPath, `${JSON.stringify(manifest, null, 2)}\n`, 'utf8');

console.log(`\nManifest: ${manifestPath}`);
console.log(
  `Resumen: B ${summary.bCaptured}/40 capturadas, A ${summary.aCaptured} ` +
    `(${failures.length} fallos), ${overTolerance.length} deltas > ${TOLERANCE} px, ` +
    `${missing.length} regiones presentes en un solo lado.`,
);
if (failures.length) {
  console.error('Fallos de captura en B:');
  for (const f of failures) {
    console.error(`  · ${f.breakpoint}px ${f.template}-${f.lang}: ${f.reason}`);
  }
  process.exit(1);
}
