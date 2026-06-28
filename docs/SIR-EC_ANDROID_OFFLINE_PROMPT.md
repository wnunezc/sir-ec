# Prompt Maestro: SIR-EC Android Offline para Desastres, Equipos y Recurso Humano

## Objetivo

Construir una version Android offline-first de SIR-EC para operaciones de emergencia en estructuras afectadas, basada en la implementacion web actual sobre Catalyst y ampliada para cubrir administracion de equipos, recurso humano, frentes de trabajo, trazabilidad QR, mando operativo y coordinacion de respuesta segun practicas INSARAG y Sistema de Comando de Incidentes.

El resultado esperado es una aplicacion Android que pueda operar sin internet durante un desastre, capturar informacion en campo, coordinar equipos, registrar actividad por estructura y sincronizar con un backend SIR-EC cuando exista conectividad.

## Referencias Operativas a Usar

Usar como marco de diseno, no copiar textualmente:

- INSARAG Guidelines 2020.
- INSARAG Operational Field Guide.
- INSARAG Coordination Management System.
- Conceptos de LEMA, OSOCC, UCC, SCC, RDC, BoO, sectorizacion, worksite triage, worksite marking, team fact sheet, asignaciones USAR y reportes operativos.
- Sistema de Comando de Incidentes / ICS: mando, operaciones, planificacion, logistica, finanzas/administracion, seguridad, enlace e informacion publica.

Fuentes de referencia para validacion:

- https://www.insarag.org/methodology/insarag-guidelines/
- https://www.insarag.org/methodology/insarag-coordination-management-system/
- https://vosocc.unocha.org/

## Contexto Tecnico Existente

La version web actual corre sobre Catalyst PHP 8.4:

- MVC modular.
- Rutas en `Repository/App/Surface/EmergencyMapping/routes.php`.
- Modulo en `Repository/App/Surface/EmergencyMapping/module.php`.
- Vistas en `Repository/App/Surface/EmergencyMapping/Views/pages`.
- Assets propios en `Repository/App/Surface/EmergencyMapping/front`.
- Migraciones en `boot-core/database/migrations`.
- Seguridad con autenticacion, CSRF, throttling, CSP y permisos por modulo.

## Caracteristicas Ya Implementadas en SIR-EC Web

### Navegacion

- SIR-EC.
- Identificacion operativa.
- Registrar Estructura.
- Mapa Operativo.
- Validaciones.
- Evento/Mision.
- Roster IM.
- Area Operativa.
- Frentes operativos.
- Abrir desde validaciones.
- Grupos operativos.
- Check-in / Check-out.
- Trabajos y extracciones.
- Fichas QR.

### Identificacion Operativa

- Selfie del usuario.
- Cedula o documento de identidad.
- Telefono.
- Perfil operativo: civil, rescatista, IM Roster.
- Bloqueo del registro de estructuras si no existe identificacion operativa.

### Eventos y Mapa Operativo

- Alta, edicion, activacion, cierre y archivo de eventos.
- Tipo de emergencia.
- Pais, provincia/estado, distrito/municipio y division local.
- Coordenadas operativas del evento.
- Zoom operativo.
- Direccion o referencia.
- Leaflet con OpenStreetMap, sin Google Maps.
- Busqueda por direccion y geocodificacion.
- Proxy interno de tiles.
- CSP compatible con la superficie.

### Registro de Estructuras

- Registro movil de estructura afectada.
- Uso de GPS del dispositivo.
- Seleccion manual de punto en mapa.
- Marcador visual para saber que coordenada se esta capturando.
- Direccion aproximada.
- Referencia visual.
- Condicion de estructura.
- Indicador de personas atrapadas.
- Estado del reporte.

### Validaciones

- Validacion en campo.
- Validacion oficial.
- Transiciones restringidas por estado.
- Apertura automatica o manual de frente operativo cuando una estructura colapsada queda validada.

### Area Operativa

- Frentes operativos por estructura validada.
- Dashboard QR por estructura.
- Ficha QR imprimible.
- Check-in y check-out.
- Grupos operativos por evento.
- Responsable de grupo.
- Trabajos realizados.
- Extracciones.
- Estado operativo del frente.
- Historial visible por estructura.

## Problemas Detectados y Corregidos en Flujo Web

