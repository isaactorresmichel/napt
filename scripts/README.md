# Scripts

Utilidades del workspace. No modifican el legacy salvo la importación/sanitización de una copia local.

| Script | Uso | Notas |
|---|---|---|
| `db-import.sh` | `./scripts/db-import.sh legacy <dump.sql>` | Pide confirmación; verifica tablas |
| `db-export.sh` | `./scripts/db-export.sh legacy` | Genera dump con fecha y SHA-256 |
| `db-sanitize.sh` | `./scripts/db-sanitize.sh legacy https://staging...` | Reemplaza dominio y limpia datos básicos |
| `smoke-test.sh` | `./scripts/smoke-test.sh http://napt-legacy.localhost:8080` | Verifica home, ES, REST, feed y login |

## Requisitos

- Docker Desktop corriendo.
- `curl`, `shasum` (macOS).
- Los entornos A/B creados según los runbooks.

## Seguridad

- Los scripts que exportan o importan pueden manejar PII. No subir los dumps a git.
- `db-sanitize.sh` no garantiza anonimato total; revisar manualmente antes de compartir.
- No ejecutar `db-sanitize.sh` sobre la base original de A sin haber hecho un backup.

Hacer ejecutables:

```bash
chmod +x scripts/*.sh
```
