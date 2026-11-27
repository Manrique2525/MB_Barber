# Fase 0.5 — Arquitectura inicial

## Visión general

MB Barber usa Laravel como aplicación principal y Inertia como puente hacia una interfaz React. No existen dos aplicaciones separadas: Laravel resuelve las rutas y entrega las páginas Inertia; React las renderiza en el cliente.

```text
Petición HTTP
    -> Laravel Router (routes/web.php)
    -> Middleware web + HandleInertiaRequests
    -> Respuesta Inertia
    -> resources/views/app.blade.php
    -> resources/js/app.tsx
    -> Página React (resources/js/pages)
    -> PublicLayout + componentes
```

En la primera carga, Laravel entrega el HTML base y los props de la página. En navegaciones posteriores, Inertia intercambia props y renderiza el componente correspondiente sin recargar la página completa.

## Capas

### Backend

- `routes/web.php` define las rutas y prepara los props iniciales.
- `app/Http/Middleware/HandleInertiaRequests.php` comparte `appName` y mensajes flash.
- `bootstrap/app.php` registra el middleware y transforma errores seleccionados en páginas Inertia.
- `config/` contiene la configuración estándar de Laravel.
- `database/` conserva la estructura de migraciones, modelos y seeders del framework, sin tablas de negocio creadas.

### Plantilla raíz

`resources/views/app.blade.php` contiene el documento HTML, el bloque `@inertiaHead`, el contenedor de Inertia y la carga de assets mediante `@vite`.

### Frontend

- `resources/js/app.tsx`: crea la aplicación Inertia, resuelve páginas y configura el color de progreso.
- `resources/js/layouts/PublicLayout.tsx`: estructura común de navegación, contenido y pie.
- `resources/js/pages`: páginas `Welcome`, `SystemStatus` y `Error`.
- `resources/js/components/layout`: cabecera y pie.
- `resources/js/components/ui`: botones, tarjetas, estado y wordmark.
- `resources/js/types/index.ts`: contratos TypeScript de props compartidos y páginas.
- `resources/css/app.css`: tokens, estilos base, componentes y utilidades Tailwind.

## Páginas y rutas

| Ruta | Componente | Propósito |
|---|---|---|
| `/` | `Welcome` | Presentación de la base técnica y del stack |
| `/sistema` | `SystemStatus` | Diagnóstico de runtime, dependencias y estado de MySQL |
| Errores seleccionados | `Error` | Página Inertia para 403, 404, 419, 429, 500 y 503 |

Las rutas no ejecutan consultas ni dependen de una base de datos. Esto permite validar el arranque mientras MySQL 8.4 LTS sigue pendiente.

## Datos compartidos

`HandleInertiaRequests` comparte:

- `appName`: nombre visible de la aplicación.
- `flash.success` y `flash.error`: mensajes de sesión para futuras pantallas.

Las páginas reciben props específicos desde `routes/web.php`. `Welcome` recibe el resumen del stack; `SystemStatus` recibe el entorno y una lista de verificaciones.

## Manejo de errores

El manejador de excepciones devuelve JSON para solicitudes que esperan JSON. Para navegación web, renderiza el componente `Error` cuando el estado es 403, 404, 419, 429, 503 o 500 con `APP_DEBUG=false`.

En desarrollo, un 500 conserva la pantalla de depuración de Laravel. En producción se evita exponer detalles internos al usuario.

## Decisiones relevantes

1. **Instalación en la raíz del proyecto:** evita una carpeta contenedora adicional y conserva `docs` en la ruta autorizada.
2. **Sin starter kit de autenticación:** no se incorporaron pantallas ni flujos de negocio antes de su especificación.
3. **Inertia como única navegación:** no se creó una SPA separada ni un segundo sistema de rutas.
4. **Tailwind CSS 4:** los tokens viven en `app.css`; no se añadió una configuración JavaScript redundante.
5. **Layout público único:** las páginas técnicas comparten cabecera, pie y fondo sin duplicar estructura.
6. **Prettier y Pint:** se añadieron herramientas de formato para mantener consistencia entre PHP, TypeScript y CSS.
7. **Sin Laravel Boost:** no se instalaron asistentes o paquetes de desarrollo no solicitados.

## Límites actuales

- No hay autenticación, autorización ni paneles administrativos.
- No hay modelos, tablas, migraciones ejecutadas ni datos de negocio.
- No hay integración real con MySQL.
- No hay validación en navegador real ni pruebas end-to-end.
- No hay commit inicial ni repositorio remoto.

## Siguiente frontera

La siguiente fase debe definir el modelo de dominio y los requisitos funcionales antes de agregar persistencia. Cualquier tabla, migración o flujo de autenticación debe aprobarse primero y ejecutarse contra MySQL 8.4 LTS, no contra la instancia 8.0.46 actual.
