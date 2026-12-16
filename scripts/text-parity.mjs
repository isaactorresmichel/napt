/**
 * C-10-02 — Diff textual A↔C (Plan C).
 *
 * Compara el texto renderizado de las 23 páginas equivalentes A↔C en los 4
 * viewports (92 vistas) más las 4 vistas extra de `/es/tienda/` (AUD-03),
 * total 96 vistas, y emite:
 *
 *   napt-progressive/content/qa/text-parity/report.md
 *   napt-progressive/content/qa/text-parity/manifest.json
 *
 * El texto se extrae por secciones (`header#main-header`, `main.main`,
 * `footer#main-footer`) para separar la diferencia global del footer del
 * contenido real de cada página.
 *
 * Uso:
 *   node scripts/text-parity.mjs
 *   NAPT_A_BASE=... NAPT_C_BASE=... node scripts/text-parity.mjs
 *
 * Normalización aplicada antes de comparar:
 *   - entidades HTML ya decodificadas por `innerText`;
 *   - comillas tipográficas → rectas, guiones largos → `-`, elipsis → `...`;
 *   - NBSP, zero-width y espacios colapsados;
 *   - saltos de línea = fronteras de bloque (`innerText`), nunca wrapping;
 *   - líneas vacías y duplicados consecutivos eliminados.
 *
 * Zonas volátiles excluidas (DOM + líneas):
 *   - selectores de idioma, aviso de cookies, barra de admin, texto
 *     solo-para-lectores, inputs ocultos (nonces/tokens de formulario);
 *   - líneas con nonce, hashes hexadecimales, horas sueltas y sellos
 *     "actualizado/updated" con hora.
 *
 * Exit code: 0 siempre que el reporte se genere (las diferencias son
 * evidencia, no fallo del script). 1 solo si no se puede escribir la salida.
 */
import { chromium } from 'playwright';
import fs from 'node:fs/promises';
import path from 'node:path';
import {
  A_BASE,
  C_BASE,
  VIEWPORTS,
  PAGES,
  EXTRA_VIEWS,
  CART_PRODUCT,
  MAIN_EXPECTATIONS,
  addProductToCart,
} from './lib/parity-targets.mjs';

const OUT_DIR = 'napt-progressive/content/qa/text-parity';

/** Selectores eliminados del DOM antes de extraer texto. */
const REMOVE_SELECTORS = [
  { selector: 'script,style,noscript,template', reason: 'código, no texto visible' },
  { selector: '#wpadminbar', reason: 'barra de administración' },
  {
    selector:
      '.lang-item,.language-container,.pll-switcher-flag,.polylang-item,.pll-switcher,.pll-switcher-select,.wpml-ls,.trp-language-switcher',
    reason: 'selector de idioma (implementación distinta, no es contenido)',
  },
  {
    selector:
      '#cookie-law-info-bar,.cli-modal,.cli-modal-backdrop,.cky-consent-container,[class*=cookie-consent],[id*=cookie-law]',
    reason: 'aviso de cookies',
  },
  { selector: 'input[type=hidden]', reason: 'nonces y tokens de formulario' },
  {
    selector: '.screen-reader-text,.sr-only,[class*=visually-hidden]',
    reason: 'texto oculto solo para lectores de pantalla (WooCommerce 9+ lo añade en precios)',
  },
];

/** Patrones de línea volátil (se descartan y se registran en el manifiesto). */
const VOLATILE_LINES = [
  { id: 'nonce', re: /\bnonce\b/i, reason: 'nonce de WordPress' },
  // Solo hashes hexadecimales: un email o un dominio largo NO son volátiles
  // (p. ej. `E-mail: carla@nutritionandpersonaltraining.com` es contenido).
  { id: 'token', re: /\b[0-9a-f]{16,}\b/i, reason: 'hash hexadecimal largo' },
  { id: 'clock', re: /^\d{1,2}:\d{2}(:\d{2})?(\s*(am|pm))?$/i, reason: 'hora suelta' },
  {
    id: 'stamp',
    re: /^(actualizado|updated|last updated|publicado|published)\b.*\d{1,2}:\d{2}/i,
    reason: 'sello de fecha/hora',
  },
];

const ZERO_WIDTH = /[\u200B-\u200D\uFEFF]/g;

