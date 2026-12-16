/**
 * C-10-03 — Paridad visual A↔C, tercera pasada (Plan C).
 *
 * Captura A y C en 1440/1024/768/390 de las 23 páginas equivalentes (92 vistas)
 * más las 4 vistas extra de `/es/tienda/` (AUD-03) = 96 vistas, compara cada
 * par con pixelmatch + pngjs y emite:
 *
 *   napt-progressive/content/qa/visual-third-pass/{a,c,diff}/{vp}/{page}.png
 *   napt-progressive/content/qa/visual-third-pass/manifest.json
 *   napt-progressive/content/qa/visual-third-pass/deviations.md
 *
 * Uso:
 *   node scripts/visual-parity.mjs                 # captura + clasificación
 *   node scripts/visual-parity.mjs --classify-only # recalcula desde los PNG ya guardados
 *
 * Criterio (docs/12-paridad-visual-1a1.md):
 *   - deltas ≤5 CSS px por región se documentan y no bloquean;
 *   - un delta ≤5 px bloquea si rompe saltos, recorta contenido o provoca overflow;
 *   - sin scroll horizontal; sin diferencias no justificadas.
 *
 * Umbrales de píxel (sobre el solape de altura mínima de cada par):
 *   - `none`:       ratio ≤ 2 % y sin overflow ni delta estructural.
 *   - `low`:        ratio > 2 %.
 *   - `medium`:     ratio > 15 %.
 *   - `high`:       ratio > 50 %.
 *   - `critical`:   overflow horizontal en C, o ancho de `main` distinto > 5 px.
 * Una vista con causa esperada documentada nunca sube de `high`, y solo es
 * `critical` si hay overflow/ancho roto.
 */
import { chromium } from 'playwright';
import pixelmatch from 'pixelmatch';
import { PNG } from 'pngjs';
import fs from 'node:fs/promises';
import fsSync from 'node:fs';
import path from 'node:path';
import {
  A_BASE,
  C_BASE,
  VIEWPORTS,
  PAGES,
  EXTRA_VIEWS,
  CART_PRODUCT,
  VISUAL_EXPECTATIONS,
  addProductToCart,
  matchesExpectedPath,
} from './lib/parity-targets.mjs';

const OUT_DIR = 'napt-progressive/content/qa/visual-third-pass';
const CLASSIFY_ONLY = process.argv.includes('--classify-only');

const THRESHOLDS = { none: 0.02, medium: 0.15, high: 0.5 };
const WIDTH_TOLERANCE = 5;

const ensureDir = async (dir) => fs.mkdir(dir, { recursive: true });

async function measure(page) {
  return page.evaluate(() => {
    const rect = (selector) => {
      const el = document.querySelector(selector);
      if (!el) return null;
      const r = el.getBoundingClientRect();
      return {
        x: Math.round(r.left),
        top: Math.round(r.top + window.scrollY),
        width: Math.round(r.width),
        height: Math.round(r.height),
      };
    };
    return {
      title: document.title,
      lang: document.documentElement.lang || '',
      innerWidth: window.innerWidth,
      scrollWidth: document.documentElement.scrollWidth,
      scrollHeight: document.documentElement.scrollHeight,
      header: rect('header#main-header'),
      main: rect('main.main'),
      footer: rect('footer#main-footer'),
      h1: rect('h1'),
      checks: {
        contactParallax: readCheck('.contact-parallax'),
        homeStrongParagraph: readCheck('.block-medium-2 .top p strong'),
        gstSuffix: readCheck('.woocommerce-price-suffix'),
      },
    };

    function readCheck(selector) {
      const el = document.querySelector(selector);
      if (!el) return { present: false, text: '' };
      return { present: true, text: (el.textContent || '').trim() };
    }
  });
}

