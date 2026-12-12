# T-018 — Scripts y skills de arranque de entornos

- **Estado:** ✅ done
- **Prioridad:** media
- **Depende de:** T-004, T-014
- **Documentos:** [`scripts/README.md`](../../scripts/README.md), [`docs/07-entorno-a-legacy.md`](../../docs/07-entorno-a-legacy.md), [`docs/08-entorno-b-next.md`](../../docs/08-entorno-b-next.md)

## Contexto

Levantar A y B exigía recordar el compose, la ruta del proyecto, los flags y el
tiempo de espera, y repetir a mano la verificación HTTP. Se añadieron dos
scripts que encapsulan build + up + espera + comprobación de URL, y dos skills de
OpenCode para que un agente ejecute el mismo flujo sin improvisar comandos.

## Alcance

- `scripts/env-a-up.sh`: build + up de A con el compose local, espera ≤120 s y
  reporta la URL con su código HTTP. `--no-build`, `--rebuild`, `--down`
  (conserva la BD), `--url`/`--print`, `--help`. Variables opcionales
  `NAPT_LEGACY_DIR`, `NAPT_LEGACY_COMPOSE`, `NAPT_LEGACY_URL`, `WAIT_TIMEOUT`.
  No edita código, compose ni el snapshot de A y no borra el volumen.
- `scripts/env-b-up.sh`: equivalente para B (`make build` + `make up`), espera
  ≤120 s y reporta HTTP; exige `.env` presente sin leer ni imprimir su contenido.
- `scripts/README.md`: filas de ambos scripts y requisitos.
- Skills `.opencode/skills/napt-env-a/SKILL.md` y
  `.opencode/skills/napt-env-b/SKILL.md`: cuándo usarlos, comandos y
  verificación.
- Referencias cruzadas en `README.md`, `docs/07` y `docs/08`.

## Criterios de aceptación

- [x] `env-a-up.sh` arranca A y devuelve la URL con código HTTP.
- [x] `env-b-up.sh` arranca B y devuelve la URL con código HTTP.
- [x] `--down` detiene el stack sin borrar la BD.
- [x] Los scripts no escriben en A ni leen `.env`.
- [x] Flags y variables documentados en `scripts/README.md`.
- [x] Skills `napt-env-a` y `napt-env-b` disponibles y descritas en el README.
- [x] Sin bind mounts: el arranque sigue haciendo build de imágenes.

## Evidencia

- Commit `ac5d995` — `feat(scripts): comandos de arranque para entornos A y B`
  (`scripts/env-a-up.sh`, `scripts/env-b-up.sh`, `scripts/README.md`, `README.md`,
  `docs/07`, `docs/08`).
- Commit `9d5d0bb` — `feat(skills): skills napt-env-a y napt-env-b`
  (`.opencode/skills/napt-env-a/SKILL.md`,
  `.opencode/skills/napt-env-b/SKILL.md`).