function normalizeLine(line) {
  return line
    .replace(ZERO_WIDTH, '')
    .replace(/\u00a0/g, ' ')
    .replace(/[\u2018\u2019\u201b\u2032]/g, "'")
    .replace(/[\u201c\u201d\u201f\u2033]/g, '"')
    .replace(/[\u2013\u2014\u2212]/g, '-')
    .replace(/\u2026/g, '...')
    .replace(/\t/g, ' ')
    .replace(/\s+/g, ' ')
    .trim();
}

function isVolatile(line) {
  return VOLATILE_LINES.find((rule) => rule.re.test(line)) || null;
}

function cleanLines(raw) {
  const dropped = {};
  const lines = [];
  for (const rawLine of (raw || '').split('\n')) {
    const line = normalizeLine(rawLine);
    if (!line) continue;
    const volatile = isVolatile(line);
    if (volatile) {
      dropped[volatile.reason] = (dropped[volatile.reason] || 0) + 1;
      continue;
    }
    if (lines.length > 0 && lines[lines.length - 1] === line) continue;
    lines.push(line);
  }
  return { lines, dropped };
}

/** Extrae el texto renderizado normalizado por secciones. */
async function extractText(page) {
  const removed = await page.evaluate((selectors) => {
    const counts = {};
    for (const { selector, reason } of selectors) {
      let n = 0;
      for (const el of document.querySelectorAll(selector)) {
        el.remove();
        n += 1;
      }
      if (n > 0) counts[reason] = (counts[reason] || 0) + n;
    }
    return counts;
  }, REMOVE_SELECTORS);

  const raw = await page.evaluate(() => {
    const read = (selector) => {
      const el = document.querySelector(selector);
      return el ? el.innerText || '' : null;
    };
    return {
      header: read('header#main-header') ?? read('header'),
      main: read('main.main') ?? read('main'),
      footer: read('footer#main-footer') ?? read('footer'),
      title: document.title.trim(),
      lang: document.documentElement.lang || '',
      h1: (document.querySelector('h1')?.innerText || '').replace(/\s+/g, ' ').trim(),
    };
  });

  const dropped = {};
  const sections = {};
  for (const key of ['header', 'main', 'footer']) {
    const cleaned = cleanLines(raw[key]);
    sections[key] = cleaned.lines;
    for (const [reason, count] of Object.entries(cleaned.dropped)) {
      dropped[reason] = (dropped[reason] || 0) + count;
    }
  }

  return {
    sections,
    meta: { title: raw.title, lang: raw.lang, h1: raw.h1 },
    removed,
    dropped,
  };
}

/** LCS line-level con recorte de prefijo/sufijo y fallback acotado. */
function lcsDiff(a, b) {
  const n = a.length;
  const m = b.length;
  const ops = [];
  let start = 0;
  while (start < n && start < m && a[start] === b[start]) start += 1;
  let endA = n;
  let endB = m;
  while (endA > start && endB > start && a[endA - 1] === b[endB - 1]) {
    endA -= 1;
    endB -= 1;
  }

  for (let i = 0; i < start; i += 1) ops.push({ type: 'equal', line: a[i] });

  const midA = a.slice(start, endA);
  const midB = b.slice(start, endB);

  if (midA.length === 0 || midB.length === 0 || midA.length * midB.length > 400000) {
    for (const line of midA) ops.push({ type: 'remove', line });
    for (const line of midB) ops.push({ type: 'add', line });
  } else {
    const rows = midA.length + 1;
    const cols = midB.length + 1;
    const dp = Array.from({ length: rows }, () => new Uint32Array(cols));
    for (let i = midA.length - 1; i >= 0; i -= 1) {
      for (let j = midB.length - 1; j >= 0; j -= 1) {
        dp[i][j] =
          midA[i] === midB[j] ? dp[i + 1][j + 1] + 1 : Math.max(dp[i + 1][j], dp[i][j + 1]);
      }
    }
    let i = 0;
    let j = 0;
    while (i < midA.length && j < midB.length) {
      if (midA[i] === midB[j]) {
        ops.push({ type: 'equal', line: midA[i] });
        i += 1;
        j += 1;
      } else if (dp[i + 1][j] >= dp[i][j + 1]) {
        ops.push({ type: 'remove', line: midA[i] });
        i += 1;
      } else {
        ops.push({ type: 'add', line: midB[j] });
        j += 1;
      }
    }
    while (i < midA.length) {
      ops.push({ type: 'remove', line: midA[i] });
      i += 1;
    }
    while (j < midB.length) {
      ops.push({ type: 'add', line: midB[j] });
      j += 1;
    }
  }

  for (let k = 0; k < n - endA; k += 1) ops.push({ type: 'equal', line: a[endA + k] });
  return ops;
}

