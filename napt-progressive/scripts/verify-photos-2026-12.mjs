#!/usr/bin/env node
/**
 * Verificación local de las 12 fotos RV 2026-12 integradas en C.
 *
 * Comprueba en HTTP + Playwright (1440/1024/768/390):
 *  - que cada página tocada responde 200;
 *  - que la imagen esperada aparece en el selector indicado y carga (naturalWidth > 0);
 *  - que no hay overflow horizontal ni errores de consola/JS/red local;
 *  - guarda capturas en napt-progressive/content/qa/photos-2026-12/.
 *
 * Uso (desde la raíz del workspace, con node_modules/playwright):
 *   node napt-progressive/scripts/verify-photos-2026-12.mjs [BASE_URL]
 */
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';

const BASE = (process.argv[2] || 'http://napt-progressive.localhost:8100').replace(/\/$/, '');
const OUT_DIR = 'napt-progressive/content/qa/photos-2026-12';
const BREAKPOINTS = [
  { width: 1440, height: 900 },
  { width: 1024, height: 900 },
  { width: 768, height: 1024 },
  { width: 390, height: 844 },
];
const SCREENSHOT_EXTRA = new Set([
  'services-en',
  'services-es',
  'category-multisport-en',
  'category-multisport-es',
  'category-running-en',
  'category-running-es',
  'product-swimming-1-en',
  'product-swimming-10-en',
]);

// Las 12 fotos RV 2026-12 (slug del medio final sin sufijo de derivada).
const RV_PHOTOS = [
  ['RV-01', 'carla-multisport-running-event'],
  ['RV-02', 'carla-running-road-blue-kit'],
  ['RV-03', 'open-water-swimmer-exiting-lake'],
  ['RV-04', 'women-running-group-park'],
  ['RV-05', 'trail-runner-snowy-forest'],
  ['RV-06', 'runners-sunrise-grass-field'],
  ['RV-07', 'runner-blue-track'],
  ['RV-08', 'swimmer-wetsuit-open-water'],
  ['RV-09', 'carla-team-canada-bridge'],
  ['RV-10', 'carla-team-canada-bridge-portrait'],
  ['RV-11', 'indoor-swimming-pool-lanes'],
  ['RV-12', 'carla-team-canada-waterfront'],
];

