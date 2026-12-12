# Evidencia QA — política de almacenamiento

Reglas para guardar, versionar y descartar la evidencia de QA (visual 1:1,
funcional, consola, red). Aplica a todas las tareas de `tasks/` y a los informes
de `docs/qa/`.

## Ruta

```text
docs/qa/evidencia/<TASK-ID>/<YYYY-MM-DD>-<entorno>-<slug>/
```

- `<TASK-ID>`: `T-010`, `T-011`, `T-012`… (sin prefijo `tasks/`).
- `<YYYY-MM-DD>`: fecha de la ejecución (no la del commit).
- `<entorno>`: `local`, `staging` o `prod`.
- `<slug>`: breve y en kebab-case (`about-1a1`, `redirects`, `checkout-sandbox`).

Ejemplo: `docs/qa/evidencia/T-010/2026-12-12-local-about-1a1/`.

## Qué se versiona

Solo dos archivos por ejecución:

| Archivo | Contenido |
|---|---|
| `report.md` | Informe legible: alcance, comandos, resultados, desviaciones y veredicto. |
| `manifest.json` | Datos estructurados de la ejecución (entradas, status, summary, mediciones). |

Ambos **sin PII**: no incluir nombres, e-mails, teléfonos, direcciones ni
cualquier dato de clientes o pedidos reales. Los valores de contacto de los
formularios de prueba se anonimizan (`qa@example.test`) o se referencian por
campo, no por contenido.

## Qué NO se versiona

`.gitignore` excluye `docs/qa/evidencia/**` y solo re-incluye el `README.md` de
esta carpeta y los dos archivos anteriores. Quedan **fuera de Git**:

- Capturas (`*.png`, `*.jpg`, `*.webp`) y diffs (`*.diff.png`).
- `traces`, `*.har`, vídeos (`*.webm`, `*.mp4`), perfiles de Playwright.
- CSV/JSON intermedios, logs y cualquier artefacto generado.

Motivo: peso, datos visibles en pantalla (PII) y ruido en el historial. Se
conservan en almacenamiento accesible y controlado mientras la tarea esté
abierta; para auditorías se referencian por ruta y hash en `report.md`.

## `/tmp` es scratch

`/tmp` (y cualquier temporal equivalente) es **solo scratch**: válido durante la
ejecución y con **límite de 24 h**. Nada que deba sobrevivir a la tarea se deja
ahí: si se conserva, se copia a `docs/qa/evidencia/…` (solo `report.md` y
`manifest.json`) o al almacenamiento de artefactos.

## Cierre de tarea

1. `report.md` y `manifest.json` en la ruta de la tarea, con fecha y entorno.
2. Desviaciones fuera de tolerancia registradas en `docs/12` (visual) o en el
   task file (funcional), con causa y aprobación.
3. `git status --short` sin artefactos: si aparece un `.png`, `.har` o un
   `report.md` en una ruta fuera de la convención, corregir la ruta o el
   `.gitignore`.
4. Verificar la exclusión antes del commit:

```bash
git check-ignore -v docs/qa/evidencia/T-010/2026-12-12-local-about-1a1/report.md   # sin salida = se versiona
git check-ignore -v docs/qa/evidencia/T-010/2026-12-12-local-about-1a1/diff.png    # con salida = ignorado
```