/** Agrupa operaciones distintas en hunks con 1 línea de contexto. */
function toHunks(ops, context = 1) {
  const changeIdx = ops.map((op, idx) => (op.type === 'equal' ? -1 : idx)).filter((idx) => idx >= 0);
  if (changeIdx.length === 0) return [];
  const hunks = [];
  let current = null;
  for (const idx of changeIdx) {
    const from = Math.max(0, idx - context);
    const to = Math.min(ops.length - 1, idx + context);
    if (current && from <= current.to + 1) {
      current.to = Math.max(current.to, to);
    } else {
      if (current) hunks.push(current);
      current = { from, to };
    }
  }
  if (current) hunks.push(current);

  return hunks.map((hunk) => {
    const slice = ops.slice(hunk.from, hunk.to + 1);
    return {
      removed: slice.filter((op) => op.type === 'remove').map((op) => op.line),
      added: slice.filter((op) => op.type === 'add').map((op) => op.line),
      context: slice.filter((op) => op.type === 'equal').map((op) => op.line),
    };
  });
}

const truncate = (value, max = 220) => (value.length > max ? `${value.slice(0, max)}…` : value);

function diffSection(aLines, cLines) {
  const ops = lcsDiff(aLines, cLines);
  const hunks = toHunks(ops);
  const removed = ops.filter((op) => op.type === 'remove').length;
  const added = ops.filter((op) => op.type === 'add').length;
  return {
    result: removed === 0 && added === 0 ? 'igual' : 'difiere',
    counts: { removed, added, hunks: hunks.length, aLines: aLines.length, cLines: cLines.length },
    hunks,
  };
}

/** Carga una URL con estado controlado y devuelve su texto por secciones. */
async function readSite({ browser, base, target, viewport, productId }) {
  const context = await browser.newContext({
    viewport: { width: viewport.width, height: viewport.height },
    deviceScaleFactor: 1,
  });
  const result = {
    url: `${base}${target.url}`,
    finalUrl: null,
    status: 0,
    sections: { header: [], main: [], footer: [] },
    meta: { title: '', lang: '', h1: '' },
    removed: {},
    dropped: {},
    error: '',
  };
  try {
    if (target.type === 'checkout') {
      const added = await addProductToCart(context, base, productId);
      if (!added.ok) {
        result.error = `no se pudo añadir el producto ${productId} al carrito (status ${added.status})`;
        return result;
      }
    }
    const page = await context.newPage();
    const response = await page.goto(result.url, { waitUntil: 'load', timeout: 60000 });
    result.status = response ? response.status() : 0;
    result.finalUrl = page.url();
    if (result.status !== 200) {
      result.error = `HTTP ${result.status} en ${target.url}`;
      return result;
    }
    if (target.expectedPath) {
      const finalPath = new URL(result.finalUrl).pathname;
      const norm = (v) => (v.length > 1 ? v.replace(/\/+$/, '') : v);
      if (norm(finalPath) !== norm(target.expectedPath)) {
        result.error = `destino ${finalPath} distinto de ${target.expectedPath}`;
        return result;
      }
    }
    await page.waitForTimeout(600);
    const extracted = await extractText(page);
    result.sections = extracted.sections;
    result.meta = extracted.meta;
    result.removed = extracted.removed;
    result.dropped = extracted.dropped;
    return result;
  } catch (error) {
    result.error = error.message;
    return result;
  } finally {
    await context.close();
  }
}

const browser = await chromium.launch();
const targets = [...PAGES, ...EXTRA_VIEWS];
const entries = [];