async function capture({ browser, base, side, target, viewport, productId }) {
  const screenshotRel = path.join(side, viewport.name, `${target.name}.png`);
  const screenshotAbs = path.join(OUT_DIR, screenshotRel);
  const entry = {
    url: `${base}${target.url}`,
    finalUrl: null,
    status: 0,
    captured: false,
    error: '',
    screenshot: screenshotRel,
    geometry: null,
  };

  const context = await browser.newContext({
    viewport: { width: viewport.width, height: viewport.height },
    deviceScaleFactor: 1,
  });
  try {
    if (target.type === 'checkout') {
      const added = await addProductToCart(context, base, productId);
      if (!added.ok) {
        entry.error = `no se pudo añadir el producto ${productId} al carrito (status ${added.status})`;
        return entry;
      }
    }
    const page = await context.newPage();
    const response = await page.goto(entry.url, { waitUntil: 'load', timeout: 60000 });
    entry.status = response ? response.status() : 0;
    entry.finalUrl = page.url();
    if (entry.status !== 200) {
      entry.error = `HTTP ${entry.status} en ${target.url}`;
      return entry;
    }
    if (!matchesExpectedPath(entry.finalUrl, target.expectedPath)) {
      entry.error = `destino ${new URL(entry.finalUrl).pathname} distinto de ${target.expectedPath}`;
      return entry;
    }
    // Igual que el baseline de A: espera animaciones y recursos diferidos.
    await page.waitForTimeout(2000);
    entry.geometry = await measure(page);
    await ensureDir(path.dirname(screenshotAbs));
    await page.screenshot({ path: screenshotAbs, fullPage: true, animations: 'disabled', caret: 'hide' });
    entry.captured = true;
    return entry;
  } catch (error) {
    entry.error = error.message;
    return entry;
  } finally {
    await context.close();
  }
}

/** Diff de dos PNG sobre una región recortada (coordenadas CSS = píxeles). */
function regionDiff(aImg, cImg, regionA, regionC, diffPath) {
  const width = Math.min(regionA.width, regionC.width, aImg.width, cImg.width);
  const height = Math.min(regionA.height, regionC.height, aImg.height, cImg.height);
  if (width <= 0 || height <= 0) return null;

  const crop = (img, region) => {
    const out = Buffer.alloc(width * height * 4);
    for (let y = 0; y < height; y += 1) {
      const srcY = region.top + y;
      const srcStart = (srcY * img.width + region.x) * 4;
      out.fill(img.data.subarray(srcStart, srcStart + width * 4), y * width * 4);
    }
    return out;
  };

  const diff = new PNG({ width, height });
  const diffPixels = pixelmatch(
    crop(aImg, regionA),
    crop(cImg, regionC),
    diff.data,
    width,
    height,
    { threshold: 0.1, includeAA: false },
  );

  if (diffPixels > 0 && diffPath) {
    const outDir = path.dirname(diffPath);
    if (!fsSync.existsSync(outDir)) fsSync.mkdirSync(outDir, { recursive: true });
    fsSync.writeFileSync(diffPath, PNG.sync.write(diff));
  }

  return {
    width,
    height,
    diffPixels,
    ratio: Number((diffPixels / (width * height)).toFixed(6)),
    diffImage: diffPixels > 0 && diffPath ? path.relative(OUT_DIR, diffPath) : null,
  };
}

