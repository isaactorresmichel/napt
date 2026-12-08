# AGENTS.md — Reglas del workspace NAPT

Este archivo define cómo deben trabajar los agentes de IA y los desarrolladores dentro de `napt-workspace`.

## Contexto

- **Sitio:** nutritionandpersonaltraining.com
- **Objetivo:** migrar un WordPress heredado (2019) a una instancia moderna con Bedrock + Elementor Free, manteniendo contenido EN/ES y, si se confirma, WooCommerce.
- **Workspace:** `napt-workspace/`
  - `napt-legacy/` (**A**): respaldo heredado congelado. **Solo lectura.**
  - `napt-next/` (**B**): nuevo sitio. **Fuente de verdad.**
  - `docs/`: documentación de auditoría, arquitectura, migración y runbooks.
  - `tasks/`: backlog con criterios de aceptación.
  - `scripts/`: utilidades de BD y smoke tests.

## Reglas no negociables

1. **A es inmutable.** No actualizar plugins, no editar contenido, no cambiar configuración, no importar datos nuevos. Solo se consulta para referencia y exportación.
2. **B es donde se construye.** Todo cambio de código, tema, plugins y contenido va en B.
3. **Nunca commitear:**
   - Dumps `.sql` o `.sql.gz`.
   - Archivos `.env`, `wp-salts.php`, credenciales, tokens o API keys.
   - Datos personales de clientes (emails, direcciones, pedidos).
   - Copias de `public/dev/password_reset.php`, `info.php` o cualquier `phpinfo()`.
4. **Nunca ejecutar** `git push`, deploy, migración de producción ni cambios en DNS sin autorización explícita.
5. **Nunca** copiar el dump legacy a B, staging o producción sin sanitizar y rotar credenciales.
6. **No reactivar** en B: WPBakery, LayerSlider, MasterSlider, Ninja Forms, WP ERP, Sucuri legacy, los dos plugins duplicados de limit-login.
7. **Secretos:** se leen desde `.env` o gestor de contraseñas. En docs se escribe `***REDACTADO***` y se indica dónde está el valor real.

## Flujo de trabajo

1. Leer `README.md`, `docs/` y la tarea correspondiente en `tasks/` antes de tocar código.
2. Verificar el estado de git y no mezclar cambios de A y B.
3. Implementar en B (o en scripts/docs) con cambios pequeños y verificables.
4. Ejecutar el smoke test correspondiente.
5. Actualizar la tarea y, si aplica, el ADR o la documentación.
6. Dejar evidencia en el mensaje de commit: qué se cambió, cómo se probó y qué queda pendiente.

## Convenciones

- **Commits:** `tipo(scope): descripción` — `feat`, `fix`, `docs`, `chore`, `refactor`, `test`.
- **Ramas:** `main` estable, `develop` integración, `feat/*`, `fix/*`.
- **Idioma:** documentación y comunicación en español; código, slugs y nombres técnicos en inglés.
- **PHP:** PSR-12 + WordPress Coding Standards para código WP.
- **Composer:** versiones fijadas en `composer.lock`; no actualizar dependencias sin tarea y prueba.
- **Docker:** imágenes con versión fija (no `latest`), healthchecks y volúmenes nombrados para BD.

## Comandos canónicos (se completan al crear cada entorno)

### A — legacy

```bash
cd napt-legacy
docker compose -f .docker/docker-compose-services.yml up -d
docker compose -f .docker/docker-compose-services.yml down
```

### B — next (pendiente)

```bash
cd napt-next
docker compose up -d
docker compose exec wp-cli wp plugin list
```

### Scripts del workspace

```bash
./scripts/db-import.sh legacy db/dumps/wordpress.napt-2026-12-08.sql
./scripts/db-export.sh legacy
./scripts/smoke-test.sh http://napt-legacy.localhost:8080
```

## Definición de “done”

Una tarea está terminada cuando:

- El cambio está implementado y versionado.
- El smoke test o la verificación indicada pasa.
- La documentación/tarea se actualizó.
- No se introdujeron secretos, dumps ni PII.
- Se documentaron riesgos o pendientes conocidos.

## Seguridad

- Producción legacy tiene un backdoor (`/dev/password_reset.php`) y `phpinfo()` expuestos. A solo debe correr en localhost.
- Antes de staging/producción:
  1. Rotar credenciales de PayPal.
  2. Regenerar salts.
  3. Sanitizar la BD.
  4. Eliminar scripts heredados.
  5. Configurar HTTPS, backups y monitoreo.
- Ver `docs/04-seguridad-hallazgos.md` y `docs/anexos/secretos-y-rotacion.md`.

## Contacto / responsables

- **Cliente:** Carla Rodríguez Dimitrescu — nutritionandpersonaltraining.com
- **Desarrollo original:** Isaac Torres Michel — crayon.com.mx