- `/emergency` ya no vive en el area administrativa; pertenece a la aplicacion.
- La navegacion SIR-EC se agrupa en el sidebar.
- Area Operativa queda separada de SIR-EC general.
- Identificacion operativa permanece visible aunque el perfil ya este completado.
- El dashboard no duplica botones de navegacion interna.
- Las pantallas operativas no tienen tabs internos redundantes.
- La lista de frentes lleva a operar la estructura, no a una ficha ambigua.
- La ficha general queda como consulta, no como duplicado de formularios operativos.

## Version Android Offline: Alcance Requerido

### Plataforma

- Android nativo o multiplataforma con capacidad real offline-first.
- Base local cifrada.
- Cola de sincronizacion.
- Resolucion de conflictos.
- Mapas offline.
- Captura de imagenes comprimidas.
- QR scan/generate offline.
- Exportacion de paquetes operativos.

### Modos de Operacion

1. Modo conectado:
   - login contra backend;
   - descarga de evento activo;
   - descarga de catalogos, roles, equipos, sectores, frentes y mapas;
   - sincronizacion continua.

2. Modo degradado:
   - usuario ya autenticado trabaja con sesion local;
   - se registran estructuras y actividades;
   - se marca todo como pendiente de sync;
   - no se pierde data por cierre de app.

3. Modo totalmente offline:
   - evento precargado o creado localmente;
   - equipos creados localmente;
   - frentes creados localmente;
   - QR locales firmados;
   - exportacion por archivo si no hay red.

## Actores y Roles Propuestos

### Civiles

- Reportante civil.
- Puede identificarse y registrar estructuras.
- No puede ver Area Operativa.
- No puede validar oficialmente.
- No puede ver informacion sensible de equipos.

### Respuesta Operativa

- Rescatista.
- Lider de grupo.
- Jefe de equipo.
- Oficial de seguridad.
- Oficial medico.
- Oficial logistico.
- Oficial de busqueda.
- Oficial de rescate.
- Oficial IM / informacion.

### Estructura de Comando

- Comandante de incidente.
- Seccion Operaciones.
- Seccion Planificacion.
- Seccion Logistica.
- Seccion Finanzas/Administracion.
- Seguridad.
- Enlace.
- Informacion publica.

### Coordinacion INSARAG

- LEMA.
- OSOCC.
- UCC.
- SCC.
- RDC.
- BoO.
- Equipo USAR.
- Celula IM.

## Modelo de Datos Requerido para Android Offline

### Identidad y Seguridad

- `local_user`.
- `operational_identity`.
- `device_identity`.
- `session_cache`.
- `offline_auth_token`.
- `key_material`.
- `audit_log`.

### Evento y Comando

- `incident_event`.
- `incident_command_post`.
- `incident_role_assignment`.
- `incident_objective`.
- `operational_period`.
- `incident_action_plan`.
- `safety_message`.

### Geografia Operativa

- `operational_area`.
- `sector`.
- `subsector`.
- `map_package`.
- `offline_tile_region`.
- `hazard_layer`.
- `access_route`.
- `rally_point`.
- `base_of_operations`.

### Estructuras y Frentes

- `structure_report`.
- `structure_validation`.
- `worksite`.
- `worksite_triage`.
- `worksite_marking`.
- `worksite_qr`.
- `worksite_assignment`.
- `worksite_status_history`.

### Equipos y Recurso Humano

- `usar_team`.
- `team_component`.
- `team_member`.
- `team_capability`.
- `team_availability`.
- `team_equipment`.
- `team_vehicle`.
- `team_medical_capacity`.
- `team_logistics_capacity`.
- `team_assignment`.
- `team_demobilization`.

### Operacion

- `check_in`.
- `check_out`.
- `job_record`.
- `extraction_record`.
- `victim_record`.
- `hazard_observation`.
- `need_request`.
- `resource_request`.
- `briefing_note`.
- `handover_note`.

### Sincronizacion

- `sync_outbox`.
- `sync_inbox`.
- `sync_conflict`.
- `entity_version`.
- `deleted_tombstone`.
- `attachment_manifest`.

## Flujo Principal Android

