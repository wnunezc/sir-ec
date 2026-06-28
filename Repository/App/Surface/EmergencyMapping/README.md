# SIR-EC — EmergencyMapping

Sistema de Información y Registro de Edificios Colapsados para Catalyst.

## Integración Catalyst

Este módulo está implementado como superficie de aplicación real de Catalyst:

```text
Repository/App/Surface/EmergencyMapping/
├── Controllers/
├── Services/
├── Views/pages/
├── front/style.css
├── front/script.js
├── lang/
├── routes.php
└── module.php
```

No modifica `composer.json`, `public/index.php`, `public/cli.php`, `app/Framework`, `app/Helpers` ni `boot-core` salvo la migración de base de datos.

## Rutas principales

- `GET /emergency` — dashboard.
- `GET /emergency/mobile/report` — registro móvil de estructura.
- `POST /emergency/mobile/report` — guardar reporte.
- `GET /emergency/my-reports` — registros propios.
- `GET /emergency/reports` — reportes del evento.
- `GET /emergency/reports/{uuid}` — detalle.
- `GET /emergency/map` — mapa operativo.
- `GET /emergency/map/data` — JSON de marcadores sin datos sensibles.
- `GET /emergency/validations` — cola de validación.
- `POST /emergency/validations/{uuid}/field` — validación de campo.
- `POST /emergency/validations/{uuid}/official` — validación oficial.
- `GET /emergency/events` — eventos.
- `GET /emergency/users/roster` — perfiles operativos.

## Instalación

1. Ejecutar migraciones:

```bash
php public/cli.php migrate
```

2. Configurar mapas. Por defecto el módulo usa Leaflet local y consume tiles directamente desde el navegador. Catalyst agrega ese origen a `img-src` solo para las respuestas SIR-EC, manteniendo la CSP cerrada para el resto de la aplicación:

```env
EMERGENCY_MAP_TILE_URL=https://tile.openstreetmap.org/{z}/{x}/{y}.png
EMERGENCY_MAP_TILE_UPSTREAM=https://tile.openstreetmap.org/{z}/{x}/{y}.png
EMERGENCY_MAP_TILE_ATTRIBUTION=
EMERGENCY_MAP_GEOCODE_URL=https://nominatim.openstreetmap.org/search?format=jsonv2&q={query}&limit=1&addressdetails=1
EMERGENCY_MAP_REVERSE_GEOCODE_URL=https://nominatim.openstreetmap.org/reverse?format=jsonv2&lat={lat}&lon={lng}&zoom=18&addressdetails=1
EMERGENCY_DEFAULT_COUNTRY=Panama
```

Para producción institucional u operación desconectada, `EMERGENCY_MAP_TILE_URL` puede apuntar a un proveedor contratado o servidor de tiles interno, y `EMERGENCY_MAP_GEOCODE_URL` / `EMERGENCY_MAP_REVERSE_GEOCODE_URL` a un servicio institucional equivalente. Si se necesita cachear por la app, usar `/emergency/map/tiles/{z}/{x}/{y}/tile.png`; esa ruta consulta `EMERGENCY_MAP_TILE_UPSTREAM` y cachea en `boot-core/storage/emergency-map-tiles/`.

3. Si hay cache de rutas/navegación, limpiar cache:

```bash
php public/cli.php cache:clear
```

4. Entrar con usuario `admin` y abrir `/emergency` desde la navegación de aplicación.

## Assets CSS/JS

Los assets fuente están en:

```text
Repository/App/Surface/EmergencyMapping/front/style.css
Repository/App/Surface/EmergencyMapping/front/script.js
```

Catalyst los publica mediante el flujo de `Controller::view()` / `FrontResourceTrait`. Para evitar falsos positivos de `inspect:lint` antes de la primera visita, también se incluyen publicados en:

```text
public/assets/css/work/emergencymapping/style.css
public/assets/js/work/emergencymapping/script.js
```

## Permisos operativos

- `admin` se trata como IM Roster para desarrollo.
- Un usuario autenticado sin perfil operativo se crea como Civil al usar el módulo.
- IM Roster puede administrar eventos, roster y validación oficial.
- Rescatista puede validar en campo.
- Civil puede crear reportes y ver sus propios registros.

## Notas de seguridad

- Todas las mutaciones son POST y usan CSRF.
- El endpoint del mapa no expone teléfono ni identificación del reportante.
- No se guardan nombres de víctimas en el MVP.
- Leaflet se carga desde assets locales del proyecto; no se cargan scripts de mapas desde CDN.
- El navegador consume tiles desde la ruta local `/emergency/map/tiles/{z}/{x}/{y}`, compatible con la CSP del framework.
- El proveedor upstream de tiles debe revisarse contra su política de uso antes de producción.
