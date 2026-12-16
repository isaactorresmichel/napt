# Verificación local — cambios cliente 2026-12 (F-01..F-13)

**Fecha:** 2026-12-16 · **Entorno:** local C (`http://napt-progressive.localhost:8100`) · **Rama:** `develop`

## Mecanismo aplicado

- Script idempotente: `napt-progressive/scripts/apply-client-changes-2026-12.php`
  (ejecutado vía `wp eval-file` dentro del contenedor `php-fpm`; reejecutado dos veces sin duplicados).
- Tema hijo: `functions.php` (aviso USD D-04/D-09 + texto Enquire F-07/D-06) y `style.css` (versión 0.2.0).
- Se levantó con `./scripts/env-progressive.sh up --build` (sin bind mounts).

## Resultados

| Comprobación | Resultado |
|---|---|
| `./scripts/env-progressive.sh smoke` | exit 0 (HTTP 200 home EN/ES, admin, API, feed) |
| `python3 scripts/verify-client-changes-2026-12.py` | 102/102 OK, 0 fail (salida en `verify-local.txt`) |
| Playwright (7 vistas, 1440) | 7/7 HTTP 200, header/footer presentes, 0 errores JS/consola, aviso USD visible solo en vistas con precio |
| Productos publicados | 48 (EN 25 / ES 23); 0 coincidencias de servicios retirados; `wp_wc_orders=0` |
| Categorías | 5 EN / 5 ES; nueva `multisport-coaching` ↔ `coaching-de-multisport` |
| Traducciones nuevas | 9 parejas EN↔ES; EN-only: running + strength, multisport + strength, metabolic consultation; ES-only: consulta metabólica, consulta exprés |
| Aviso USD | visible en categorías/fichas con precio; ausente en Home, Services/Servicios, Other services, productos sin precio y Metabolic consultation (Enquire) |
| F-04/F-10 personal | precios EN/ES actualizados; bajas 6/8 semanas; altas fuerza/natación (EN $50/$420, ES $55/$450) |
| F-05/F-11 running | 1-race retirados; base mensual renombrada/precio; variantes nutrición/fuerza EN/bundle/análisis; descripciones finales sin última frase |
| F-06/F-12 multisport | categoría y servicios creados con textos/precios del documento (D-14 `and design`, D-13 literal) |
| F-07/F-13 nutrición | EN Metabolic consultation sin precio con «Enquire for more information and price»; ES metabólica $50 y exprés $40 con descripciones |
| F-01/F-02/F-08/F-09 | textos Home/About EN/ES, D-14 y D-15 aplicados; P-159 en Home ES sin enlace |

## Notas de alcance

- **Multisport (F-06/F-12):** no existía en el catálogo de C (ni en A); se creó la categoría y los productos EN/ES descritos por el documento/plan (EN 4, ES 3; variante de fuerza solo EN por D-02).
- **Running (F-05/F-11):** se retiraron ambos servicios «1 race program» EN/ES; la base mensual existente se renombró a `Monthly fee running coaching` / `Programa mensual` y se añadieron las variantes y el análisis.
- **P-153 Home ES** (`Sesiones de natación personalizadas`, sin resaltado) no se añadió a la lista por D-10; solo se añadió P-159 (resaltado) sin enlace por D-15.
- **Título ES fuerza (D-11):** `Entrenamiento mensual de fuerza` (literal P-199), emparejado como traducción del servicio online EN.
- **Descripciones nuevas:** los servicios nuevos de fuerza/natación no traen descripción en el documento; se crearon sin descripción para no inventar textos. Las descripciones de listas «Includes/Incluye» y análisis usan el texto literal del documento.