1. El usuario instala la app y abre SIR-EC Offline.
2. Si hay conectividad, inicia sesion y descarga eventos asignados.
3. Si no hay conectividad, entra con sesion local previamente autorizada.
4. Completa o confirma identificacion operativa.
5. Selecciona evento/mision.
6. Descarga o activa paquete offline del area afectada.
7. Ve mapa operativo con sectores, frentes y reportes.
8. Registra estructura desde GPS, mapa o QR.
9. Adjunta fotos, notas, condicion, atrapamiento y referencia.
10. Guarda localmente con estado `pendiente_sync`.
11. Un perfil autorizado valida la estructura.
12. Se crea o actualiza un frente operativo.
13. Se genera QR de estructura offline.
14. Un lider de grupo escanea QR y hace check-in.
15. El equipo registra trabajos, riesgos, extracciones y salida.
16. La app sincroniza cuando vuelve la red.
17. Conflictos se muestran a IM/Comando para resolucion.

## Flujo de Equipos y Recurso Humano

### Alta de Equipo

- Crear equipo con nombre, institucion, pais, tipo, capacidad y contacto.
- Registrar componentes: mando, busqueda, rescate, medico, logistica, comunicaciones, IM.
- Registrar miembros con rol, telefono, credencial, especialidad y disponibilidad.
- Registrar equipamiento y vehiculos.
- Definir lider y suplente.

### Asignacion a Evento

- Equipo se marca como disponible.
- IM/Comando asigna equipo a evento.
- Equipo reporta ubicacion, ETA, estado y capacidad.
- Equipo se asigna a sector, subsector o frente.

### Operacion por Frente

- Lider escanea QR de estructura.
- App valida si el grupo puede operar.
- Lider hace check-in del grupo.
- Se registra hora, funcion, objetivo, riesgos y personal.
- Durante operacion se registran trabajos y extracciones.
- Al salir, lider hace check-out y registra estado final.

### Demovilizacion

- Equipo solicita cierre.
- Comando valida que no tenga frentes activos.
- Se completa reporte final.
- Se sincronizan paquetes pendientes.
- Se marca como demovilizado.

## Flujo de Comando de Incidentes

1. Crear incidente.
2. Definir comandante y staff.
3. Crear periodo operacional.
4. Definir objetivos.
5. Dividir area en sectores.
6. Asignar equipos y recursos.
7. Revisar mapa operativo.
8. Recibir reportes y validaciones.
9. Priorizar frentes.
10. Emitir plan operativo.
11. Controlar check-in/check-out.
12. Registrar cambios de estado.
13. Cerrar periodo y generar informe.

## Reglas de Negocio

- Nadie registra estructura sin identificacion operativa.
- Civiles no acceden al area operativa.
- Solo rescatistas o IM pueden validar en campo.
- Solo IM o rol autorizado puede validar oficialmente.
- Solo estructuras validadas pueden convertirse en frente operativo.
- Un frente pertenece a una estructura y evento.
- Un equipo no puede hacer check-in doble en el mismo frente sin check-out previo.
- El responsable del grupo ejecuta check-in/check-out del grupo.
- Las extracciones deben quedar asociadas a frente, hora, tipo, responsable y resultado.
- Cada cambio critico genera auditoria offline.
- Cada entidad offline debe tener UUID, version local, version remota y estado de sync.
- La app nunca debe descartar datos por falta de red.

## Estados Requeridos

### Reporte

- pendiente.
- en_revision.
- validado_campo.
- validado_oficial.
- rechazado.

### Frente

- abierto.
- asignado.
- en_progreso.
- suspendido.
- completado.

### Equipo

- disponible.
- asignado.
- en_operacion.
- descanso.
- fuera_servicio.
- demovilizado.

### Sincronizacion

- local_only.
- pendiente_sync.
- sincronizando.
- sincronizado.
- conflicto.
- error_reintento.

## UX Android Requerida

### Pantalla Inicial

- Selector de evento.
- Estado offline/online.
- Pendientes de sincronizacion.
- Botones principales: mapa, registrar estructura, escanear QR, equipos, comando.

### Mapa Operativo

- Mapa offline.
- Capas: reportes, frentes, sectores, riesgos, rutas, puntos de reunion, BoO.
- Marcador central fijo.
- Boton GPS.
- Boton guardar punto.
- Boton copiar direccion/coordenadas.
- Filtro por estado, prioridad y sector.

### Registro Rapido de Estructura

- Captura de punto.
- Fotos.
- Condicion.
- Atrapamiento.
- Referencia visual.
- Notas.
- Guardar offline.

### Dashboard QR de Estructura