// Normaliza una expectativa a slug sin ruta ni sufijo -300x300.jpg.
function expectedSlug(file) {
  return file
    .replace(/^\/2026\/12\//, '')
    .replace(/-\d+x\d+\.(jpe?g|png)$/i, '')
    .replace(/\.(jpe?g|png)$/i, '');
}

// kind: services | category | product
// expects: [{ selector, file }] (se comprueba que el src incluye `file`).
const checks = [
  {
    name: 'services-en',
    path: '/services/',
    kind: 'services',
    expects: [
      { selector: 'li.product-category a[href*="/product-category/multisport-coaching/"] img', file: 'swimmer-wetsuit-open-water-300x300.jpg' },
      { selector: 'li.product-category a[href*="/product-category/running/"] img', file: 'carla-running-road-blue-kit-300x300.jpg' },
    ],
  },
  {
    name: 'services-es',
    path: '/es/servicios/',
    kind: 'services',
    expects: [
      { selector: 'li.product-category a[href*="/product-category/coaching-de-multisport/"] img', file: 'swimmer-wetsuit-open-water-300x300.jpg' },
      { selector: 'li.product-category a[href*="/product-category/coaching-de-running/"] img', file: 'carla-running-road-blue-kit-300x300.jpg' },
    ],
  },
  {
    name: 'category-personal-training-en',
    path: '/product-category/personal-training/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/swimming-coaching-1-session/"] img', file: 'indoor-swimming-pool-lanes-300x300.jpg' },
      { selector: 'li.product a[href*="/one-on-one-swimming-coaching-10-sessions/"] img', file: 'open-water-swimmer-exiting-lake-300x300.jpg' },
    ],
  },
  {
    name: 'category-personal-training-es',
    path: '/es/product-category/entrenamiento-personal/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/sesion-personalizada-de-natacion/"] img', file: 'indoor-swimming-pool-lanes-300x300.jpg' },
      { selector: 'li.product a[href*="/sesion-personalizada-de-natacion-10-sesiones/"] img', file: 'open-water-swimmer-exiting-lake-300x300.jpg' },
    ],
  },
  {
    name: 'category-running-en',
    path: '/product-category/running/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/monthly-fee-for-more-than-1-race-program-all-online/"] img', file: 'carla-running-road-blue-kit-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-running-coaching-paired-with-nutrition/"] img', file: 'runner-blue-track-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-running-coaching-paired-with-strength-training/"] img', file: 'runners-sunrise-grass-field-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-running-coaching-complete-bundle-running-strength-nutrition/"] img', file: 'women-running-group-park-300x300.jpg' },
      { selector: 'li.product a[href*="/running-analysis-55-minutes/"] img', file: 'trail-runner-snowy-forest-300x300.jpg' },
    ],
  },
  {
    name: 'category-running-es',
    path: '/es/product-category/coaching-de-running/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/programa-mensual-running/"] img', file: 'carla-running-road-blue-kit-300x300.jpg' },
      { selector: 'li.product a[href*="/programa-mensual-running-acompanado-de-nutricion/"] img', file: 'runner-blue-track-300x300.jpg' },
      { selector: 'li.product a[href*="/programa-mensual-paquete-completo-running/"] img', file: 'women-running-group-park-300x300.jpg' },
      { selector: 'li.product a[href*="/analisis-de-tecnica-de-carrera-55-minutos/"] img', file: 'trail-runner-snowy-forest-300x300.jpg' },
    ],
  },
  {
    name: 'category-multisport-en',
    path: '/product-category/multisport-coaching/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/monthly-fee-multisport-coaching/"] img', file: 'carla-team-canada-bridge-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-multisport-coaching-paired-with-nutrition/"] img', file: 'carla-team-canada-waterfront-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-multisport-coaching-paired-with-strength-training/"] img', file: 'carla-multisport-running-event-300x300.jpg' },
      { selector: 'li.product a[href*="/monthly-fee-multisport-coaching-complete-bundle/"] img', file: 'carla-team-canada-bridge-portrait-300x300.jpg' },
    ],
  },
  {
    name: 'category-multisport-es',
    path: '/es/product-category/coaching-de-multisport/',
    kind: 'category',
    expects: [
      { selector: 'li.product a[href*="/programa-mensual-multisport/"] img', file: 'carla-team-canada-bridge-300x300.jpg' },
      { selector: 'li.product a[href*="/programa-mensual-multisport-acompanado-de-nutricion/"] img', file: 'carla-team-canada-waterfront-300x300.jpg' },
      { selector: 'li.product a[href*="/programa-mensual-paquete-completo-multisport/"] img', file: 'carla-team-canada-bridge-portrait-300x300.jpg' },
    ],
  },
];

const productPages = [
  ['product-running-base-en', '/product/monthly-fee-for-more-than-1-race-program-all-online/', 'carla-running-road-blue-kit'],
  ['product-running-base-es', '/es/product/programa-mensual-running/', 'carla-running-road-blue-kit'],
  ['product-swimming-1-en', '/product/swimming-coaching-1-session/', 'indoor-swimming-pool-lanes'],
  ['product-swimming-1-es', '/es/product/sesion-personalizada-de-natacion/', 'indoor-swimming-pool-lanes'],
  ['product-swimming-10-en', '/product/one-on-one-swimming-coaching-10-sessions/', 'open-water-swimmer-exiting-lake'],
  ['product-swimming-10-es', '/es/product/sesion-personalizada-de-natacion-10-sesiones/', 'open-water-swimmer-exiting-lake'],
  ['product-running-nutrition-en', '/product/monthly-fee-running-coaching-paired-with-nutrition/', 'runner-blue-track'],
  ['product-running-nutrition-es', '/es/product/programa-mensual-running-acompanado-de-nutricion/', 'runner-blue-track'],
  ['product-running-strength-en', '/product/monthly-fee-running-coaching-paired-with-strength-training/', 'runners-sunrise-grass-field'],
  ['product-running-complete-en', '/product/monthly-fee-running-coaching-complete-bundle-running-strength-nutrition/', 'women-running-group-park'],
  ['product-running-complete-es', '/es/product/programa-mensual-paquete-completo-running/', 'women-running-group-park'],
  ['product-running-analysis-en', '/product/running-analysis-55-minutes/', 'trail-runner-snowy-forest'],
  ['product-running-analysis-es', '/es/product/analisis-de-tecnica-de-carrera-55-minutos/', 'trail-runner-snowy-forest'],
  ['product-multisport-base-en', '/product/monthly-fee-multisport-coaching/', 'carla-team-canada-bridge'],
  ['product-multisport-base-es', '/es/product/programa-mensual-multisport/', 'carla-team-canada-bridge'],
  ['product-multisport-nutrition-en', '/product/monthly-fee-multisport-coaching-paired-with-nutrition/', 'carla-team-canada-waterfront'],
  ['product-multisport-nutrition-es', '/es/product/programa-mensual-multisport-acompanado-de-nutricion/', 'carla-team-canada-waterfront'],
  ['product-multisport-strength-en', '/product/monthly-fee-multisport-coaching-paired-with-strength-training/', 'carla-multisport-running-event'],
  ['product-multisport-complete-en', '/product/monthly-fee-multisport-coaching-complete-bundle/', 'carla-team-canada-bridge-portrait'],
  ['product-multisport-complete-es', '/es/product/programa-mensual-paquete-completo-multisport/', 'carla-team-canada-bridge-portrait'],
];