/** Diff del contenido (`main.main`), del header y de la página completa. */
function pixelDiff(aPath, bPath, diffPath, ga, gc) {
  const a = PNG.sync.read(fsSync.readFileSync(aPath));
  const b = PNG.sync.read(fsSync.readFileSync(bPath));

  const base = {
    aWidth: a.width,
    aHeight: a.height,
    cWidth: b.width,
    cHeight: b.height,
    heightDelta: b.height - a.height,
  };

  const full = regionDiff(
    a,
    b,
    { x: 0, top: 0, width: Math.min(a.width, b.width), height: Math.min(a.height, b.height) },
    { x: 0, top: 0, width: Math.min(a.width, b.width), height: Math.min(a.height, b.height) },
    null,
  );

  let main = null;
  if (ga?.main && gc?.main) {
    main = regionDiff(
      a,
      b,
      { x: ga.main.x, top: ga.main.top, width: ga.main.width, height: ga.main.height },
      { x: gc.main.x, top: gc.main.top, width: gc.main.width, height: gc.main.height },
      diffPath,
    );
  }

  let header = null;
  if (ga?.header && gc?.header) {
    header = regionDiff(
      a,
      b,
      { x: ga.header.x, top: ga.header.top, width: ga.header.width, height: ga.header.height },
      { x: gc.header.x, top: gc.header.top, width: gc.header.width, height: gc.header.height },
      null,
    );
  }

  return {
    ...base,
    full,
    main,
    header,
    // `ratio` es el del contenido: es el que gobierna la gravedad.
    ratio: main ? main.ratio : full ? full.ratio : 0,
    diffPixels: main ? main.diffPixels : full ? full.diffPixels : 0,
    diffImage: main?.diffImage || null,
  };
}

const delta = (a, b) => (a === null || b === null || a === undefined || b === undefined ? null : b - a);

function classify(entry) {
  const info = VISUAL_EXPECTATIONS[entry.page];
  // `defectRequiresCheck`: el defecto solo está activo si falta en C el
  // marcador corregido (p. ej. `.contact-parallax`, `<p><strong>` o sufijo GST).
  const reqCheck = info?.defectRequiresCheck;
  let knownDefect = Boolean(info?.defect);
  if (knownDefect && reqCheck) {
    const check = entry.c.geometry?.checks?.[reqCheck.key];
    const resolved =
      Boolean(check?.present) &&
      (!reqCheck.contains || check.text.includes(reqCheck.contains));
    if (resolved) knownDefect = false;
  }
  const cause = knownDefect
    ? info?.defectCause || info?.cause || ''
    : info?.cause || '';
  // `structuralExempt`: A no es comparable estructuralmente (p. ej. página vacía
  // en A); se ignoran anchos/altos de `main` y se clasifica por píxeles.
  const exempt = Boolean(info?.structuralExempt);
  if (!entry.a.captured || !entry.c.captured) {
    return {
      severity: 'n/a',
      classification: 'no comparable',
      findings: [entry.a.error || entry.c.error],
      cause: VISUAL_EXPECTATIONS[entry.page]?.cause || '',
    };
  }

  const ga = entry.a.geometry;
  const gc = entry.c.geometry;
  const findings = [];

  const cOverflow = gc.scrollWidth > gc.innerWidth + 1;
  const aOverflow = ga.scrollWidth > ga.innerWidth + 1;
  // Un overflow que ya existe en A es paridad, no regresión de C.
  const overflow = cOverflow && !aOverflow;
  if (overflow) {
    findings.push(`overflow horizontal en C: scrollWidth ${gc.scrollWidth} > innerWidth ${gc.innerWidth}`);
  } else if (cOverflow && aOverflow) {
    findings.push(
      `overflow horizontal heredado de A (A ${ga.scrollWidth}/${ga.innerWidth}, C ${gc.scrollWidth}/${gc.innerWidth})`,
    );
  }

  const mainWidthDelta = delta(ga.main?.width, gc.main?.width);
  const widthMismatch = mainWidthDelta !== null && Math.abs(mainWidthDelta) > WIDTH_TOLERANCE;
  if (widthMismatch && !exempt) {
    findings.push(`ancho de main Δ${mainWidthDelta} px (A ${ga.main.width} / C ${gc.main.width})`);
  }
  const headerDelta = delta(ga.header?.height, gc.header?.height);
  if (headerDelta !== null && Math.abs(headerDelta) > WIDTH_TOLERANCE) {
    findings.push(`alto de header Δ${headerDelta} px`);
  }
  const mainTopDelta = delta(ga.main?.top, gc.main?.top);
  if (mainTopDelta !== null && Math.abs(mainTopDelta) > WIDTH_TOLERANCE && !exempt) {
    findings.push(`top de main Δ${mainTopDelta} px`);
  }
  const mainHeightDelta = delta(ga.main?.height, gc.main?.height);

  const structural = overflow || (widthMismatch && !exempt);
  const ratio = entry.pixel ? entry.pixel.ratio : 0;
  const mainHeightAbs = Math.abs(mainHeightDelta || 0);

  // Una altura de contenido distinta implica contenido añadido o ausente: no es
  // un delta de subpíxeles, así que sube la gravedad.
  if (mainHeightAbs > 5 && !exempt) findings.push(`alto de main Δ${mainHeightDelta} px`);

  let severity = 'none';
  if (structural) severity = 'critical';
  else if (mainHeightAbs > 150 || ratio > THRESHOLDS.high) severity = 'high';
  else if (mainHeightAbs > 5 || ratio > THRESHOLDS.medium) severity = 'medium';
  else if (ratio > THRESHOLDS.none) severity = 'low';

  // Una causa esperada documentada nunca supera `medium` salvo rotura
  // estructural; los defectos conocidos mantienen su gravedad real.
  if (cause && !knownDefect && severity === 'high') severity = 'medium';
  if (exempt && severity === 'high') severity = 'medium';
  // Defecto bloqueante declarado (p. ej. Contact/parallax): cualquier
  // desviación medida se eleva a crítica mientras el defecto siga activo;
  // una vez corregido, rige la causa esperada (p. ej. V-15).
  if (info?.blocking && knownDefect && severity !== 'none' && severity !== 'critical') severity = 'critical';

  let classification;
  if (severity === 'critical') classification = 'defecto';
  else if (severity === 'high') classification = knownDefect ? 'defecto' : 'revisar';
  else if (knownDefect) classification = 'defecto';
  else if (severity === 'medium' || severity === 'low') classification = cause ? 'esperada' : 'revisar';
  else classification = 'sin desviación';

  return { severity, classification, findings, structural, cause, knownDefect };
}

