# Entrega 2.8 — Landing page comercial

## Objetivo
Implementar la landing page comercial real de MB Barber en /, con enfoque comercial/premium, responsive, consistente con la UI existente y sin claims falsos, preservando el acceso a /login y al estado técnico autorizado.

## Alcance ejecutado
- Reemplazo de la landing pública en esources/js/pages/Welcome.tsx.
- Actualización de navegación pública y footer en esources/js/components/layout/SiteHeader.tsx y esources/js/components/layout/SiteFooter.tsx.
- Corrección de encoding visible en esources/js/pages/SystemStatus.tsx.
- Validación visual local en http://127.0.0.1:8010/ con capturas desktop y móvil.
- Validación técnica:
pm run typecheck y
pm run build.

## Implementación

### Estructura comercial
La landing incluye secciones solicitadas, con contenido basado en capacidades observadas/implementadas o marcadas con transparencia:
- Hero: propuesta de valor, CTAs a funcionalidades y login, mockup demostrativo etiquetado como “Vista demostrativa / Datos de demostración”.
- Problema: dolores operativos de barberías.
- Funcionalidades: módulos disponibles/base implementada (dashboard, barberos, clientes, servicios, sucursales, permisos/auditoría) con etiqueta “Disponible”.
- Cómo funciona: 4 pasos operativos.
- Beneficios: segmentos (independiente, varios barberos, varias sucursales).
- Planes: bloque “Planes comerciales disponibles próximamente”, sin precios ni descuentos inventados.
- FAQ: respuestas alineadas a capacidades/acceso actual.
- CTA final: invita a iniciar sesión / conocer funcionalidades.
- Footer: navegación, contacto provisional y nota de evolución del producto.

### Transparencia / no claims falsos
- No se afirman integraciones, métricas, testimonios, casos de éxito, precios ni disponibilidad no respaldada.
- El mockup del hero se etiqueta explícitamente como demostrativo.
- El estado técnico /sistema sigue protegido por autorización; se mantiene enlace condicional solo cuando canViewSystemStatus es verdadero.

### Responsive / UX
- Navegación desktop con anclas; menú móvil accesible (botón con ria-expanded, cierre al navegar).
- Layout con grid/flex responsive, CTAs claros y contraste sobre tema oscuro existente.
- Se preservó PublicLayout y estilos base del proyecto.

## Validación visual
Servidor local usado para validación: php artisan serve --host=127.0.0.1 --port=8010 con env efímero Docker 3310 inyectado por proceso (sin modificar .env*), HTTP 200 en /.

Capturas inspeccionadas:
- docs/etapa-2/evidencias/entrega-2.8/01-landing-desktop.png (1440px, captura completa).
- docs/etapa-2/evidencias/entrega-2.8/02-landing-mobile.png (390px, captura completa).

Resultado visual: secciones presentes, jerarquía clara, CTAs visibles, contenido en español, sin overflow evidente en capturas desktop/móvil, mockup marcado como demostrativo.

## Validaciones técnicas
-
pm run typecheck: OK.
-
pm run build: OK (build productivo generado; advertencia previa de chunk grande no bloqueante).
- Encoding: escaneo de U+FFFD en archivos públicos modificados sin hallazgos; SystemStatus.tsx corregido.

## Archivos modificados
- esources/js/pages/Welcome.tsx
- esources/js/components/layout/SiteHeader.tsx
- esources/js/components/layout/SiteFooter.tsx
- esources/js/pages/SystemStatus.tsx
- docs/etapa-2/evidencias/entrega-2.8/01-landing-desktop.png
- docs/etapa-2/evidencias/entrega-2.8/02-landing-mobile.png
- docs/etapa-2/entrega-2.8-landing-page-comercial.md

## Riesgos / pendientes
- El contacto usa contacto@mbbarber.local como provisional; reemplazar por canal oficial antes de publicación comercial.
- El plan comercial no tiene precios/alcances aprobados; se dejó bloque “próximamente” intencionalmente.
- La captura se tomó con servidor local en 8010 y env efímero Docker 3310; para evidencia final de entorno objetivo, repetir en el entorno acordado.
- Pendientes previos no cerrados: evidencia autenticada real Entrega 2.7.1, Fase 1.1 no cerrada, D-08/D-15/D-20 NO EVALUADA — REQUIERE EVIDENCIA/AUTORIZACIÓN.
## Corrección pantalla negra (21/11/2026)

### Causa raíz
- public/hot existía y apuntaba a http://[::1]:5173, forzando a Laravel/Vite a modo dev.
- El servidor Vite en 5173 respondía, pero el navegador mostraba Uncaught (in promise) Error: @vitejs/plugin-react can't detect preamble. Something is wrong. en esources/js/components/layout/SiteFooter.tsx; React no montaba y la página quedaba negra.
- Contribuyó el estado HMR/cache de Vite; además los TSX modificados tenían BOM UTF-8, que se eliminó como corrección defensiva.

### Corrección aplicada
- Eliminado BOM UTF-8 en esources/js/pages/Welcome.tsx, esources/js/components/layout/SiteHeader.tsx, esources/js/components/layout/SiteFooter.tsx, esources/js/pages/SystemStatus.tsx.
- Limpiado caché
ode_modules/.vite.
- Reiniciado Vite con
pm run dev -- --host 127.0.0.1 --port 5173 --force; public/hot quedó en http://127.0.0.1:5173.
- Reiniciado Laravel en 127.0.0.1:8010 con env efímero Docker 3310 inyectado al proceso PHP (DB_HOST=127.0.0.1, DB_PORT=3310, DB_DATABASE=mb_barber_stage2_integration, APP_URL=http://127.0.0.1:8010, SESSION_DRIVER=file, CACHE_STORE=file, MAIL_MAILER=log).

### Validación visual real
- GET / = 200, HTML contiene contenedor Inertia y data-page Welcome. Dump DOM headless tras 12s: contenido renderizado en #app (hero, secciones, footer); sin Uncaught/preamble en consola.
- Capturas nuevas inspeccionadas (no negras):
  - docs/etapa-2/evidencias/entrega-2.8/03-landing-desktop-fixed.png (1440x900).
  - docs/etapa-2/evidencias/entrega-2.8/04-landing-mobile-fixed.png (390x844).
- /login = 200, DOM renderizado “Iniciar sesión / Ingresar a MB Barber”; captura docs/etapa-2/evidencias/entrega-2.8/05-login-fixed.png.

### Estado procesos
- Laravel: php artisan serve --host=127.0.0.1 --port=8010, PID 28168, env Docker 3310 por proceso.
- Vite:
pm run dev -- --host 127.0.0.1 --port 5173 --force (cmd PID 31092, node listen PID 23856), public/hot=http://127.0.0.1:5173.
- Docker MySQL 3310 healthy; no migraciones, no cambios a .env*/DB protegidas/datos sintéticos.
