# Backlog

| ID | Tarea | Prioridad | Estado | Depende de |
|---|---|---|---|---|
| T-001 | Crear workspace y mover legacy a A | Alta | ✅ done | — |
| T-002 | Congelar A, ordenar dump y documentar | Alta | ✅ done | T-001 |
| T-003 | Scaffolding: README, AGENTS, docs, tasks | Alta | ✅ done | T-001 |
| T-004 | Entorno local A + importación del dump | Alta | ⏳ pending | T-002 |
| T-005 | Decisiones de plugins para B | Alta | ⏸ blocked | cliente |
| T-006 | Scaffolding Bedrock + Docker de B | Alta | ⏸ blocked | T-005 |
| T-007 | Instalar WP, Elementor Free, tema, Polylang, forms en B | Alta | ⏸ blocked | T-006 |
| T-008 | Página piloto Elementor EN/ES | Alta | ⏸ pending | T-007 |
| T-009 | Inventario de contenido y extracción de copy | Media | ⏳ pending | T-004 |
| T-010 | Migración ola 2: páginas corporativas | Media | ⏸ pending | T-008, T-009 |
| T-011 | Migración ola 3: tienda (si aplica) | Media | ⏸ blocked | T-005 |
| T-012 | Redirects y SEO | Media | ⏸ pending | T-010 |
| T-013 | Staging y despliegue | Baja | ⏸ pending | T-012 |

## Siguiente

1. **T-004**: levantar A y validar la restauración.
2. **T-005**: cerrar matriz de plugins (WooCommerce, forms, Polylang, tema hijo).
3. **T-006/T-007**: crear B.
