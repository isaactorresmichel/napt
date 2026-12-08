# T-017 — Extraer y versionar composer.lock de B

- **Estado:** ⏳ pending
- **Prioridad:** media
- **Depende de:** T-006
- **Documentos:** [`docs/08-entorno-b-next.md`](../docs/08-entorno-b-next.md)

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

- [ ] `composer.lock` existe en el repo.
- [ ] Build reproducible con el lock.
- [ ] Versiones documentadas.
- [ ] README actualizado.
