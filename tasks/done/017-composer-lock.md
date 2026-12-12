# T-017 — Extraer y versionar composer.lock de B

- **Estado:** ✅ done (2026-12-11)
- **Prioridad:** media
- **Depende de:** T-006
- **Documentos:** [`docs/08-entorno-b-next.md`](../../docs/08-entorno-b-next.md)

## Contexto

Bedrock master no incluye `composer.lock`. El Dockerfile resuelve dependencias en el primer build. Para builds reproducibles hay que extraer el lock generado y versionarlo.

## Pasos

1. Después del primer build:
   ```bash
   docker compose exec php-fpm cat /var/www/html/composer.lock > composer.lock
   ```
2. Revisar que las versiones sean las esperadas.
3. `git add composer.lock && git commit`.
4. Rebuild para verificar que usa el lock.
5. Documentar en README.

## Criterios de aceptación

- [x] `composer.lock` existe en el repo.
- [x] Build reproducible con el lock.
- [x] Versiones documentadas.
- [x] README actualizado.

## Evidencia

- `napt-next/composer.lock` versionado en el repo de B (189 KB), commit
  `b965c05 chore(deps): pin composer lockfile`.
- `git -C napt-next ls-files composer.lock` → `composer.lock` (archivo seguido
  por git; el repo de B es independiente y está ignorado desde el workspace).
