/**
 * Captura baseline visual del sitio legacy.
 *
 * Uso:
 *   node scripts/visual-baseline.mjs http://napt-legacy.localhost:8080 docs/visual-baseline
 *
 * Requiere:
 *   npm install
 *   npx playwright install chromium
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

const pages = [
  ['home-en', '/'],
  ['home-es', '/es/'],
  ['about-en', '/about-us/'],
  ['about-es', '/es/nosotros/'],
  ['services-en', '/services/'],
  ['services-es', '/es/servicios/'],
  ['videos-en', '/videos/'],
  ['videos-es', '/es/videos-es/'],
  ['contact-en', '/contact/'],
  ['contact-es', '/es/contacto/'],
  ['terms-en', '/terms-and-conditions/'],
  ['terms-es', '/es/terminos-y-condiciones/'],
  ['blog-en', '/blog/'],
  ['blog-es', '/es/blog-es/'],
  ['shop-en', '/shop/'],
  ['shop-es', '/es/tienda/'],
  ['product-en', '/personal-training-one-on-one-10-sessions/'],
  ['product-es', '/es/una-persona/'],
  ['cart-en', '/cart/'],
  ['cart-es', '/es/carrito-de-compras/'],
  ['checkout-en', '/checkout/'],
  ['checkout-es', '/es/caja/'],
  ['account-en', '/my-account/'],
  ['account-es', '/es/mi-cuenta/'],
];

const browser = await chromium.launch();

for (const bp of breakpoints) {
  console.log(`\n→ ${bp.width}px`);
  const context = await browser.newContext({
    viewport: { width: bp.width, height: bp.height },
    deviceScaleFactor: 1,
  });
  const page = await context.newPage();

  for (const [name, url] of pages) {
    const file = path.join(outDir, bp.name, `${name}.png`);
    await fs.mkdir(path.dirname(file), { recursive: true });

    try {
      await page.goto(base + url, { waitUntil: 'load', timeout: 60000 });
      // Espera animaciones/sliders y recursos diferidos.
      await page.waitForTimeout(2000);
      await page.screenshot({ path: file, fullPage: true });
      console.log(`  ✓ ${name}`);
    } catch (error) {
      console.error(`  ✗ ${name}: ${error.message}`);
    }
  }

  await context.close();
}

await browser.close();
console.log('\n✓ Baseline capturado en', outDir);
