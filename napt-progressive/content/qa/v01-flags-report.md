# V-01 — Banderas del selector de idioma

**Fecha:** 2026-12-14 · **Alcance:** opciones de Polylang (EN/ES) · **Sin tocar tema, compose, HTML, A/B ni BD de páginas/productos.**

## Valores de A (solo lectura)

| Idioma | `flag_code` | `flag_url` en A |
|---|---|---|
| `en` (English, en_CA) | `ca` (Canadá) | `http://napt-legacy.localhost:8080/content/plugins/polylang/flags/ca.png` |
| `es` (Español) | `mx` (México) | `http://napt-legacy.localhost:8080/content/plugins/polylang/flags/mx.png` |

A guarda `flag_code` en la descripción serializada del término `language`; `flag_url` es una URL calculada del plugin legacy (no portable). No se copió esa URL.

## Aplicado en C

```bash
wp pll language update en --flag=ca
wp pll language update es --flag=mx
```

| Idioma | `flag_code` | `flag_url` en C | Estado |
|---|---|---|---|
| `en` | `ca` | `…/app/plugins/polylang-pro/vendor/wpsyntex/flags/ca.svg` | `200 image/svg+xml` |
| `es` | `mx` | `…/app/plugins/polylang-pro/vendor/wpsyntex/flags/mx.svg` | `200 image/svg+xml` |

Polylang 3.9.2 renderiza las banderas como SVG inline (`data:image/svg+xml,…`); A las renderizaba como PNG base64. El resultado visual es la misma bandera.

## Verificación front

`pll_the_languages` imprime ahora dos banderas en el header, en EN y ES:

```html
<li class="… lang-item-en …"><a lang="en-US" …><span class="pll-switcher-flag" …><img src="data:image/svg+xml,…"></span></a></li>
<li class="… lang-item-es …"><a lang="es-ES" …><span class="pll-switcher-flag" …><img src="data:image/svg+xml,…"></span></a></li>
```

| Ancho | Selector visible | Banderas visibles | Caja del selector | Bandera |
|---:|---|---|---|---|
| 1440 | sí | 2/2 | 46×12 px | 18×12 px |
| 1024 | sí | 2/2 | 46×12 px | 18×12 px |
| 768 | sí | 2/2 | 23×24 px (apiladas) | 18×12 px |
| 390 | sí | 2/2 | 23×24 px (apiladas) | 18×12 px |

Capturas: `content/qa/v01-flags/header-{en,es}-{1440,1024,768,390}.png` y `flags-check.json`. Comparación con A: `switcher-a-en-{1440,390}.png` vs `switcher-c-en-{1440,390}.png`.

## Paridad con A

- **Móvil (390):** misma disposición que A (dos banderas apiladas); caja 23×24 vs 26×22 de A.
- **Escritorio (1440):** A 2×16×11 px (selector 52 px), C 2×18×12 px (selector 46 px); `y` 49 vs 49.5. Desviación menor (≤2 px por bandera, ancho total −6 px) por el default de Polylang 3.9; corregirla exigiría CSS/tema (fuera de alcance). Queda documentada para D-01.

## Veredicto

**V-01 cerrado visualmente:** las banderas EN (Canadá) y ES (México) se muestran en el header a 1440/1024/768/390, sin fallback de códigos. Única observación: tamaño de bandera 18×12 frente a 16×11 de A (desviación menor, D-01).

## Pendientes / notas

- **D-01:** tamaño/gap exacto de bandera si se exige 1:1 estricto (requiere CSS del tema).
- La bandera ES es `mx` (México) porque es la de A; el locale de C es `es_ES` (España). Si el cliente prefiere bandera de España, es una decisión de contenido/config, no aplicada.
- Cambio solo en términos `language` de Polylang; no se tocaron páginas, productos, tema, compose ni A/B. Sin rebuild ni commit.
