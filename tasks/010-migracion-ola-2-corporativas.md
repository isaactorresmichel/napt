# T-010 — Migración ola 2: corporativas

- **Estado:** ⏳ pending
- **Prioridad:** media
- **Depende de:** T-008, T-009
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md), [`docs/09-mapa-urls-y-redirects.md`](../docs/09-mapa-urls-y-redirects.md), [`docs/12-paridad-visual-1a1.md`](../docs/12-paridad-visual-1a1.md), [`docs/15-ajustes-finales.md`](../docs/15-ajustes-finales.md), [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md)

## Contexto

Ola 2 del plan de migración: páginas corporativas. Las **10 páginas EN/ES ya
existen en B** (About, Contact, Videos, Terms y Blog, más sus parejas Polylang);
esta tarea **cierra la ola**, no la reconstruye. Lista y alcance operativo en
`docs/06` §“Ola 2 — Corporativas”; rutas canónicas en `docs/09`.

## Alcance

**Cierre de la ola.** No se rehace markup, diseño ni contenido de páginas ya
construidas: se verifica, se completa lo que falte y se cierra o aprueba lo que
quede abierto.

## Pasos

1. Verificar las **10 rutas** de `docs/09` §“Mapa de páginas y productos”:
   `/about-us/`, `/es/nosotros/`, `/contact/`, `/es/contacto/`, `/videos/`,
   `/es/videos-es/`, `/terms-and-conditions/`, `/es/terminos-y-condiciones/`,
   `/blog/`, `/es/blog-es/`.
2. **Contact EN/ES**: completar el formulario Elementor Pro Form en ambos
   idiomas y comprobar el envío real contra **Mailpit**
   (`http://localhost:8025`).
3. **Residuales AJ-11…AJ-64** de `docs/15` §“Detalles diferidos por página”:
   cerrarlos con el criterio de su fila o **aceptarlos como desviación** con
   fila en `docs/12` §“Registro de desviaciones”.
4. **QA 1:1** de las 10 rutas en **1440 / 1024 / 768 / 390**.
5. **Enlaces y `title`**: sin enlaces internos rotos y `<title>` no vacío y
   distinto entre EN/ES. El **canonical** (AJ-64, ligado a AJ-09) se cierra en
   **T-012**; aquí solo se comprueba que no falte ni se duplique.

- **Services EN/ES queda excluido**: diferido a T-011 (Ola 3) por decisión del
  arquitecto (2026-12-08).

## Notas de alcance

- **Pendientes de la fase final.** La Home y sus residuales no forman parte de
  esta ola: quedan en la fase de ajustes de
  [`docs/15-ajustes-finales.md`](../docs/15-ajustes-finales.md).
- **Videos EN/ES** ya está construido (cerrado el 2026-12-09); el registro
  técnico vive en `docs/06` §“Ola 2 — Corporativas”. Queda fuera de esta ola el
  QA visual final de Videos.
- **Canonical vs T-012:** AJ-64 (canonical de Terms) depende de AJ-09 (schema
  SEO), diferido. T-010 no cierra AJ-09; T-012 aplica y verifica el canonical de
  las 10 páginas del mapa.

## Criterios de aceptación

### 1. Las 10 rutas responden `200`

```bash
for p in /about-us/ /es/nosotros/ /contact/ /es/contacto/ /videos/ /es/videos-es/ /terms-and-conditions/ /es/terminos-y-condiciones/ /blog/ /es/blog-es/; do curl -so /dev/null -w "%{http_code} $p\n" http://napt-next.localhost:8090$p; done
```

→ **10 líneas `200`** (sin `3xx` ni `404`).

- [ ] 10/10 en `200`.

### 2. Cada página enlaza su pareja Polylang

```bash
B=http://napt-next.localhost:8090
for pair in \
  "/about-us/|/es/nosotros/" "/es/nosotros/|/about-us/" \
  "/contact/|/es/contacto/" "/es/contacto/|/contact/" \
  "/videos/|/es/videos-es/" "/es/videos-es/|/videos/" \
  "/terms-and-conditions/|/es/terminos-y-condiciones/" \
  "/es/terminos-y-condiciones/|/terms-and-conditions/" \
  "/blog/|/es/blog-es/" "/es/blog-es/|/blog/"; do
  src=${pair%%|*}; dst=${pair#*|}
  curl -s "$B$src" | grep -qE "href=\"[^\"]*${dst}\"" \
    && echo "ok $src -> $dst" || echo "FAIL $src -> $dst"
done
```

→ **10 líneas `ok`**, 0 `FAIL`. El `href` puede ser absoluto o relativo; se
acepta cualquier prefijo antes de la ruta destino.

- [ ] 10/10 parejas enlazadas.

### 3. Blog EN/ES lista 2 posts

