# T-009 — Baseline visual 1:1 de A

- **Estado:** ⏳ pending
- **Prioridad:** alta
- **Depende de:** T-004
- **Documentos:** [`docs/12-paridad-visual-1a1.md`](../docs/12-paridad-visual-1a1.md)

## Contexto

Antes de construir B hay que capturar el estado visual del legacy para comparar 1:1.

## Pasos

1. Con A corriendo e importado, capturar screenshots de:
   - Home EN/ES, About, Services, Videos, Contact, Terms, Blog.
   - Shop, producto, carrito, checkout, mi cuenta.
2. Breakpoints: 1440, 1024, 768, 390.
3. Guardar en `docs/visual-baseline/` (o almacenamiento externo si pesa).
4. Documentar navegador, sistema y fecha.
5. Preparar script de comparación con Playwright/pixelmatch.

## Criterios de aceptación

- [ ] Capturas de todas las páginas EN/ES.
- [ ] 4 breakpoints por página.
- [ ] Navegador/entorno documentado.
- [ ] Script de comparación listo.
- [ ] Baseline accesible para el equipo.

## Evidencia

(pendiente)
