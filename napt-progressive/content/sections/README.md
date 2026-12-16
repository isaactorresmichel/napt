# Secciones extraídas de A — plantillas C-05

Contenido público de `napt-legacy` (A) seccionado para cerrar Home, About, Contact,
Services, Terms, Blog y Videos. Fuente: render local de A
(`http://napt-legacy.localhost:8080`) contrastado con `content/pages/*.html` y las
plantillas del tema `napt`.

## Estructura

```text
content/sections/<page>/
  sections.json          # metadatos de página + secciones ordenadas
  NN-<id>.html           # HTML exacto de la sección (mismo contenido que "html")
```

Cada sección de `sections.json` incluye:

| Campo | Descripción |
|---|---|
| `page` | Nombre de la página (`home`, `about`, …) |
| `order` | Orden 1..n dentro de la página |
| `id` | Identificador estable de la sección |
| `selector` | Selector CSS usado para localizarla en A |
| `html` | Fragmento HTML exacto del render de A (sin header/footer globales) |
| `html_file` | Archivo con el mismo HTML |
| `text` | Texto visible normalizado (entidades resueltas, sin scripts) |
| `images` | URLs de imágenes del HTML y de fondos definidos en SCSS |
| `notes` | Plantilla/partial de origen, datos dinámicos y particularidades |

## Criterios

- No se incluyen header ni footer globales, ni envíos/entradas de formularios.
- Las URLs absolutas de A se conservan sin normalizar (`base_url` en `source`).
- Los fondos definidos en SCSS se documentan en `notes`/`images`; no se altera el HTML.
- El HTML malformado de A (por ejemplo `<p>` sin cerrar en Home) se conserva tal cual.

## Cobertura

| Página | Secciones |
|---|---:|
| home | 8 |
| about | 5 |
| contact | 4 |
| services | 3 |
| terms | 1 |
| blog | 2 |
| videos | 3 |
| **Total** | **26** |

## Faltantes / dependencias

- **Terms**: A no tiene cuerpo legal (página 132 vacía; solo H1). Diferido a D-05.
- **Services**: el render depende de WooCommerce (`woocommerce_shop_page_id=30`,
  subcategorías); C-05-04 sigue bloqueada por C-07.
- **Contact**: el formulario es Ninja Forms id=1 (C-08-05); no se incluyen envíos.
  A no tiene mapa embebido ni API key: el bloque visual es `.contact-parallax`.
- **Videos**: solo página 1; el partial `footer-video.php` no se renderiza en A.
- **Home**: el hero usa LayerSlider (C-08-06).
- Las páginas ES (453, 460, 466, 468, 470, 473, 475) no forman parte de esta extracción.