- Estado.
- Equipos dentro.
- Ultimos trabajos.
- Extracciones.
- Riesgos.
- Check-in/check-out.
- Imprimir o compartir ficha.

### Equipos

- Lista de equipos.
- Ficha de equipo.
- Miembros.
- Capacidad.
- Estado.
- Asignaciones.
- Historial.

### Comando

- Incidente.
- Periodo operacional.
- Sectores.
- Objetivos.
- Recursos.
- Solicitudes.
- Reportes.
- Exportacion.

## Seguridad Offline

- Base local cifrada.
- PIN o biometria para reabrir sesion.
- Expiracion configurable de credenciales offline.
- Firma local de registros.
- Auditoria inmutable local.
- Redaccion de datos sensibles en logs.
- Adjuntos cifrados.
- Sincronizacion por HTTPS.
- Rechazo de paquetes alterados.

## Sincronizacion

### Requisitos

- Outbox local por entidad.
- Reintentos con backoff.
- Idempotency key por mutacion.
- Merge por version y fecha.
- Conflictos visibles para IM.
- Adjuntos sincronizados por manifiesto.
- Soporte de exportacion/importacion de paquete offline por archivo.

### Conflictos

- Misma estructura editada por dos equipos.
- Mismo frente con estados incompatibles.
- Check-in abierto duplicado.
- Extraccion duplicada.
- Evento cerrado mientras el dispositivo sigue offline.

## API Backend Requerida

Crear endpoints para:

- autenticacion offline bootstrap;
- descarga de evento;
- descarga de mapas y catalogos;
- push de outbox;
- pull de cambios;
- upload de adjuntos;
- resolucion de conflictos;
- exportacion de paquete operativo;
- importacion de paquete operativo;
- reporte de salud de sync.

## Backlog Faltante

### Prioridad Alta

- Modelo completo de ICS/SCI.
- Periodos operacionales.
- Sectores y subsectores.
- Administracion avanzada de equipos USAR.
- Miembros y capacidades por equipo.
- Asignacion de equipos a sectores/frentes.
- Sincronizacion offline.
- Mapas offline.
- Cifrado local.
- QR offline firmado.
- Export/import de paquetes.

### Prioridad Media

- Solicitudes de recursos.
- Riesgos observados.
- Rutas de acceso.
- BoO y puntos logisticos.
- Informes por periodo operacional.
- Handover entre turnos.
- Demovilizacion.
- Reportes PDF.

### Prioridad Baja

- Integracion directa con Virtual OSOCC u otros sistemas externos.
- Mensajeria P2P local.
- Bluetooth/Wi-Fi Direct para sync sin internet.
- OCR de fichas fisicas.
- Analitica posterior al incidente.

## Criterios de Aceptacion

- La app permite registrar estructura sin internet y sincronizar despues.
- La app no pierde datos si se cierra durante una operacion.
- El mapa puede operar con tiles precargados.
- Un QR de estructura abre dashboard local aunque no haya internet.
- Un lider puede hacer check-in/check-out de su grupo.
- Comando puede ver equipos activos por estructura.
- IM puede resolver conflictos de sincronizacion.
- Civiles no ven datos operativos.
- Toda mutacion queda auditada.
- El backend Catalyst puede recibir cambios offline con idempotencia.

## Prompt de Implementacion

Implementa SIR-EC Android Offline como una aplicacion offline-first para desastres, compatible con el backend Catalyst/SIR-EC existente. Debe cubrir registro de estructuras afectadas, mapa operativo offline, identificacion operativa, validaciones, frentes de trabajo, QR por estructura, check-in/check-out, trabajos, extracciones, equipos, recurso humano, sectorizacion y flujo de comando de incidentes. Usa una base local cifrada, UUIDs, outbox de sincronizacion, resolucion de conflictos, adjuntos cifrados y exportacion/importacion de paquetes. Manten permisos separados para civil, rescatista, lider de grupo, IM y comando. La experiencia debe estar optimizada para uso en campo, con botones grandes, formularios cortos, guardado automatico y estado visible de conectividad/sync.

Antes de codificar, producir:

1. arquitectura Android;
2. modelo local de datos;
3. contrato de API backend;
4. flujo de sincronizacion;
5. matriz de roles/permisos;
6. wireframes principales;
7. plan de pruebas offline;
8. plan de migracion desde la version web actual.