const targets = [...PAGES, ...EXTRA_VIEWS].filter(
  (target) => !process.env.NAPT_ONLY || process.env.NAPT_ONLY.split(',').includes(target.name),
);
const viewports = VIEWPORTS.filter(
  (vp) => !process.env.NAPT_VIEWPORT || process.env.NAPT_VIEWPORT.split(',').includes(vp.name),
);
const entries = [];

if (!CLASSIFY_ONLY) {
  const browser = await chromium.launch();
  for (const viewport of viewports) {
    console.log(`\n→ ${viewport.name}px`);
    for (const target of targets) {
      const a = await capture({
        browser,
        base: A_BASE,
        side: 'a',
        target,
        viewport,
        productId: CART_PRODUCT.a,
      });
      const c = await capture({
        browser,
        base: C_BASE,
        side: 'c',
        target,
        viewport,
        productId: CART_PRODUCT.c,
      });
      entries.push({
        page: target.name,
        viewport: viewport.name,
        url: target.url,
        extra: EXTRA_VIEWS.includes(target),
        a,
        c,
        pixel: null,
      });
      const icon = a.captured && c.captured ? '✓' : '–';
      console.log(
        `  ${icon} ${target.name.padEnd(12)} A=${a.status}${a.captured ? '' : ` (${a.error})`} ` +
          `C=${c.status}${c.captured ? '' : ` (${c.error})`}`,
      );
    }
  }
  await browser.close();
} else {
  // Reconstruye las entradas desde el manifiesto previo.
  const previous = JSON.parse(await fs.readFile(path.join(OUT_DIR, 'manifest.json'), 'utf8'));
  for (const entry of previous.entries) {
    entries.push({ ...entry, pixel: null });
  }
  console.log(`Modo --classify-only: ${entries.length} entradas del manifiesto previo`);
}

