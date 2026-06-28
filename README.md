# SIR-EC

SIR-EC es una aplicacion sobre Catalyst PHP para registrar, validar y operar informacion de estructuras afectadas en emergencias, con foco inicial en edificios colapsados.

La implementacion actual cubre registro movil, identificacion operativa, mapa con Leaflet/OpenStreetMap, eventos/misiones, validaciones, roster operativo, frentes de trabajo, grupos operativos, check-in/check-out, trabajos, extracciones y fichas QR por estructura.

## Estado Actual

- Base tecnica: Catalyst PHP 8.4, MySQL/MariaDB, Bootstrap 5 y modulos bajo `Repository/App/Surface`.
- Modulo principal: `Repository/App/Surface/EmergencyMapping`.
- Ruta base: `/emergency`.
- Navegacion de aplicacion:
  - SIR-EC
  - Identificacion operativa
  - Registrar Estructura
  - Mapa Operativo
  - Validaciones
  - Evento/Mision
  - Roster IM
  - Area Operativa
  - Frentes operativos
  - Abrir desde validaciones
  - Grupos operativos
  - Check-in / Check-out
  - Trabajos y extracciones
  - Fichas QR

## Flujo Implementado

1. Un usuario autenticado completa su identificacion operativa con selfie, cedula/identidad y telefono.
2. El usuario registra una estructura desde `/emergency/mobile/report`, usando GPS o seleccion manual en mapa.
3. El evento/mision define un mapa operativo con coordenadas, zoom y referencia geografica.
4. El mapa operativo muestra reportes y permite filtrar por evento, estado, condicion y atrapamiento.
5. Rescatistas o IM Roster validan reportes en campo u oficialmente.
6. Una estructura colapsada validada puede abrir un frente operativo.
7. El frente genera dashboard QR por estructura en `/emergency/worksites/{uuid}/scan`.
8. El dashboard QR permite ver equipos activos, registrar check-in/check-out, imprimir ficha QR y consultar trazabilidad.
9. El area operativa permite administrar grupos, trabajos, extracciones y fichas QR.

## Roles Actuales

- Civil: registra estructuras y consulta sus reportes.
- Rescatista: valida en campo y opera frentes.
- IM Roster: administra eventos, roster, validaciones oficiales y operacion.
- Admin Catalyst: tiene permisos administrativos y fallback operativo local.

## Datos Principales

- `user_emergency_profiles`: perfil operativo, identidad, telefono, selfie y tipo de usuario.
- `emergency_events`: evento/mision, estado, area politica y mapa operativo.
- `structure_reports`: reporte de estructura, coordenadas, direccion, condicion, atrapamiento y estado.
- `structure_report_validations`: historial de validaciones.
- `emergency_worksites`: frente operativo por estructura validada.
- `emergency_worksite_assignments`: check-in/check-out de personas, equipos o grupos.
- `emergency_worksite_jobs`: trabajos realizados en la estructura.
- `emergency_worksite_extractions`: extracciones documentadas.
- `emergency_operational_groups`: grupos operativos por evento.
- `emergency_operational_group_members`: integrantes de grupos.

## Mapas

SIR-EC usa Leaflet con assets locales y tiles OpenStreetMap servidos por proxy interno:

- No requiere Google Maps API.
- Respeta CSP mediante assets locales y fuentes permitidas por superficie.
- Soporta marcador de centro, marcador seleccionado, GPS, busqueda por direccion y copia de referencia.

## Seguridad

- Todas las rutas `/emergency` requieren autenticacion.
- Mutaciones usan CSRF y throttling `privileged_mutation`.
- La navegacion operativa se oculta para civiles.
- Los permisos del modulo viven en `module.php`.
- No se deben publicar `.env`, secretos, uploads, storage, vendors ni archivos ZIP.

## Instalacion Local

```powershell
composer install
composer dump-autoload
php public/cli.php migrate
php public/cli.php inspect:lint
php public/cli.php route:lint
php public/cli.php security:check
```

En el entorno WSDD local del workspace, las migraciones con base de datos deben ejecutarse dentro del contenedor PHP cuando el host `WSDD-MySql-Server` no resuelva desde la terminal local.

## Validacion

Checks usados durante el desarrollo:

```powershell
php test/app/UnitTest/run.php
php public/cli.php inspect:lint
php public/cli.php route:lint
php public/cli.php security:check
php public/cli.php quality:check
git diff --check
```

## Proximo Objetivo

La siguiente version debe ser una aplicacion Android offline-first que conserve el modelo SIR-EC y lo extienda hacia operaciones de desastre alineadas con INSARAG y Sistema de Comando de Incidentes:

- cache local de mapas y reportes;
- captura offline de estructuras;
- sincronizacion diferida;
- administracion de equipos y recurso humano;
- sectorizacion;
- asignaciones por estructura;
- bitacora operativa;
- paquetes de datos para coordinacion;
- interoperabilidad con un backend SIR-EC/Catalyst.

Ver `docs/SIR-EC_ANDROID_OFFLINE_PROMPT.md`.
