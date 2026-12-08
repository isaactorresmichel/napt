# T-007 — Instalación de WordPress + Elementor en B

- **Estado:** ⏸ blocked
- **Prioridad:** alta
- **Depende de:** T-006
- **Documentos:** [`docs/08-entorno-b-next.md`](../docs/08-entorno-b-next.md)

## Contexto

Con el scaffolding de B listo, instalar WordPress, el tema y los plugins acordados, sin contenido real.

## Pasos

1. Levantar los contenedores y esperar healthchecks.
2. `wp core install` con URL local, admin de desarrollo y email de prueba.
3. Activar tema Hello Elementor y el tema hijo.
4. Instalar y activar:
   - Elementor Free
   - Polylang + Connect Polylang for Elementor
   - Fluent Forms
   - WP Mail SMTP
   - WooCommerce (solo si se aprobó)
5. Configurar permalinks `/%postname%/`, zona horaria e idioma.
6. Configurar Polylang (EN default oculto, ES en `/es/`).
7. Configurar Elementor (kit, contenedores, desactivar defaults).
8. Crear páginas esqueleto EN/ES.
9. Configurar Mailpit/SMTP y probar un formulario.
10. Ejecutar smoke test.

## Criterios de aceptación

- [ ] WordPress instalado y admin accesible.
- [ ] Elementor operativo.
- [ ] Polylang EN/ES operativo.
- [ ] Formulario de prueba envía correo.
- [ ] Páginas esqueleto creadas.
- [ ] Sin errores fatales.
- [ ] `wp plugin list` y `wp theme list` revisados.

## Evidencia

(pendiente)