for (const viewport of VIEWPORTS) {
  console.log(`\n→ ${viewport.name}px`);
  for (const target of targets) {
    const a = await readSite({ browser, base: A_BASE, target, viewport, productId: CART_PRODUCT.a });
    const c = await readSite({ browser, base: C_BASE, target, viewport, productId: CART_PRODUCT.c });

    const entry = {
      page: target.name,
      viewport: viewport.name,
      url: target.url,
      extra: EXTRA_VIEWS.includes(target),
      a: {
        url: a.url,
        status: a.status,
        error: a.error,
        finalUrl: a.finalUrl,
        title: a.meta.title,
        lang: a.meta.lang,
        h1: a.meta.h1,
        lines: { header: a.sections.header.length, main: a.sections.main.length, footer: a.sections.footer.length },
      },
      c: {
        url: c.url,
        status: c.status,
        error: c.error,
        finalUrl: c.finalUrl,
        title: c.meta.title,
        lang: c.meta.lang,
        h1: c.meta.h1,
        lines: { header: c.sections.header.length, main: c.sections.main.length, footer: c.sections.footer.length },
      },
      excluded: { a: a.removed, c: c.removed, droppedA: a.dropped, droppedC: c.dropped },
      sections: {},
      result: 'no comparable',
      classification: null,
      reason: '',
      counts: { removed: 0, added: 0, hunks: 0 },
    };

    if (a.status !== 200 || c.status !== 200) {
      entry.result = 'no comparable';
      entry.reason = [a.error && `A: ${a.error}`, c.error && `C: ${c.error}`]
        .filter(Boolean)
        .join(' · ');
    } else {
      for (const key of ['header', 'main', 'footer']) {
        const section = diffSection(a.sections[key], c.sections[key]);
        entry.sections[key] = {
          result: section.result,
          counts: section.counts,
          hunks: section.hunks.slice(0, 30).map((hunk) => ({
            removed: hunk.removed.slice(0, 10).map((line) => truncate(line)),
            added: hunk.added.slice(0, 10).map((line) => truncate(line)),
            context: hunk.context.slice(0, 2).map((line) => truncate(line, 120)),
          })),
        };
      }
      const anyDiff = ['header', 'main', 'footer'].some((k) => entry.sections[k].result === 'difiere');
      entry.result = anyDiff ? 'difiere' : 'igual';
      entry.counts = ['header', 'main', 'footer'].reduce(
        (acc, key) => ({
          removed: acc.removed + entry.sections[key].counts.removed,
          added: acc.added + entry.sections[key].counts.added,
          hunks: acc.hunks + entry.sections[key].counts.hunks,
        }),
        { removed: 0, added: 0, hunks: 0 },
      );

      const expectation = MAIN_EXPECTATIONS[target.name];
      if (entry.sections.main.result === 'igual') {
        entry.classification = 'sin diferencia de contenido';
        entry.reason = entry.sections.footer.result === 'difiere' ? 'Solo difiere el footer global.' : '';
      } else if (expectation) {
        // Un defecto marcado con `defectRequiresText` deja de estar activo
        // cuando el texto de C ya contiene todas las piezas esperadas.
        const cMainText = c.sections.main.join('\n');
        const defectActive =
          Boolean(expectation.defect) &&
          (!Array.isArray(expectation.defectRequiresText) ||
            !expectation.defectRequiresText.every((needle) => cMainText.includes(needle)));
        entry.classification = defectActive ? 'esperada + defecto' : 'esperada';
        entry.reason = defectActive
          ? expectation.defectReason || expectation.reason
          : expectation.reason;
      } else {
        entry.classification = 'revisar';
        entry.reason = 'Diferencia de contenido sin causa documentada: revisar.';
      }
      entry.contentResult = entry.sections.main.result;
      entry.footerDiffers = entry.sections.footer.result === 'difiere';
    }

    entries.push(entry);
    const icon = entry.result === 'igual' ? '✓' : entry.result === 'difiere' ? '≠' : '–';
    console.log(
      `  ${icon} ${target.name.padEnd(12)} A=${a.status} C=${c.status} ${entry.result} ${entry.classification || ''}`,
    );
  }
}

await browser.close();

const total = entries.length;
const comparable = entries.filter((e) => e.result !== 'no comparable');
const notComparable = entries.filter((e) => e.result === 'no comparable');
const contentEqual = entries.filter((e) => e.contentResult === 'igual');
const contentDiffer = entries.filter((e) => e.contentResult === 'difiere');
const footerDiffers = entries.filter((e) => e.footerDiffers);
const byClass = {};
for (const entry of comparable) byClass[entry.classification] = (byClass[entry.classification] || 0) + 1;
const byViewport = Object.fromEntries(
  VIEWPORTS.map((vp) => {
    const rows = entries.filter((e) => e.viewport === vp.name);
    const tally = (value) => rows.filter((e) => e.result === value).length;
    return [
      vp.name,
      {
        total: rows.length,
        contentEqual: rows.filter((e) => e.contentResult === 'igual').length,
        contentDiffer: rows.filter((e) => e.contentResult === 'difiere').length,
        notComparable: tally('no comparable'),
      },
    ];
  }),
);