// Diff de píxeles para cada par capturado.
for (const entry of entries) {
  if (!entry.a.captured || !entry.c.captured) {
    entry.pixel = null;
    continue;
  }
  const aPath = path.join(OUT_DIR, entry.a.screenshot);
  const cPath = path.join(OUT_DIR, entry.c.screenshot);
  if (!fsSync.existsSync(aPath) || !fsSync.existsSync(cPath)) {
    entry.pixel = null;
    entry.a.error = entry.a.error || 'PNG de A ausente';
    entry.c.error = entry.c.error || 'PNG de C ausente';
    continue;
  }
  const diffPath = path.join(OUT_DIR, 'diff', entry.viewport, `${entry.page}.png`);
  entry.pixel = pixelDiff(aPath, cPath, diffPath, entry.a.geometry, entry.c.geometry);
  entry.deviation = classify(entry);
}

// Vistas no capturadas: clasificación explícita.
for (const entry of entries) {
  if (!entry.deviation) entry.deviation = classify(entry);
}

const byViewport = Object.fromEntries(
  VIEWPORTS.map((vp) => {
    const rows = entries.filter((e) => e.viewport === vp.name);
    const count = (severity) => rows.filter((e) => e.deviation.severity === severity).length;
    return [
      vp.name,
      {
        total: rows.length,
        captured: rows.filter((e) => e.a.captured && e.c.captured).length,
        notComparable: rows.filter((e) => e.deviation.classification === 'no comparable').length,
        none: count('none'),
        low: count('low'),
        medium: count('medium'),
        high: count('high'),
        critical: count('critical'),
      },
    ];
  }),
);

const bySeverity = ['critical', 'high', 'medium', 'low', 'none', 'n/a'].reduce((acc, severity) => {
  acc[severity] = entries.filter((e) => e.deviation.severity === severity).length;
  return acc;
}, {});

const byClassification = {};
for (const entry of entries) {
  byClassification[entry.deviation.classification] =
    (byClassification[entry.deviation.classification] || 0) + 1;
}

const summary = {
  views: entries.length,
  capturedPairs: entries.filter((e) => e.a.captured && e.c.captured).length,
  notComparable: entries.filter((e) => e.deviation.classification === 'no comparable').length,
  bySeverity,
  byClassification,
  byViewport,
  footerGlobalDefect: {
    affected: entries.filter((e) => e.a.geometry && e.c.geometry).length,
    note:
      'C omite en el footer `E-mail: carla@nutritionandpersonaltraining.com`, `CAN: +1(780)903 4801` y ' +
      '`Dr. Carla Rodríguez Dimitrescu`; afecta a todas las vistas comparables (C-10-02).',
  },
};

const manifest = {
  task: 'C-10-03',
  generatedAt: new Date().toISOString(),
  aBase: A_BASE,
  cBase: C_BASE,
  cartProducts: CART_PRODUCT,
  viewports: VIEWPORTS.map((vp) => ({ name: vp.name, width: vp.width, height: vp.height })),
  scope: {
    equivalentPages: PAGES.length,
    extraViews: EXTRA_VIEWS.length,
    totalViews: entries.length,
    note:
      'Ámbito aprobado: 23 páginas × 4 viewports = 92 vistas + 4 vistas de `/es/tienda/` (AUD-03). ' +
      '`/es/tienda/` responde 404 en A y en C: esas 4 vistas se solicitan y quedan como no comparable.',
  },
  method: {
    capture: 'fullPage PNG, deviceScaleFactor 1, 2000 ms tras load, animations disabled, caret hide',
    diff: 'pixelmatch 7 (threshold 0.1, includeAA false) sobre el solape de altura mínima; pngjs 7',
    geometry: 'header#main-header, main.main, footer#main-footer y h1 (x, top, width, height)',
    thresholds: THRESHOLDS,
    widthTolerance: WIDTH_TOLERANCE,
    criteria: 'docs/12-paridad-visual-1a1.md (tolerancia ≤5 px; overflow y estructura bloquean)',
  },
  summary,
  entries,
};

await ensureDir(OUT_DIR);
await fs.writeFile(path.join(OUT_DIR, 'manifest.json'), `${JSON.stringify(manifest, null, 2)}\n`, 'utf8');

