---
name: napt-plan-c
description: Edita o valida el seguimiento del Plan C en docs/19-plan-c.html, cuyo estado vive en el JSON embebido #napt-plan-data. Se usa cuando hay que actualizar etapas, tareas, deferred, changelog o metadatos del Plan C sin romper el HTML.
---

# Plan C — seguimiento en docs/19-plan-c.html

`docs/19-plan-c.html` es un documento autónomo: el HTML solo renderiza y **todos
los datos están en el JSON embebido** `<script type="application/json"
id="napt-plan-data">`. Editar el HTML renderizado no sirve: se regenera desde
el JSON.

## Cuándo usarla

- Cambiar estado, evidencia, owners, deferred, changelog o metadatos del Plan C.
- Corregir contadores o textos que dependen de los datos.
- Validar que el JSON sigue siendo válido antes de dar el cambio por cerrado.

## Regla de oro

1. Edita **solo** el bloque `<script type="application/json" id="napt-plan-data">`.
2. No edites las tablas/cards renderizadas ni el JavaScript como fuente de datos.
3. Respeta el estilo del archivo: indentación de 1 espacio, `/` escapado como
   `\/` dentro de strings y comillas dobles escapadas (`\"`). Los títulos y
   evidencias llevan HTML y comillas: escápalos.
4. Los contadores de etapa y los totales se calculan en JS desde `status`; no
   dupliques números a mano salvo los placeholders estáticos del encabezado.

## Validación obligatoria

Extrae y parsea el JSON embebido:

```bash
node -e "const h=require('fs').readFileSync('docs/19-plan-c.html','utf8');JSON.parse(h.match(/id=\"napt-plan-data\">([\s\S]*?)<\/script>/)[1]);console.log('JSON OK')"
```

Comprobaciones útiles:

```bash
# Que no queden frases obsoletas
grep -c 'persistidos en la imagen' docs/19-plan-c.html   # esperado 0

# Estado de una tarea concreta
grep -n '"id": "C-07-09"' -A6 docs/19-plan-c.html
```

Si el `JSON.parse` falla, revisa comas finales, comillas sin escapar y
`</script>` sin escapar (`<\/script>`).

## Límites

- No cambiar el alcance ni el diseño del Plan C; solo reflejar datos aprobados.
- No tocar `napt-legacy/` (A) ni ejecutar deploy/push/DNS.
- Si el cambio exige una decisión de arquitectura, alcance o seguridad,
  detenerse y pedir confirmación.
