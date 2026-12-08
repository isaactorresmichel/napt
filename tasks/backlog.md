# Backlog

| ID | Tarea | Prioridad | Estado | Depende de |
|---|---|---|---|---|
| T-001 | Crear workspace y mover legacy a A | Alta | ✅ done | — |
| T-002 | Congelar A, ordenar dump y documentar | Alta | ✅ done | T-001 |
| T-003 | Scaffolding: README, AGENTS, docs, tasks | Alta | ✅ done | T-001 |
| T-004 | Entorno local A + importación del dump | Alta | 🚧 in_progress | T-002 |
| T-005 | Decisiones de plugins para B | Alta | ✅ done | cliente |
| T-006 | Scaffolding Bedrock + Docker de B | Alta | 🚧 in_progress | T-005 |
| T-007 | Instalación WP + Elementor Pro + plugins en B | Alta | ⏳ pending | T-006 |
| T-008 | Página piloto Elementor EN/ES | Alta | ⏳ pending | T-007 |
| T-009 | Baseline visual 1:1 de A | Alta | ✅ done (92/92) | T-004 |
| T-010 | Migración ola 2: corporativas | Media | ⏳ pending | T-008, T-009 |
| T-011 | Migración ola 3: tienda 33 productos | Media | ⏳ pending | T-007 |
| T-012 | Redirects y SEO | Media | ⏳ pending | T-010 |
| T-013 | Staging y despliegue | Baja | ⏳ pending | T-012 |
| T-014 | Docker sin bind mounts (A/B) | Alta | ✅ done | T-005 |
| T-015 | Descargar y verificar plugins premium/free | Alta | ✅ done | T-005 |
| T-016 | Actualizar documentación con decisiones finales | Alta | ✅ done | T-005 |
| T-017 | Extraer `composer.lock` de B y versionarlo | Media | ⏳ pending | T-006 |

## Siguiente

1. **T-004**: build de A, importar dump y capturar baseline.
2. **T-006/T-007**: build de B e instalación.
3. **T-008/T-009**: Home piloto y comparación 1:1.