const cell = (value) => String(value ?? '').replace(/\|/g, '\\|');
const fmtPct = (ratio) => `${(ratio * 100).toFixed(2)} %`;

const md = [];
md.push('# Paridad visual A↔C — tercera pasada (C-10-03)');
md.push('');
md.push(
  `**Generado:** ${manifest.generatedAt} · **A:** ${A_BASE} · **C:** ${C_BASE} · ` +
    `**Vistas:** ${entries.length} (23 páginas × 4 viewports + 4 de \`/es/tienda/\`)`,
);
md.push('');
md.push('## Resumen');
md.push('');
md.push('| Métrica | Valor |');
md.push('|---|---:|');
md.push(`| Vistas de alcance | ${summary.views} |`);
md.push(`| Pares A/C capturados | ${summary.capturedPairs} |`);
md.push(`| No comparables | ${summary.notComparable} |`);
md.push(`| Críticas | ${bySeverity.critical} |`);
md.push(`| Altas | ${bySeverity.high} |`);
md.push(`| Medias | ${bySeverity.medium} |`);
md.push(`| Bajas | ${bySeverity.low} |`);
md.push(`| Sin desviación | ${bySeverity.none} |`);
md.push('');
md.push('### Por viewport');
md.push('');
md.push('| Viewport | Vistas | Capturadas | Sin desv. | Baja | Media | Alta | Crítica | No comparable |');
md.push('|---|---:|---:|---:|---:|---:|---:|---:|---:|');
for (const vp of VIEWPORTS) {
  const row = byViewport[vp.name];
  md.push(
    `| ${vp.name} | ${row.total} | ${row.captured} | ${row.none} | ${row.low} | ${row.medium} | ${row.high} | ${row.critical} | ${row.notComparable} |`,
  );
}
md.push('');
md.push('### Clasificación');
md.push('');
md.push('| Clasificación | Vistas |');
md.push('|---|---:|');
for (const [label, count] of Object.entries(byClassification)) {
  md.push(`| ${label} | ${count} |`);
}
md.push('');
md.push('## Desviación global');
md.push('');
md.push(
  '**Footer incompleto en C** (hallazgo de C-10-02): faltan `E-mail: carla@nutritionandpersonaltraining.com`, ' +
    '`CAN: +1(780)903 4801` y la firma `Dr. Carla Rodríguez Dimitrescu`. Afecta a todas las vistas y explica ' +
    'parte de los deltas de altura/footer de esta tabla.',
);
md.push('');

md.push('## Tabla de desviaciones');
md.push('');
md.push(
  'Solo se listan las vistas con `low` o superior. `Δalto` = altura C − altura A (px); `Δmain` = ' +
    'top/width del contenido; `diff` = píxeles distintos sobre el solape de altura mínima.',
);
md.push('');
md.push('| Página | VP | Δalto | Δfooter top | Δmain top | Δmain w | diff | Gravedad | Clasificación | Causa |');
md.push('|---|---|---:|---:|---:|---:|---:|---|---|---|');
const deviations = entries
  .filter(
    (e) =>
      (e.deviation.severity !== 'none' && e.deviation.severity !== 'n/a') || e.deviation.knownDefect,
  )
  .sort((x, y) => {
    const order = ['critical', 'high', 'medium', 'low'];
    const byS = order.indexOf(x.deviation.severity) - order.indexOf(y.deviation.severity);
    if (byS !== 0) return byS;
    if (x.page !== y.page) return x.page.localeCompare(y.page);
    return Number(x.viewport) - Number(y.viewport);
  });
for (const entry of deviations) {
  md.push(
    `| \`${entry.page}\` | ${entry.viewport} | ${cell(entry.pixel?.heightDelta ?? '—')} | ` +
      `${cell(delta(entry.a.geometry?.footer?.top, entry.c.geometry?.footer?.top) ?? '—')} | ` +
      `${cell(delta(entry.a.geometry?.main?.top, entry.c.geometry?.main?.top) ?? '—')} | ` +
      `${cell(delta(entry.a.geometry?.main?.width, entry.c.geometry?.main?.width) ?? '—')} | ` +
      `${entry.pixel ? fmtPct(entry.pixel.ratio) : '—'} | ${entry.deviation.severity} | ` +
      `${entry.deviation.classification} | ${cell(entry.deviation.cause) || '—'} |`,
  );
}
md.push('');
md.push(
  `Vistas sin desviación medida: **${bySeverity.none}** de ${summary.capturedPairs} pares capturados.`,
);
md.push('');