```bash
for u in /blog/ /es/blog-es/; do printf '%s ' "$u"; curl -s "http://napt-next.localhost:8090$u" | grep -oE '<article[^>]*class="[^"]*napt-blog__card' | wc -l; done
```

→ `2` y `2`. El selector es la tarjeta del tema hijo (`.napt-blog__card`, la que
usa `/blog/`); un simple `grep -c '<article'` contaría también otros bloques.

**Estado verificado el 2026-12-11 (referencia, no AC):** `/blog/` = 2 tarjetas
(posts EN 88 y 89); `/es/blog-es/` = **0**. El par ES son **traducciones
Polylang** de 88/89, no posts independientes: este AC exige que las 2 tarjetas
ES sean las traducciones y que cada pareja se enlace de forma recíproca.

```bash
cd napt-next && docker compose exec -T -u www-data php-fpm wp --path=/var/www/html/web/wp eval 'foreach ([88,89] as $en) { $es = pll_get_post($en, "es"); echo $en." -> ".($es ? $es." ".get_permalink($es)." lang=".pll_get_post_language($es) : "sin traduccion")."\n"; }'
```

→ dos líneas `88 -> <ID> http://…/es/… lang=es` y `89 -> <ID> … lang=es`; el
`get_permalink()` de cada traducción debe aparecer como `href` de una tarjeta en
`/es/blog-es/` (mismos títulos que la pareja EN, traducidos).

- [ ] 2 tarjetas en `/blog/` y 2 en `/es/blog-es/`.
- [ ] Las 2 tarjetas ES son `pll_get_post(88,'es')` y `pll_get_post(89,'es')`, publicadas.
- [ ] Cada post ES enlaza su pareja EN y viceversa (enlace recíproco Polylang).

### 4. Contact EN/ES llega a Mailpit

```bash
curl -s http://localhost:8025/api/v1/messages | jq .total   # total antes
# enviar el formulario en /contact/ (EN) y en /es/contacto/ (ES)
curl -s http://localhost:8025/api/v1/messages | jq .total   # total después
```

→ `total` final = inicial **+2**, un mensaje por idioma, con los campos del
formulario (nombre, e-mail, mensaje) y el remitente esperado.

- [ ] Envío EN recibido en Mailpit.
- [ ] Envío ES recibido en Mailpit.
- [ ] `total` incrementado en 2 y sin `PHP notice`/`mail() failed` en `make logs`.

### 5. QA 1:1 y gate de consola

```bash
node scripts/visual-baseline.mjs http://napt-next.localhost:8090 docs/visual-baseline-b
jq '.summary' docs/visual-baseline-b/manifest.json
jq '[.entries[] | select(.page | test("^(about|contact|videos|terms|blog)-")) | select(.captured)] | length' docs/visual-baseline-b/manifest.json
```

- `manifest.json` de B con **`notCaptured = 0`** y **`failures = 0`**; las 10
  entradas `about/contact/videos/terms/blog` EN+ES × 4 breakpoints =
  **40 capturadas** (el script cubre 23 páginas; las 13 restantes son de
  T-011 y del Home).
- Medición por región y viewport contra `docs/visual-baseline/manifest.json`:
  **Δ ≤ ±2 CSS px** en geometría, tipografía y assets, fuera del carrusel
  `#personal-training` y de las desviaciones ya aprobadas (AJ-01/AJ-03/AJ-05).
- **0 desviaciones sin registro**: cada diferencia fuera de tolerancia tiene
  fila en `docs/12` §“Registro de desviaciones” con causa, estado y aprobación.
- **Gate de consola**: cero `pageerror`, cero errores JS y cero fallos de
  recursos; **única excepción** el `404` de `/favicon.ico` (AJ-07). Ningún otro
  `404` queda excluido.

- [ ] 40/40 capturadas en las 10 rutas de la ola, `failures = 0`.
- [ ] Δ ≤ ±2 px por región fuera de desviaciones aprobadas.
- [ ] Gate de consola con la única excepción `favicon.ico`.

### 6. Residuales AJ-11…AJ-64 cerrados o aprobados

- Cada fila de `docs/15` §“Detalles diferidos por página” (AJ-11…AJ-64) queda en
  estado **cerrado** (Δ dentro de su criterio, p. ej. Δh ≤ ±2 px) o
  **aceptado como desviación** con fila en `docs/12` y aprobación del usuario.
- [ ] 0 residuales en estado `⏳ diferido` sin decisión registrada.

### 7. Smoke test en verde

```bash
./scripts/smoke-test.sh http://napt-next.localhost:8090
```

→ `exit 0`.

- [ ] Smoke test `exit 0`.

## Evidencia

(pendiente)

Ruta según [`docs/qa/evidencia/README.md`](../docs/qa/evidencia/README.md):
`docs/qa/evidencia/T-010/<YYYY-MM-DD>-local-<slug>/` — se versionan `report.md`
y `manifest.json`; capturas, diffs y traces quedan fuera de Git.