for (const [name, urlPath, slug] of productPages) {
  checks.push({
    name,
    path: urlPath,
    kind: 'product',
    expects: [
      {
        selector: 'div.woocommerce-product-gallery img.wp-post-image',
        file: `/2026/12/${slug}`,
      },
    ],
  });
}

await fs.mkdir(OUT_DIR, { recursive: true });

const browser = await chromium.launch();
const report = {
  generated_at: new Date().toISOString(),
  base: BASE,
  breakpoints: BREAKPOINTS.map((b) => b.width),
  screenshots: [],
  results: [],
  failures: [],
  preexisting: [],
};

const verifiedPhotos = new Map();

function fail(check, width, message) {
  const entry = { page: check.name, url: check.path, width, message };
  report.failures.push(entry);
  console.log(`FAIL [${width}] ${check.name} :: ${message}`);
}

function addPreexisting(check, width, message) {
  const entry = { page: check.name, url: check.path, width, message };
  report.preexisting.push(entry);
}

for (const bp of BREAKPOINTS) {
  const context = await browser.newContext({
    viewport: { width: bp.width, height: bp.height },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  for (const check of checks) {
    const consoleErrors = [];
    const pageErrors = [];
    const failedResponses = [];
    const onConsole = (msg) => {
      if (msg.type() === 'error') consoleErrors.push(msg.text());
    };
    const onPageError = (err) => pageErrors.push(String(err));
    const onResponse = (res) => {
      if (res.status() >= 400 && res.url().startsWith(BASE)) {
        failedResponses.push(`${res.status()} ${res.url()}`);
      }
    };
    page.on('console', onConsole);
    page.on('pageerror', onPageError);
    page.on('response', onResponse);

    let httpStatus = 0;
    let overflow = 0;
    try {
      const resp = await page.goto(BASE + check.path, { waitUntil: 'domcontentloaded', timeout: 30000 });
      httpStatus = resp ? resp.status() : 0;
      await page.waitForLoadState('networkidle', { timeout: 15000 }).catch(() => {});
      overflow = await page.evaluate(
        () => document.documentElement.scrollWidth - document.documentElement.clientWidth
      );
      // Clasificación de condiciones preexistentes (ajenas a las fotos):
      // - token PayPal sandbox ppc-sdk-v6-client-token (500/503) + su error de consola;
      // - overflow horizontal de 2px en product/category a 390 (zoomImg / botón add-to-cart).
      const payPalRed = failedResponses.filter((u) => u.includes('wc-ajax=ppc-sdk-v6-client-token'));
      const otherRed = failedResponses.filter((u) => !u.includes('wc-ajax=ppc-sdk-v6-client-token'));
      const payPalConsole = consoleErrors.filter(
        (t) => t.includes('PPCP SDK v6') || (payPalRed.length > 0 && t.startsWith('Failed to load resource'))
      );
      const otherConsole = consoleErrors.filter((t) => !payPalConsole.includes(t));
      const overflowPreexisting =
        overflow > 1 && overflow <= 2 && bp.width === 390 && (check.kind === 'product' || check.kind === 'category');

      if (httpStatus !== 200) fail(check, bp.width, `HTTP ${httpStatus}`);
      if (overflow > 1) {
        if (overflowPreexisting) {
          addPreexisting(check, bp.width, `overflow horizontal ${overflow}px (preexistente en product/category a 390)`);
        } else {
          fail(check, bp.width, `overflow horizontal ${overflow}px`);
        }
      }
      if (otherConsole.length) fail(check, bp.width, `console: ${otherConsole.slice(0, 2).join(' | ')}`);
      if (pageErrors.length) fail(check, bp.width, `pageerror: ${pageErrors.slice(0, 2).join(' | ')}`);
      if (otherRed.length) fail(check, bp.width, `red: ${otherRed.slice(0, 2).join(' | ')}`);
      if (payPalRed.length || payPalConsole.length) {
        addPreexisting(
          check,
          bp.width,
          `PayPal sandbox: ${payPalRed.slice(0, 1).join(' | ') || 'PPCP SDK v6'} (preexistente, también en ficha no tocada)`
        );
      }

      for (const exp of check.expects) {
        const loc = page.locator(exp.selector).first();
        const count = await page.locator(exp.selector).count();
        if (count < 1) {
          fail(check, bp.width, `selector sin coincidencias: ${exp.selector}`);
          continue;
        }
        await loc.scrollIntoViewIfNeeded().catch(() => {});
        const info = await loc.evaluate((img) => {
          const src = img.currentSrc || img.src || '';
          const loaded = img.complete && img.naturalWidth > 0;
          const rect = img.getBoundingClientRect();
          return { src, loaded, nw: img.naturalWidth, nh: img.naturalHeight, w: rect.width, h: rect.height };
        });
        const expSlug = expectedSlug(exp.file);
        const expectedPath = `/2026/12/${expSlug}`;
        let expOk = true;
        if (!info.src.includes(expectedPath)) {
          expOk = false;
          fail(check, bp.width, `src inesperado ${info.src} (esperado ${expectedPath})`);
        }
        if (!info.loaded) {
          expOk = false;
          fail(check, bp.width, `imagen no cargada ${info.src}`);
        }
        if (info.w > bp.width + 1) {
          expOk = false;
          fail(check, bp.width, `imagen ${info.w}px excede viewport ${bp.width}`);
        }
        if (expOk) {
          if (!verifiedPhotos.has(expSlug)) verifiedPhotos.set(expSlug, new Set());
          verifiedPhotos.get(expSlug).add(`${check.name}@${bp.width}`);
        }
      }
    } catch (err) {
      fail(check, bp.width, `excepción: ${err.message}`);
    }

    page.off('console', onConsole);
    page.off('pageerror', onPageError);
    page.off('response', onResponse);

    report.results.push({
      page: check.name,
      path: check.path,
      width: bp.width,
      status: httpStatus,
      overflow,
      console_errors: consoleErrors.length,
      page_errors: pageErrors.length,
      failed_responses: failedResponses.length,
    });

    const shouldShot =
      bp.width === 1440 || (SCREENSHOT_EXTRA.has(check.name) && bp.width !== 1440);
    if (shouldShot && httpStatus === 200) {
      const file = `${check.name}-${bp.width}.png`;
      const fullPage = bp.width === 1440 && check.kind !== 'product';
      await page.screenshot({ path: path.join(OUT_DIR, file), fullPage });
      report.screenshots.push(file);
    }
  }

  await context.close();
}

await browser.close();

// Cobertura: las 12 fotos RV deben haberse verificado al menos una vez.
const photosLocations = {};
const missingPhotos = [];
for (const [rv, slug] of RV_PHOTOS) {
  if (verifiedPhotos.has(slug)) {
    photosLocations[`${rv} ${slug}`] = [...verifiedPhotos.get(slug)].sort();
  } else {
    missingPhotos.push(`${rv} ${slug}`);
  }
}
for (const missing of missingPhotos) {
  const entry = { page: 'coverage', url: '', width: 0, message: `foto RV sin verificar: ${missing}` };
  report.failures.push(entry);
  console.log(`FAIL [coverage] foto RV sin verificar: ${missing}`);
}

report.summary = {
  pages: checks.length,
  viewports: BREAKPOINTS.length,
  checks: report.results.length,
  failures: report.failures.length,
  preexisting: report.preexisting.length,
  screenshots: report.screenshots.length,
  photos_total: RV_PHOTOS.length,
  photos_verified: RV_PHOTOS.length - missingPhotos.length,
  all_photos: RV_PHOTOS.map(([, slug]) => slug).sort(),
  photos_locations: photosLocations,
};

await fs.writeFile(path.join(OUT_DIR, 'verify-report.json'), JSON.stringify(report, null, 2));
console.log(
  `== ${report.summary.checks} comprobaciones (${report.summary.pages} páginas x ${report.summary.viewports} anchos), ` +
    `${report.summary.failures} fallos nuevos, ${report.summary.preexisting} preexistentes, ` +
    `${report.summary.photos_verified}/${report.summary.photos_total} fotos verificadas, ` +
    `${report.summary.screenshots} capturas ==`
);
if (report.failures.length) process.exit(1);