/** Diferencia global del footer, agregada una sola vez por viewport. */
const footerGlobal = Object.fromEntries(
  VIEWPORTS.map((vp) => {
    const rows = entries.filter((e) => e.viewport === vp.name && e.a.status === 200 && e.c.status === 200);
    const sample = rows.find((e) => e.sections?.footer?.result === 'difiere');
    const affected = rows.filter((e) => e.sections?.footer?.result === 'difiere').length;
    const mainDiffers = rows.filter((e) => e.sections?.main?.result === 'difiere').length;
    return [
      vp.name,
      {
        affected,
        comparable: rows.length,
        mainDiffers,
        sampleHunks: sample ? sample.sections.footer.hunks.slice(0, 3) : [],
      },
    ];
  }),
);

const sectionSummary = {
  headerDiffer: entries.filter((e) => e.sections?.header?.result === 'difiere').length,
  mainDiffer: entries.filter((e) => e.sections?.main?.result === 'difiere').length,
  footerDiffer: entries.filter((e) => e.sections?.footer?.result === 'difiere').length,
};

const summary = {
  views: total,
  comparable: comparable.length,
  contentEqual: contentEqual.length,
  contentDiffer: contentDiffer.length,
  footerDiffers: footerDiffers.length,
  notComparable: notComparable.length,
  byClassification: byClass,
  byViewport,
  sections: sectionSummary,
};

const manifest = {
  task: 'C-10-02',
  generatedAt: new Date().toISOString(),
  aBase: A_BASE,
  cBase: C_BASE,
  cartProducts: CART_PRODUCT,
  viewports: VIEWPORTS.map((vp) => vp.name),
  scope: {
    equivalentPages: PAGES.length,
    extraViews: EXTRA_VIEWS.length,
    totalViews: total,
    note:
      'EXTRA_VIEWS son las 4 vistas de `/es/tienda/` aprobadas en el alcance (AUD-03). ' +
      'La URL responde 404 en A y en C, así que quedan como no comparable.',
  },
  sections: ['header#main-header', 'main.main', 'footer#main-footer'],
  normalization: {
    entities: 'innerText ya entrega entidades HTML decodificadas',
    quotes: 'comillas tipográficas → rectas',
    dashes: 'guiones largos/en dash → `-`; elipsis → `...`',
    spaces: 'NBSP, zero-width y espacios colapsados',
    breaks: 'saltos = fronteras de bloque; el wrapping de layout no genera saltos',
    duplicates: 'líneas vacías y duplicados consecutivos eliminados',
  },
  exclusions: {
    selectors: REMOVE_SELECTORS,
    lineRules: VOLATILE_LINES.map(({ id, re, reason }) => ({ id, pattern: String(re), reason })),
  },
  footerGlobal,
  summary,
  entries,
};

await fs.mkdir(OUT_DIR, { recursive: true });
await fs.writeFile(path.join(OUT_DIR, 'manifest.json'), `${JSON.stringify(manifest, null, 2)}\n`, 'utf8');

const cell = (value) => (value || '').replace(/\|/g, '\\|');