md.push('## Desviaciones por página (peor caso)');
md.push('');
md.push('| Página | Peor gravedad | Clasificación | Causa |');
md.push('|---|---|---|---|');
const severityRank = ['critical', 'high', 'medium', 'low', 'none', 'n/a'];
for (const target of targets) {
  const rows = entries.filter((e) => e.page === target.name);
  const worst = rows
    .map((e) => e.deviation.severity)
    .sort((x, y) => severityRank.indexOf(x) - severityRank.indexOf(y))[0];
  const sample = rows.find((e) => e.deviation.severity === worst);
  md.push(
    `| \`${target.name}\` | ${worst} | ${cell(sample?.deviation.classification)} | ` +
      `${cell(sample?.deviation.cause) || '—'} |`,
  );
}
md.push('');

md.push('## Hallazgos estructurales');
md.push('');
const structuralFindings = [];
for (const entry of entries) {
  for (const finding of entry.deviation.findings || []) {
    const isHeight = finding.startsWith('alto de main');
    if (isHeight) {
      const match = finding.match(/Δ(-?\d+)/);
      const px = match ? Math.abs(Number(match[1])) : 0;
      // Los deltas de altura pequeños son consecuencia de contenido esperado
      // (relacionados, PayPal, traducciones); solo interesan los grandes y los
      // de vistas que no son `esperada`.
      if (px <= 150) continue;
      if (entry.deviation.classification === 'esperada') continue;
    }
    structuralFindings.push(`${entry.page}@${entry.viewport}: ${finding}`);
  }
}
if (structuralFindings.length === 0) {
  md.push('Sin overflow propio de C ni deltas de ancho/header/top de `main` > 5 px.');
} else {
  for (const finding of [...new Set(structuralFindings)]) md.push(`- ${finding}`);
}
md.push('');

md.push('## No comparables');
md.push('');
md.push('| Página | Viewport | A | C | Motivo |');
md.push('|---|---|---:|---:|---|');
for (const entry of entries.filter((e) => e.deviation.classification === 'no comparable')) {
  md.push(
    `| \`${entry.page}\` | ${entry.viewport} | ${entry.a.status} | ${entry.c.status} | ` +
      `${cell(entry.a.error || entry.c.error) || '—'} |`,
  );
}
md.push('');

md.push('## Criterio de aceptación (docs/12)');
md.push('');
md.push('- Capturas A y C en 1440/1024/768/390 para las 92 vistas equivalentes.');
md.push('- `/es/tienda/` (4 vistas) queda `no comparable` (404 en A y en C, AUD-03); no se inventa contenido.');
md.push('- Deltas ≤5 px se documentan y no bloquean; overflow o cambio de estructura bloquean.');
md.push('- Cada desviación lleva gravedad y causa: `esperada` (idioma, AUD-03, T-019, NF-3, slider aleatorio) o `defecto`/`revisar`.');
md.push('');

await fs.writeFile(path.join(OUT_DIR, 'deviations.md'), `${md.join('\n')}\n`, 'utf8');

console.log(`\nManifest: ${path.join(OUT_DIR, 'manifest.json')}`);
console.log(`Desviaciones: ${path.join(OUT_DIR, 'deviations.md')}`);
console.log(
  `Resumen: ${summary.views} vistas · ${summary.capturedPairs} pares capturados · ` +
    `${summary.notComparable} no comparable · severidad ${JSON.stringify(bySeverity)}`,
);
console.log(`Clasificación: ${JSON.stringify(byClassification)}`);
