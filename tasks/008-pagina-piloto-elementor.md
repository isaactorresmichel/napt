# T-008 — Página piloto Elementor EN/ES

- **Estado:** ⏸ pending
- **Prioridad:** alta
- **Depende de:** T-007 (instalación de B)
- **Documentos:** [`docs/06-plan-migracion-elementor.md`](../docs/06-plan-migracion-elementor.md)

## Contexto

Antes de migrar todo el sitio, reconstruir la Home EN/ES como piloto para validar diseño, componentes y flujo de trabajo.

## Pasos

1. Extraer el copy de la Home EN (ID 15) y ES (ID 453) del legacy.
2. Inventariar imágenes y CTAs.
3. Definir el kit de diseño en Elementor (colores, tipografías, botones).
4. Construir la Home EN con contenedores y widgets nativos.
5. Duplicar/adaptar para ES y enlazar con Polylang.
6. Configurar header/footer en el tema hijo.
7. Reconstruir el carrusel de la home **ES** con **los dos slides** de A
   (“Entrenamiento personal” y “Coaching de running”); un hero estático de un
   solo slide **no cumple** el 1:1.
   - **Mecanismo de orden:** `menu_order ASC` sobre el CPT/elemento que alimente
     el carrusel, de modo que “Entrenamiento personal” quede antes que
     “Coaching de running”.
   - **Desempate:** si el orden primario puede empatar, añadir un criterio
     secundario **estable** (p. ej. `ID ASC` o `title ASC`) para que el
     resultado sea determinista.
   - Si el CPT no expone `menu_order`, **habilitar el control** (support
     `page-attributes`) o usar un **mapeo explícito de IDs** en el template.
     **No** usar fecha (`date`) ni orden aleatorio (`rand`).
   - El orden ES **no se extrapola a EN** sin evidencia: la home EN se replica
     contra su propia referencia de A.
   - Verificación por título/índice en 1440, 1024, 768 y 390 según
     [`docs/12-paridad-visual-1a1.md`](../docs/12-paridad-visual-1a1.md#verificación-del-carrusel-es).
8. Revisar responsive, performance y accesibilidad.
9. Presentar a la clienta y registrar ajustes.

## Criterios de aceptación

- [ ] Home EN y ES publicadas en local.
- [ ] Copy aprobado.
- [ ] Imágenes optimizadas con alt.
- [ ] Header/footer funcionando.
- [ ] Carrusel ES con los dos slides y orden estable “Entrenamiento personal” →
      “Coaching de running” verificado en los 4 breakpoints.
- [ ] Switcher EN/ES.
- [ ] Sin errores de PHP/JS.
- [ ] Feedback de la clienta documentado.

## Evidencia

(pendiente)