const md = [];
md.push('# Diff textual A↔C — C-10-02 (Plan C)');
md.push('');
md.push(
  `**Generado:** ${manifest.generatedAt} · **A:** ${A_BASE} · **C:** ${C_BASE} · ` +
    `**Vistas:** ${total} (${PAGES.length} páginas × 4 viewports + ${EXTRA_VIEWS.length} página extra × 4 viewports)`,
);
md.push('');
md.push('## Resumen');
md.push('');
md.push('| Métrica | Valor |');
md.push('|---|---:|');
md.push(`| Vistas clasificadas | ${total} |`);
md.push(`| Comparables (A y C 200) | ${summary.comparable} |`);
md.push(`| Contenido \`main\` idéntico | ${summary.contentEqual} |`);
md.push(`| Contenido \`main\` con diferencias | ${summary.contentDiffer} |`);
md.push(`| Footer global distinto (todas las comparables) | ${summary.footerDiffers} |`);
md.push(`| No comparable | ${summary.notComparable} |`);
md.push('');
md.push('Clasificación por contenido:');
md.push('');
md.push('| Clasificación | Vistas |');
md.push('|---|---:|');
for (const [label, count] of Object.entries(byClass)) {
  md.push(`| ${label} | ${count} |`);
}
md.push('');
md.push('### Por viewport');
md.push('');
md.push('| Viewport | Vistas | Contenido igual | Contenido difiere | No comparable |');
md.push('|---|---:|---:|---:|---:|');
for (const vp of VIEWPORTS) {
  const row = byViewport[vp.name];
  md.push(
    `| ${vp.name} | ${row.total} | ${row.contentEqual} | ${row.contentDiffer} | ${row.notComparable} |`,
  );
}
md.push('');
md.push('### Por sección');
md.push('');
md.push('| Sección | Vistas que difieren |');
md.push('|---|---:|');
md.push(`| Header (\`header#main-header\`) | ${sectionSummary.headerDiffer} |`);
md.push(`| Contenido (\`main.main\`) | ${sectionSummary.mainDiffer} |`);
md.push(`| Footer (\`footer#main-footer\`) | ${sectionSummary.footerDiffer} |`);
md.push('');

md.push('## Diferencia global del footer');
md.push('');
md.push(
  'Afecta a todas las vistas comparables: **C omite el bloque de contacto del footer ' +
    '(`E-mail:`, `carla@nutritionandpersonaltraining.com`, `CAN: +1(780)903 4801`) y la firma ' +
    '`Dr. Carla Rodríguez Dimitrescu`**. Es un defecto de contenido, no una diferencia de idioma.',
);
md.push('');
md.push('| Viewport | Vistas afectadas | Vistas con contenido (`main`) distinto |');
md.push('|---|---:|---:|');
for (const vp of VIEWPORTS) {
  const row = footerGlobal[vp.name];
  md.push(`| ${vp.name} | ${row.affected}/${row.comparable} | ${row.mainDiffers} |`);
}
md.push('');
const footerSample = footerGlobal['1440']?.sampleHunks || [];
if (footerSample.length > 0) {
  md.push('Diff del footer (muestra 1440):');
  md.push('');
  md.push('```diff');
  for (const hunk of footerSample) {
    for (const line of hunk.removed) md.push(`- ${line}`);
    for (const line of hunk.added) md.push(`+ ${line}`);
  }
  md.push('```');
  md.push('');
}

md.push('## Matriz por página');
md.push('');
md.push(
  'La matriz refleja el **contenido** (`main.main`): `=` idéntico · `≠` difiere · `–` no comparable. ' +
    'El footer difiere en todas las vistas comparables y se documenta aparte.',
);
md.push('');
md.push('| Página | URL | 1440 | 1024 | 768 | 390 | Clasificación |');
md.push('|---|---|---|---|---|---|---|');
const classOrder = ['revisar', 'esperada + defecto', 'esperada', 'sin diferencia de contenido'];
for (const target of targets) {
  const row = [];
  let classification = '—';
  for (const vp of VIEWPORTS) {
    const e = entries.find((item) => item.page === target.name && item.viewport === vp.name);
    row.push(e.contentResult === 'igual' ? '=' : e.contentResult === 'difiere' ? '≠' : '–');
    if (e.classification) {
      if (classification === '—' || classOrder.indexOf(e.classification) < classOrder.indexOf(classification)) {
        classification = e.classification;
      }
    }
  }
  md.push(`| \`${target.name}\` | \`${target.url}\` | ${row.join(' | ')} | ${classification} |`);
}
md.push('');

