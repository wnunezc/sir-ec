# Plan de procedimiento operativo SIR-EC

## Objetivo

Agregar una capa posterior a la validación de una estructura para coordinar trabajo en sitio, trazabilidad, extracción de personas y consulta rápida mediante ficha visible con código QR.

## Punto 1: Frente operativo por estructura validada

- Abrir un frente operativo solo desde registros con estado `validado_campo` o `validado_oficial`.
- Asignar un código corto por evento y estructura.
- Guardar prioridad, estado, marcaje visible, notas y vínculo a la estructura original.
- Evitar duplicados: una estructura solo puede tener un frente operativo activo en la tabla de frentes.

## Punto 2: Check-in y check-out

- Registrar el grupo operativo que ingresa a trabajar en la estructura.
- Mantener responsable del grupo como encargado del check-in y check-out.
- Permitir respaldo manual de persona/equipo solo cuando el grupo aún no existe.
- Guardar función, hora de entrada, hora de salida y notas.
- Mantener lista de check-ins activos para asociar trabajos y extracciones.
- Al primer check-in, mover el frente a `en_progreso`.

## Punto 3: Trabajos realizados

- Registrar trabajos por tipo: evaluación, búsqueda, rescate, médico, apuntalamiento, logística u otro.
- Guardar estado del trabajo: planificado, en progreso, completado o bloqueado.
- Asociar el trabajo a un check-in cuando aplique.
- Mantener descripción y resultado para continuidad operacional.

## Punto 4: Extracciones

- Registrar extracción de persona con vida, persona sin vida o ausencia de extracción.
- Asociar extracción a un check-in cuando aplique.
- Guardar referencia de persona, condición, destino, hora y notas.
- Mantener historial visible en el frente operativo.

## Punto 5: Ficha QR de trazabilidad

- Generar una ficha imprimible con código del frente, ubicación, prioridad, estado, referencia y QR.
- El QR debe apuntar al dashboard operativo de la estructura.
- El dashboard debe mostrar grupos activos dentro de la estructura, historial de check-in/check-out, trabajos y extracciones.
- Si no hay conectividad para generar QR remoto, mostrar una ficha legible con código y URL.
- La ficha debe ser imprimible y usable como referencia visible en campo.

## Validación esperada

- El módulo sigue dentro de `Repository/App/Surface/EmergencyMapping`.
- No se crean roles nuevos; se usan perfiles operativos y permisos existentes del módulo.
- Las mutaciones usan POST, CSRF y throttle.
- Las vistas no usan handlers inline.
- Los assets JS/CSS viven en `front/` y se sincronizan a `public/assets/*/work/emergencymapping/`.