md.push('## Detalle de contenido (`main.main`)');
md.push('');
const contentDiffs = contentDiffer;
if (contentDiffs.length === 0) {
  md.push('El contenido de las 92 vistas comparables es textualmente igual.');
  md.push('');
} else {
  for (const entry of contentDiffs) {
    md.push(`### ${entry.page} @ ${entry.viewport} — ${entry.classification}`);
    md.push('');
    md.push(`- URL A: \`${entry.a.url}\` (${entry.a.status}) · URL C: \`${entry.c.url}\` (${entry.c.status})`);
    md.push(
      `- Líneas main: A ${entry.sections.main.counts.aLines} · C ${entry.sections.main.counts.cLines} · ` +
        `Δ −${entry.sections.main.counts.removed}/+${entry.sections.main.counts.added}`,
    );
    md.push(`- Títulos: A \`${cell(entry.a.title)}\` · C \`${cell(entry.c.title)}\``);
    md.push(`- H1: A \`${cell(entry.a.h1)}\` · C \`${cell(entry.c.h1)}\``);
    md.push(`- Clasificación: **${entry.classification}** — ${entry.reason}`);
    md.push('');
    for (const [idx, hunk] of entry.sections.main.hunks.entries()) {
      md.push(`**Hunk ${idx + 1}**`);
      md.push('');
      md.push('```diff');
      for (const line of hunk.removed) md.push(`- ${line}`);
      for (const line of hunk.added) md.push(`+ ${line}`);
      md.push('```');
      md.push('');
    }
  }
}

md.push('## Títulos de documento');
md.push('');
md.push('| Página | Título A | Título C | Estado |');
md.push('|---|---|---|---|');
const seenTitles = new Set();
for (const entry of entries) {
  if (entry.viewport !== '1440' || seenTitles.has(entry.page)) continue;
  seenTitles.add(entry.page);
  const same = entry.a.title === entry.c.title;
  md.push(
    `| \`${entry.page}\` | ${cell(entry.a.title) || '—'} | ${cell(entry.c.title) || '—'} | ${same ? 'igual' : 'difiere'} |`,
  );
}
md.push('');
md.push(
  'El separador y el nombre del sitio difieren de forma global (`–` + `&` en A vs `-` + `and` en C) ' +
    'y la home EN de A usa un `<title>` largo tipo descripción; se registra como diferencia ' +
    'SEO, no como defecto visual.',
);
md.push('');

md.push('## Normalización y exclusiones');
md.push('');
md.push('- Entidades HTML: `innerText` ya las decodifica.');
md.push('- Comillas tipográficas → rectas; `–`/`—`/`−` → `-`; `…` → `...`.');
md.push('- NBSP, zero-width y espacios colapsados; saltos = fronteras de bloque (el wrapping no cuenta).');
md.push('- Líneas vacías y duplicados consecutivos eliminados.');
md.push('- Zonas volátiles excluidas del DOM:');
for (const rule of REMOVE_SELECTORS) {
  md.push(`  - \`${rule.selector}\` — ${rule.reason}.`);
}
md.push('- Líneas volátiles descartadas: nonces, hashes hexadecimales ≥16, horas sueltas y sellos de fecha/hora.');
md.push('- Se compara por secciones para no mezclar el defecto global del footer con el contenido.');
md.push('');

md.push('## No comparables');
md.push('');
md.push('| Página | Viewport | A | C | Motivo |');
md.push('|---|---|---:|---:|---|');
for (const entry of notComparable) {
  md.push(
    `| \`${entry.page}\` | ${entry.viewport} | ${entry.a.status} | ${entry.c.status} | ${cell(entry.reason) || '—'} |`,
  );
}
md.push('');
md.push('## Criterio de aceptación');
md.push('');
md.push(
  '- Las 96 vistas quedan clasificadas: contenido `idéntico`, `difiere` o `no comparable`, y cada vista con diferencias queda etiquetada como `esperada`, `esperada + defecto` o `revisar`.',
);
md.push(
  '- El defecto del footer (contacto + firma ausentes) se reporta una sola vez y afecta a las 92 vistas comparables.',
);
md.push(
  '- `/es/tienda/` (4 vistas) queda `no comparable` porque responde 404 en A y en C; AUD-03 sigue abierto y no se inventa contenido para forzar la comparación.',
);
md.push('');

await fs.writeFile(path.join(OUT_DIR, 'report.md'), `${md.join('\n')}\n`, 'utf8');

console.log(`\nReporte: ${path.join(OUT_DIR, 'report.md')}`);
console.log(`Manifest: ${path.join(OUT_DIR, 'manifest.json')}`);
console.log(
  `Resumen: ${summary.views} vistas · ${summary.contentEqual} contenido idéntico · ` +
    `${summary.contentDiffer} contenido distinto · ${summary.notComparable} no comparable · ` +
    `footer distinto ${summary.footerDiffers}`,
);
console.log(`Clasificación: ${JSON.stringify(byClass)}`);
console.log(`Secciones: ${JSON.stringify(sectionSummary)}`);
